<?php
declare(strict_types=1);

// No automatic scheduling or production mode. Real SMTP requires an explicit private lab allowlist.
if(PHP_SAPI!=='cli'){http_response_code(404);exit(1);}
ini_set('display_errors','0');ini_set('log_errors','0');ini_set('zend.exception_ignore_args','1');
if($argc!==6||!in_array($argv[1]??'',['--check-config','--send-authorized-lab'],true)){
    fwrite(STDERR,"Usage: identity-mail-worker.php --check-config|--send-authorized-lab DB_CONFIG KEY_DIR PRIVATE_SMTP_DIR WEB_ROOT\n");exit(2);
}
use Celebritte\Infrastructure\{DatabaseConfig,IdentityMailKeyConfig,IdentityMailLabBootstrap,MariaDbLab,PhpRuntime,SmtpWorkerConfig};
use Celebritte\Security\FileRateLimitStore;
try{
    $root=dirname(__DIR__);require_once $root.'/src/identity-mail-runtime.php';
    require_once $root.'/src/Event/ImplicitTlsSmtpTransport.php';
    foreach(['MariaDbLab','PhpRuntime','SmtpWorkerConfig'] as $class)require_once $root.'/src/Infrastructure/'.$class.'.php';
    PhpRuntime::assertSupported();
    $database=DatabaseConfig::load($argv[2],$argv[5],$root);MariaDbLab::target($database->database);
    $key=IdentityMailKeyConfig::load($argv[3],$argv[5],$root);$key->assertDisjoint($argv[4]);
    $smtp=SmtpWorkerConfig::load($argv[4],$argv[5],$root);
    // Validates the allowlist before any connection or send.
    $transport=$key->laboratoryTransport($smtp->transport());
    if($argv[1]==='--check-config'){echo "IDENTITY_MAIL_CONFIG_OK; no connection or send performed\n";exit(0);}
    $out=$smtp->exclusively(static function()use($database,$key,$smtp,$transport):array{
        $pdo=$database->connect();
        if($pdo->query('SELECT DATABASE()')->fetchColumn()!==$database->database)throw new RuntimeException('Unexpected mail database');
        $worker=IdentityMailLabBootstrap::worker($pdo,$key->vault(),$transport,new FileRateLimitStore($smtp->quotaDirectory()),$smtp->perMinute,$smtp->perQuarterHour);
        // Check schema before claiming. No migration or repair is performed here.
        foreach(['SELECT token_digest,email_digest,locale,envelope,state,attempts,available_at,lease_until FROM identity_mail_outbox LIMIT 0','SELECT token_digest,user_id,purpose,consumed_at,revoked_at,expires_at FROM identity_tokens LIMIT 0','SELECT id,email_key,state,email_verified_at,password_hash FROM users LIMIT 0'] as $sql){$q=$pdo->query($sql);if($q===false)throw new RuntimeException('Identity mail schema unavailable');$q->closeCursor();}
        return $worker->run($smtp->batchLimit);
    });
    echo json_encode($out,JSON_THROW_ON_ERROR)."\n";
}catch(Throwable){fwrite(STDERR,"Identity mail worker operation not confirmed; inspect private state, do not resend uncertain mail\n");exit(1);}
