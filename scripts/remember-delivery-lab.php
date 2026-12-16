<?php
declare(strict_types=1);

// Explicit one-event sandbox worker. No installation, migration, cron or public dispatch.
if (PHP_SAPI!=='cli') {http_response_code(404);exit(1);}
ini_set('display_errors','0');ini_set('log_errors','0');ini_set('zend.exception_ignore_args','1');
if ($argc!==9||!in_array($argv[1]??'',['--check-config','--enqueue-lab','--send-authorized-lab','--send-authorized-with-unsubscribe-lab'],true)||!in_array($argv[8]??'',['--activities-only','--with-main-date'],true)) {
    fwrite(STDERR,"Usage: remember-delivery-lab.php --check-config|--enqueue-lab|--send-authorized-lab|--send-authorized-with-unsubscribe-lab DB_CONFIG PRIVATE_WORKER_DIRECTORY WEB_ROOT SANDBOX_MERCHANT WORKSPACE_ID EVENT_ID --activities-only|--with-main-date\n");exit(2);
}
use Celebritte\Infrastructure\{DatabaseConfig,PhpRuntime,SmtpWorkerConfig,PdoSchemaSecurity};
use Celebritte\Event\{PdoOrganizerUnsubscribe,UnsubscribeLinkMailTransport,PdoOrganizerMailSuppression,SuppressedOrganizerRecipient,OwnerEvents,PdoRememberDelivery,OrganizerOutboxWorker,QuotaLimitedOrganizerOutbox};
use Celebritte\Security\FileRateLimitStore;
use Celebritte\Billing\PaymentReconciliation;
try {
    $root=dirname(__DIR__);
    require_once $root.'/src/organizer-runtime.php';
    require_once $root.'/src/publication-runtime.php';
    require_once $root.'/src/Infrastructure/PhpRuntime.php';
    require_once $root.'/src/Infrastructure/SmtpWorkerConfig.php';
    require_once $root.'/src/Event/QuotaLimitedOrganizerOutbox.php';
    require_once $root.'/src/Infrastructure/SchemaSecurity.php';
    require_once $root.'/src/Infrastructure/PdoSchemaSecurity.php';
    PhpRuntime::assertSupported();
    PaymentReconciliation::opaque($argv[5]);OwnerEvents::id($argv[6]);OwnerEvents::id($argv[7]);
    $database=DatabaseConfig::load($argv[2],$argv[4],$root);
    $config=SmtpWorkerConfig::load($argv[3],$argv[4],$root);
    if (!preg_match('/\Acelebritte_lab_[a-z0-9_]{1,40}\z/D',$database->database)) throw new RuntimeException('Laboratory database required');
    if ($argv[1]==='--check-config') {echo "REMEMBER_DELIVERY_CONFIG_OK; no connection, enqueue or send performed\n";exit(0);}
    $main=$argv[8]==='--with-main-date';
    $result=$config->exclusively(static function() use ($database,$config,$argv,$main):array {
        $pdo=$database->connect();
        if ($pdo->query('SELECT DATABASE()')->fetchColumn()!==$database->database||!str_contains((string)$pdo->query('SELECT VERSION()')->fetchColumn(),'MariaDB')) throw new RuntimeException('Unexpected database');
        $links=$argv[1]==='--send-authorized-with-unsubscribe-lab';
        PdoSchemaSecurity::columnRole($pdo,'remember_delivery'.($main?'_timing':'').($links?'_links':''));
        $queries=[
            'SELECT occurrence_id,dedupe_key,merchant,environment,locale,state,attempts,lease_generation,available_at,lease_until,created_at FROM organizer_remember_delivery LIMIT 0',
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
        ];
        if ($main) $queries[]='SELECT workspace_id,event_id,version,starts_at,time_zone,created_at FROM organizer_event_timing_revisions LIMIT 0';
        foreach ($queries as $sql) {$s=$pdo->query($sql);if ($s===false) throw new RuntimeException('Draft schema unavailable');$s->closeCursor();}
        $queue=new PdoRememberDelivery($pdo,$argv[6],$argv[7],$argv[5],'sandbox',$main,true);
        if ($argv[1]==='--enqueue-lab') return ['enqueued'=>$queue->enqueue()];
        $mail=$config->transport();
        if ($links) {
            // Explicit operator assertion that the lab preference route is mounted and tested.
            $s=$pdo->query('SELECT token_digest,email_digest,issued_at,expires_at FROM organizer_mail_unsubscribe_tokens LIMIT 0');
            if ($s===false) throw new RuntimeException('Unsubscribe draft unavailable');
            $s->closeCursor();
            $mail=new UnsubscribeLinkMailTransport($mail,new PdoOrganizerUnsubscribe($pdo),new PdoOrganizerMailSuppression($pdo));
        }
        // Never implicitly enqueue or materialize in the send command. Same global quota/lock as ordinary worker
        // when using the same private directory; operator must not allocate independent quota directories.
        $limited=new QuotaLimitedOrganizerOutbox($queue,new FileRateLimitStore($config->quotaDirectory()),$config->perMinute,$config->perQuarterHour);
        $worker=new OrganizerOutboxWorker($limited,new SuppressedOrganizerRecipient($queue,new PdoOrganizerMailSuppression($pdo)),$mail,true);
        return $worker->run($config->batchLimit)+['quotaLimited'=>$limited->limited(),'expiredPending'=>$queue->expiredPending(),'obsoletePending'=>$queue->obsoletePending()];
    });
    echo json_encode($result,JSON_THROW_ON_ERROR)."\n";
} catch (Throwable) {
    fwrite(STDERR,"Remember delivery operation not confirmed; inspect durable state before retry. No blind resend.\n");exit(1);
}
