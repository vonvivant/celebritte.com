<?php
declare(strict_types=1);

// Explicit sandbox CLI. Never install beneath webroot, schedule automatically, or create preferences here.
if(PHP_SAPI!=='cli'){http_response_code(404);exit(1);}
ini_set('display_errors','0');ini_set('log_errors','0');ini_set('zend.exception_ignore_args','1');
if($argc!==5||!in_array($argv[1]??'',['--check-config','--reconcile-sandbox'],true)){
    fwrite(STDERR,"Usage: mercadopago-worker.php --check-config|--reconcile-sandbox DB_CONFIG PRIVATE_DIRECTORY WEB_ROOT\n");exit(2);
}
use Celebritte\Infrastructure\{PhpRuntime,DatabaseConfig,MercadoPagoLabConfig,PdoSchemaSecurity};
use Celebritte\Billing\{PdoMercadoPagoInbox,PdoMercadoPagoReconcileTarget,MercadoPagoInboxWorker};
try{
    $root=dirname(__DIR__);require_once $root.'/src/billing-runtime.php';
    PhpRuntime::assertSupported();
    $db=DatabaseConfig::load($argv[2],$argv[4],$root);
    $config=MercadoPagoLabConfig::load($argv[3],$argv[4],$root);
    if($argv[1]==='--check-config'){echo "MP_SANDBOX_CONFIG_OK; no network or database I/O\n";exit(0);}
    if(!$config->enabled||!extension_loaded('curl'))throw new RuntimeException('Sandbox worker unavailable');
    // Require a disposable explicitly named database; production credentials cannot pass the configuration loader.
    if(!preg_match('/\Acelebritte_lab_[a-zA-Z0-9_]{1,40}\z/D',$db->database))throw new RuntimeException('Disposable lab database required');
    $pdo=$db->connect();
    if($pdo->query('SELECT DATABASE()')->fetchColumn()!==$db->database||!str_contains((string)$pdo->query('SELECT VERSION()')->fetchColumn(),'MariaDB'))throw new RuntimeException('Unexpected worker database');
    require_once $root.'/src/Infrastructure/SchemaSecurity.php';require_once $root.'/src/Infrastructure/PdoSchemaSecurity.php';
    PdoSchemaSecurity::columnRole($pdo,'mp_reconcile');
    foreach([
        'SELECT merchant,environment,receipt_key,payment_id,state,attempts,available_at,lease_until,outcome FROM billing_provider_inbox LIMIT 0',
        'SELECT id,workspace_id,event_id,merchant,environment,currency,state,quote_json,quote_hash FROM billing_orders LIMIT 0',
        'SELECT order_id,observation_hash,payment_id,observed_at,decision FROM billing_payment_ledger LIMIT 0',
        'SELECT order_id,workspace_id,event_id,granted_at,expires_at,revoked_at FROM billing_entitlements LIMIT 0',
        'SELECT order_id,payment_id,observed_at,observed_status,refunded_minor FROM billing_payment_bindings LIMIT 0',
    ] as $sql){$statement=$pdo->query($sql);if($statement===false)throw new RuntimeException('Worker schema unavailable');$statement->closeCursor();}
    $worker=new MercadoPagoInboxWorker(new PdoMercadoPagoInbox($pdo,$config->merchant,'sandbox'),$config->provider(),new PdoMercadoPagoReconcileTarget($pdo,$config->merchant,'sandbox'));
    $counts=[];
    for($i=0;$i<$config->batchLimit;$i++){$result=$worker->once();$counts[$result]=($counts[$result]??0)+1;if(in_array($result,['IDLE','STALE_LEASE'],true))break;}
    echo json_encode($counts,JSON_THROW_ON_ERROR)."\n";
}catch(Throwable){fwrite(STDERR,"Sandbox worker operation not confirmed; inspect durable queue before retry.\n");exit(1);}
