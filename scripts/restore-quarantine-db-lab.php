<?php
declare(strict_types=1);

// Mutates ONLY the disposable restored clone after equality and integrity validation.
if(PHP_SAPI!=='cli'){http_response_code(404);exit(1);}
ini_set('display_errors','0');ini_set('log_errors','0');ini_set('zend.exception_ignore_args','1');
if($argc!==4||$argv[1]!=='--disposable'){fwrite(STDERR,"Usage: restore-quarantine-db-lab.php --disposable DB_CONFIG WEB_ROOT\n");exit(2);}
use Celebritte\Infrastructure\{DatabaseConfig,MariaDbLab,PdoRestoredAccessFence};
use Celebritte\Publication\PdoPublishedEventReader;
use Celebritte\Studio\StudioProjectValidator;
use Celebritte\Identity\{Credentials,PdoPasswordSessionStore};
$n=0;function expect(bool $ok):void{global $n;if(!$ok)throw new RuntimeException('Recovery assertion failed');++$n;}
$stage='load';
try{
    $root=dirname(__DIR__);require_once $root.'/src/identity-runtime.php';require_once $root.'/src/publication-runtime.php';
    foreach(['MariaDbLab','SchemaSecurity','PdoSchemaSecurity','PdoRestoredAccessFence'] as $class)require_once $root.'/src/Infrastructure/'.$class.'.php';
    $cfg=DatabaseConfig::load($argv[2],$argv[3],$root);MariaDbLab::target($cfg->database);$db=$cfg->connect();
    expect($db->query('SELECT DATABASE()')->fetchColumn()===$cfg->database);
    // The clone is already byte-compared. Seed a synthetic active credential so every run verifies positive invalidation.
    $stage='fixture';
    $u=$db->query("SELECT id FROM users WHERE state='ACTIVE' AND email_verified_at IS NOT NULL LIMIT 1")->fetchColumn();
    expect(is_string($u)&&strlen($u)===16);
    $token=Credentials::issueToken();$digest=Credentials::tokenDigest($token);
    $q=$db->prepare('INSERT INTO sessions(token_digest,user_id,created_at,expires_at) VALUES(?,?,UTC_TIMESTAMP(6),UTC_TIMESTAMP(6)+INTERVAL 1 HOUR)');
    expect($q->execute([$digest,$u])&&$q->rowCount()===1);
    $q=$db->prepare("INSERT INTO identity_tokens(token_digest,user_id,purpose,created_at,expires_at) VALUES(?,?,'RESET_PASSWORD',UTC_TIMESTAMP(6),UTC_TIMESTAMP(6)+INTERVAL 1 HOUR)");
    $reset=random_bytes(32);expect($q->execute([$reset,$u])&&$q->rowCount()===1);
    $sessionStore=new PdoPasswordSessionStore($db);expect($sessionStore->resolve($digest)===bin2hex($u));
    $tables=$db->query('SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE()')->fetchAll(PDO::FETCH_COLUMN);
    // Record all unrelated business-table row counts: no payment/outbox rewrite is authorized here.
    $preserved=[];
    foreach(['users','identities','memberships','event_revisions','event_drafts','billing_orders','billing_entitlements','billing_free_grants','organizer_outbox','organizer_mail_suppression','admin_audit','admin_provision_audit'] as $t)if(in_array($t,$tables,true))$preserved[$t]=(int)$db->query('SELECT COUNT(*) FROM '.$t)->fetchColumn();
    $stage='rollback';
    // Force the second write to fail after session revocation. Only on this disposable clone;
    // the synthetic CHECK is removed after confirmed rollback, before the real fence is attempted.
    expect($db->exec("ALTER TABLE identity_tokens ADD CONSTRAINT lab_restore_rollback CHECK (token_digest<>UNHEX('".bin2hex($reset)."') OR revoked_at IS NULL)")!==false);
    $rejected=false;
    try{PdoRestoredAccessFence::apply($db);}catch(RuntimeException $ex){$rejected=$ex->getMessage()==='Recovery fence not confirmed; discard restored clone';}
    expect($rejected&&!$db->inTransaction()&&$sessionStore->resolve($digest)===bin2hex($u));
    $probe=$db->prepare('SELECT revoked_at FROM identity_tokens WHERE token_digest=?');expect($probe->execute([$reset])&&$probe->fetchColumn()===null);
    expect($db->exec('ALTER TABLE identity_tokens DROP CONSTRAINT lab_restore_rollback')!==false);
    $stage='fence';
    $out=PdoRestoredAccessFence::apply($db);expect($out['sessions']>=1&&$out['identity_tokens']>=1);
    $q=$db->prepare('SELECT revoked_at FROM sessions WHERE token_digest=?');expect($q->execute([$digest])&&is_string($q->fetchColumn()));
    expect($sessionStore->resolve($digest)===null);
    expect($probe->execute([$reset])&&is_string($probe->fetchColumn()));
    foreach($preserved as $t=>$count)expect((int)$db->query('SELECT COUNT(*) FROM '.$t)->fetchColumn()===$count);
    if(in_array('identity_mail_outbox',$tables,true)){
        expect(($out['identity_mail_outbox']??0)>=1);
        expect((int)$db->query("SELECT COUNT(*) FROM identity_mail_outbox WHERE state IN ('PENDING','LEASED') OR envelope IS NOT NULL")->fetchColumn()===0);
    }
    $stage='idempotence';
    $again=PdoRestoredAccessFence::apply($db);expect(array_keys($again)===array_keys($out)&&array_sum($again)===0);
    expect(!$db->inTransaction());
    if(in_array('event_publications',$tables,true)){
        $service=new PdoPublishedEventReader($db,StudioProjectValidator::fromCatalog(),'lab','sandbox',false);
        foreach(['lab-owner-a','lab-owner-b'] as $profile)expect($service->readPublicBySlug($profile,'lab-race')===null);
    }
    echo "RESTORE_QUARANTINE_OK; $n assertions; access withdrawn; workers remain disabled\n";
}catch(Throwable){fwrite(STDERR,"Restore quarantine not confirmed at ".$stage."; assertion ".($n+1)."; discard isolated schema\n");exit(1);}
