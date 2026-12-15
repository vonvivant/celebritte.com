<?php
declare(strict_types=1);

// Explicit offline CLI entry. Never install under webroot or enable automatically.
if (PHP_SAPI!=='cli') { http_response_code(404); exit(1); }
ini_set('display_errors','0'); ini_set('log_errors','0'); ini_set('zend.exception_ignore_args','1');
if ($argc!==5 || !in_array($argv[1]??'',['--check-config','--send-authorized','--send-authorized-with-unsubscribe-lab'],true)) {
    fwrite(STDERR,"Usage: organizer-worker.php --check-config|--send-authorized|--send-authorized-with-unsubscribe-lab DB_CONFIG PRIVATE_WORKER_DIRECTORY WEB_ROOT\n"); exit(2);
}
use Celebritte\Event\{PdoOrganizerUnsubscribe,UnsubscribeLinkMailTransport,PdoOrganizerMailSuppression,SuppressedOrganizerRecipient,PdoOrganizerOutbox,PdoOrganizerNotificationConsent,QuotaLimitedOrganizerOutbox,OrganizerOutboxWorker};
use Celebritte\Infrastructure\{DatabaseConfig,PhpRuntime,SmtpWorkerConfig,PdoSchemaSecurity};
use Celebritte\Security\FileRateLimitStore;
try {
    $root=dirname(__DIR__);
    require_once $root.'/src/organizer-runtime.php';
    require_once $root.'/src/Infrastructure/PhpRuntime.php';
    require_once $root.'/src/Infrastructure/SmtpWorkerConfig.php';
    require_once $root.'/src/Event/QuotaLimitedOrganizerOutbox.php';
    require_once $root.'/src/Infrastructure/SchemaSecurity.php';
    require_once $root.'/src/Infrastructure/PdoSchemaSecurity.php';
    PhpRuntime::assertSupported();
    $database=DatabaseConfig::load($argv[2],$argv[4],$root);
    $config=SmtpWorkerConfig::load($argv[3],$argv[4],$root);
    if ($argv[1]==='--check-config') { echo "WORKER_CONFIG_OK; no connection or send performed\n"; exit(0); }
    $links=$argv[1]==='--send-authorized-with-unsubscribe-lab';
    if ($links) {
        if (!preg_match('/\Acelebritte_lab_[a-z0-9_]{1,40}\z/D',$database->database)) throw new RuntimeException('Laboratory database required');
        require_once $root.'/src/publication-runtime.php';
    }
    $result=$config->exclusively(static function() use ($database,$config,$links): array {
        $pdo=$database->connect();
        if ($pdo->query('SELECT DATABASE()')->fetchColumn()!==$database->database || !str_contains((string)$pdo->query('SELECT VERSION()')->fetchColumn(),'MariaDB')) throw new RuntimeException('Unexpected worker database');
        // Reject broad, wrong-role or delegated credentials before any claim/quarantine or SMTP.
        PdoSchemaSecurity::columnRole($pdo,$links?'organizer_mail_links':'organizer_mail');
        // Verify required draft columns as an additional check, not complete schema acceptance.
        foreach ([
            'SELECT dedupe_key,workspace_id,event_id,occurrence_id,recipient_id,kind,locale,state,attempts,lease_generation,lease_until,available_at,created_at FROM organizer_outbox LIMIT 0',
            'SELECT email_digest,reason,blocked,version,changed_at FROM organizer_mail_suppression LIMIT 0',
            'SELECT workspace_id,event_id,recipient_id,email_digest,verified_at,enabled,enabled_at,version FROM organizer_notification_consent LIMIT 0',
            'SELECT id,email_key,email_verified_at,state FROM users LIMIT 0',
            'SELECT id,workspace_id,owner_user_id,lifecycle FROM events LIMIT 0',
            'SELECT workspace_id,user_id,role,state FROM memberships LIMIT 0',
        ] as $sql) if ($pdo->query($sql)===false) throw new RuntimeException('Worker schema unavailable');
        $mail=$config->transport();
        if ($links) {
            $s=$pdo->query('SELECT token_digest,email_digest,issued_at,expires_at FROM organizer_mail_unsubscribe_tokens LIMIT 0');
            if ($s===false) throw new RuntimeException('Unsubscribe draft unavailable');
            $s->closeCursor();
            $mail=new UnsubscribeLinkMailTransport($mail,new PdoOrganizerUnsubscribe($pdo),new PdoOrganizerMailSuppression($pdo));
        }
        $store=new QuotaLimitedOrganizerOutbox(new PdoOrganizerOutbox($pdo),new FileRateLimitStore($config->quotaDirectory()),$config->perMinute,$config->perQuarterHour);
        $worker=new OrganizerOutboxWorker($store,new SuppressedOrganizerRecipient(new PdoOrganizerNotificationConsent($pdo,true),new PdoOrganizerMailSuppression($pdo)),$mail);
        return $worker->run($config->batchLimit)+['quotaLimited'=>$store->limited()];
    });
    echo json_encode($result,JSON_THROW_ON_ERROR)."\n";
} catch (Throwable) {
    fwrite(STDERR,"Worker operation not confirmed; inspect private state before retry. No blind resend.\n"); exit(1);
}
