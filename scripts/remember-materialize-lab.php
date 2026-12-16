<?php
declare(strict_types=1);
// Explicit single-event laboratory operation. Never install under webroot or schedule automatically.
if (PHP_SAPI!=='cli') {http_response_code(404);exit(1);}
ini_set('display_errors','0');ini_set('log_errors','0');ini_set('zend.exception_ignore_args','1');
if ($argc!==7||!in_array($argv[1]??'',['--check-config','--materialize-lab'],true)||!in_array($argv[6]??'',['--activities-only','--with-main-date'],true)) {
    fwrite(STDERR,"Usage: remember-materialize-lab.php --check-config|--materialize-lab DB_CONFIG WEB_ROOT WORKSPACE_ID EVENT_ID --activities-only|--with-main-date\n");exit(2);
}
use Celebritte\Infrastructure\{DatabaseConfig,PhpRuntime,PdoSchemaSecurity};
use Celebritte\Event\{OwnerEvents,PdoRememberMaterializer};
try {
    $root=dirname(__DIR__);require_once $root.'/src/organizer-runtime.php';require_once $root.'/src/Infrastructure/PhpRuntime.php';
    require_once $root.'/src/Infrastructure/SchemaSecurity.php';
    require_once $root.'/src/Infrastructure/PdoSchemaSecurity.php';
    PhpRuntime::assertSupported();OwnerEvents::id($argv[4]);OwnerEvents::id($argv[5]);
    $database=DatabaseConfig::load($argv[2],$argv[3],$root);
    if (!preg_match('/\Acelebritte_lab_[a-z0-9_]{1,40}\z/D',$database->database)) throw new RuntimeException('Laboratory database required');
    if ($argv[1]==='--check-config') {echo "REMEMBER_CONFIG_OK; no connection or materialization performed\n";exit(0);}
    $pdo=$database->connect();
    if ($pdo->query('SELECT DATABASE()')->fetchColumn()!==$database->database||!str_contains((string)$pdo->query('SELECT VERSION()')->fetchColumn(),'MariaDB')) throw new RuntimeException('Unexpected database');
    $main=$argv[6]==='--with-main-date';
    // Audit the exact service role before reading drafts or writing any occurrence.
    PdoSchemaSecurity::columnRole($pdo,$main?'remember_materialize_timing':'remember_materialize');
    $queries=[
        'SELECT workspace_id,event_id,rule_id,version,rule_json,created_at FROM organizer_remember_rule_revisions LIMIT 0',
        'SELECT workspace_id,event_id,recipient_id,email_digest,verified_at,enabled,enabled_at,version FROM organizer_remember_consent LIMIT 0',
        'SELECT workspace_id,event_id,rule_id,ordinal,occurrence_id,rule_version,recipient_id,consent_version,planned_at,anchor_at,created_at FROM organizer_remember_occurrences LIMIT 0',
        'SELECT workspace_id,event_id,id,starts_at FROM organizer_schedule LIMIT 0',
    ];
    if ($main) $queries[]='SELECT workspace_id,event_id,version,starts_at,time_zone FROM organizer_event_timing_revisions LIMIT 0';
    foreach ($queries as $sql) if ($pdo->query($sql)===false) throw new RuntimeException('Draft schema unavailable');
    $result=(new PdoRememberMaterializer($pdo,$main))->materializeEvent($argv[4],$argv[5]);
    echo json_encode($result,JSON_THROW_ON_ERROR)."\n";
} catch(Throwable) {
    fwrite(STDERR,"Remember laboratory operation not confirmed. No mail was sent.\n");exit(1);
}
