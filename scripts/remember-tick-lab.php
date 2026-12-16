<?php
declare(strict_types=1);
// Explicit one-batch sandbox sweep. Never installed as a cron job by the application.
if (PHP_SAPI!=='cli') {http_response_code(404);exit(1);}
ini_set('display_errors','0');ini_set('log_errors','0');ini_set('zend.exception_ignore_args','1');
if ($argc!==10||!in_array($argv[1]??'',['--check-config','--plan-lab','--send-authorized-lab','--send-authorized-with-unsubscribe-lab'],true)||!preg_match('/\A(?:[1-9]|1[0-9]|20)\z/D',$argv[6]??'')||!in_array($argv[7]??'',['--activities-only','--with-main-date'],true)) {
    fwrite(STDERR,"Usage: remember-tick-lab.php --check-config|--plan-lab|--send-authorized-lab|--send-authorized-with-unsubscribe-lab DELIVERY_DB_CONFIG PRIVATE_WORKER_DIRECTORY WEB_ROOT SANDBOX_MERCHANT MAX_EVENTS --activities-only|--with-main-date MATERIALIZER_DB_CONFIG SCAN_DB_CONFIG\n");exit(2);
}
use Celebritte\Infrastructure\{DatabaseConfig,PhpRuntime,SmtpWorkerConfig,PdoSchemaSecurity};
use Celebritte\Event\{PdoOrganizerUnsubscribe,UnsubscribeLinkMailTransport,PdoOrganizerMailSuppression,SuppressedOrganizerRecipient,PdoRememberScan,PdoRememberMaterializer,PdoRememberDelivery,OrganizerOutboxWorker,QuotaLimitedOrganizerOutbox};
use Celebritte\Security\FileRateLimitStore;
use Celebritte\Billing\PaymentReconciliation;
try {
    $root=dirname(__DIR__);require_once $root.'/src/organizer-runtime.php';require_once $root.'/src/publication-runtime.php';
    require_once $root.'/src/Infrastructure/PhpRuntime.php';require_once $root.'/src/Infrastructure/SmtpWorkerConfig.php';require_once $root.'/src/Event/QuotaLimitedOrganizerOutbox.php';
    require_once $root.'/src/Infrastructure/SchemaSecurity.php';
    require_once $root.'/src/Infrastructure/PdoSchemaSecurity.php';
    PhpRuntime::assertSupported();PaymentReconciliation::opaque($argv[5]);
    $db=DatabaseConfig::load($argv[2],$argv[4],$root);$config=SmtpWorkerConfig::load($argv[3],$argv[4],$root);
    $materializerDb=DatabaseConfig::load($argv[8],$argv[4],$root);$scanDb=DatabaseConfig::load($argv[9],$argv[4],$root);
    foreach([$materializerDb,$scanDb] as $other)if($other->host!==$db->host||$other->port!==$db->port||$other->database!==$db->database)throw new RuntimeException('Remember connections must target the same laboratory');
    if (!preg_match('/\Acelebritte_lab_[a-z0-9_]{1,40}\z/D',$db->database)) throw new RuntimeException('Laboratory database required');
    if ($argv[1]==='--check-config') {echo "REMEMBER_TICK_CONFIG_OK; no connection or send performed\n";exit(0);}
    $result=$config->exclusively(static function() use ($db,$config,$argv,$materializerDb,$scanDb):array {
        $pdo=$db->connect();
        if ($pdo->query('SELECT DATABASE()')->fetchColumn()!==$db->database||!str_contains((string)$pdo->query('SELECT VERSION()')->fetchColumn(),'MariaDB')) throw new RuntimeException('Unexpected database');
        $main=$argv[7]==='--with-main-date';$links=$argv[1]==='--send-authorized-with-unsubscribe-lab';
        $send=in_array($argv[1],['--send-authorized-lab','--send-authorized-with-unsubscribe-lab'],true);
        $materializerPdo=$materializerDb->connect();$scanPdo=$scanDb->connect();
        foreach([$materializerPdo,$scanPdo] as $other)if($other->query('SELECT DATABASE()')->fetchColumn()!==$db->database||!str_contains((string)$other->query('SELECT VERSION()')->fetchColumn(),'MariaDB'))throw new RuntimeException('Unexpected database');
        // Exact, independent grants must pass before scanning, materializing, leasing or sending.
        PdoSchemaSecurity::columnRole($pdo,'remember_delivery'.($main?'_timing':'').($links?'_links':''));
        PdoSchemaSecurity::columnRole($materializerPdo,$main?'remember_materialize_timing':'remember_materialize');
        PdoSchemaSecurity::columnRole($scanPdo,'remember_scan');
        // Check minimum draft dependencies before any materialization or SMTP.
        foreach ([
            'SELECT occurrence_id,dedupe_key,merchant,environment,state,locale,attempts,lease_generation,available_at,lease_until,created_at FROM organizer_remember_delivery LIMIT 0',
            'SELECT workspace_id,event_id,rule_id,ordinal,occurrence_id,rule_version,recipient_id,consent_version,planned_at,anchor_at,created_at FROM organizer_remember_occurrences LIMIT 0',
            'SELECT workspace_id,event_id,rule_id,version,rule_json,created_at FROM organizer_remember_rule_revisions LIMIT 0',
            'SELECT email_digest,reason,blocked,version,changed_at FROM organizer_mail_suppression LIMIT 0',
            'SELECT workspace_id,event_id,recipient_id,version,enabled,enabled_at,email_digest,verified_at FROM organizer_remember_consent LIMIT 0',
            'SELECT workspace_id,event_id,id,starts_at,remember_changed_at FROM organizer_schedule LIMIT 0',
            'SELECT workspace_id,event_id,revision_id,published_at FROM event_publications LIMIT 0',
            'SELECT workspace_id,event_id,order_id,granted_at,expires_at,revoked_at FROM billing_entitlements LIMIT 0',
            'SELECT id,workspace_id,event_id,merchant,environment,state,total_minor,owner_user_id FROM billing_orders LIMIT 0',
            'SELECT order_id,merchant,environment,observed_status,refunded_minor FROM billing_payment_bindings LIMIT 0',
            'SELECT order_id,workspace_id,event_id,owner_user_id FROM billing_free_grants LIMIT 0',
        ] as $sql) {$s=$pdo->query($sql);if ($s===false) throw new RuntimeException('Draft schema unavailable');$s->closeCursor();}
        if ($main) {$s=$pdo->query('SELECT workspace_id,event_id,version,starts_at,time_zone,created_at FROM organizer_event_timing_revisions LIMIT 0');if ($s===false) throw new RuntimeException('Timing draft unavailable');$s->closeCursor();}
        $mail=$send?$config->transport():null;
        if ($links) {
            // Explicit operator assertion that the lab preference route is mounted and tested.
            $s=$pdo->query('SELECT token_digest,email_digest,issued_at,expires_at FROM organizer_mail_unsubscribe_tokens LIMIT 0');
            if ($s===false) throw new RuntimeException('Unsubscribe draft unavailable');
            $s->closeCursor();
            $mail=new UnsubscribeLinkMailTransport($mail,new PdoOrganizerUnsubscribe($pdo),new PdoOrganizerMailSuppression($pdo));
        }
        $merchant=$argv[5];$quota=new FileRateLimitStore($config->quotaDirectory());
        $counts=['materialized'=>0,'enqueued'=>0,'claimed'=>0,'accepted'=>0,'transient_failure'=>0,'permanent_failure'=>0,'uncertain'=>0,'suppressed'=>0,'quarantined'=>0,'expiredPending'=>0,'obsoletePending'=>0,'quotaLimited'=>false];
        $scan=new PdoRememberScan($scanPdo,$merchant,'sandbox');
        $page=$scan->run(static function(string $w,string $e,bool $plan) use ($pdo,$materializerPdo,$config,$main,$merchant,$quota,$send,$mail,&$counts):bool {
            $queue=new PdoRememberDelivery($pdo,$w,$e,$merchant,'sandbox',$main,true);
            if ($plan) {
                $m=(new PdoRememberMaterializer($materializerPdo,$main))->materializeEvent($w,$e);$counts['materialized']+=$m['created'];
                $counts['enqueued']+=$queue->enqueue();
            }
            if ($send&&$queue->hasDue()) {
                $limited=new QuotaLimitedOrganizerOutbox($queue,$quota,$config->perMinute,$config->perQuarterHour);
                // One lease per event per pass, to avoid a single event exhausting all capacity.
                $r=(new OrganizerOutboxWorker($limited,new SuppressedOrganizerRecipient($queue,new PdoOrganizerMailSuppression($pdo)),$mail,true))->run(1);
                foreach (['claimed','accepted','transient_failure','permanent_failure','uncertain','suppressed','quarantined'] as $k) $counts[$k]+=$r[$k];
                $counts['quotaLimited']=$limited->limited();
            } else $counts['quarantined']+=$queue->quarantineExpired();
            $counts['expiredPending']+=$queue->expiredPending();$counts['obsoletePending']+=$queue->obsoletePending();
            return !$counts['quotaLimited']&&$counts['claimed']<$config->batchLimit;
        },(int)$argv[6],30);
        return $page+$counts;
    });
    echo json_encode($result,JSON_THROW_ON_ERROR)."\n";
} catch (Throwable) {
    fwrite(STDERR,"Remember sweep not confirmed; inspect cursor and durable queue before retry. No blind resend.\n");exit(1);
}
