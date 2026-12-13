<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit(1);}
ini_set('display_errors','0');ini_set('log_errors','0');ini_set('zend.exception_ignore_args','1');
use Celebritte\Infrastructure\{AdminLabConfig,DatabaseConfig,PhpRuntime};
use Celebritte\Admin\PdoAdminProvisioner;
try{
    $mode=$argv[1]??'';$root=dirname(__DIR__);require_once $root.'/src/admin-runtime.php';PhpRuntime::assertSupported();
    if($mode==='--prepare-seed'&&$argc===5){
        $config=AdminLabConfig::load($argv[2],$argv[3],$root);$config->prepareSeed($argv[4]);
        echo "Private enrollment file created. Import its Base32 seed into the authenticator; do not share or log it.\n";exit(0);
    }
    if(!in_array($mode,['--enroll','--disable'],true)||$argc!==($mode==='--enroll'?9:8))throw new RuntimeException('Invalid usage');
    // Only disposable named laboratory DB. Paths and IDs come from trusted local operator.
    $db=DatabaseConfig::load($argv[2],$argv[4],$root);$config=AdminLabConfig::load($argv[3],$argv[4],$root);
    if(!preg_match('/\Acelebritte_lab_[a-zA-Z0-9_]{1,40}\z/D',$db->database)||!preg_match('/\A(?:0|[1-9][0-9]{0,17})\z/D',$argv[6])||!function_exists('posix_geteuid'))throw new RuntimeException('Lab database/generation required');
    $pdo=$db->connect();
    if($pdo->query('SELECT DATABASE()')->fetchColumn()!==$db->database||!str_contains((string)$pdo->query('SELECT VERSION()')->fetchColumn(),'MariaDB'))throw new RuntimeException('Invalid lab database');
    $provisioner=new PdoAdminProvisioner($pdo,$config->vault());$operator=posix_geteuid();
    if($mode==='--disable')$result=$provisioner->disable($argv[5],(int)$argv[6],$argv[7],$operator);
    else{
        $seed=$config->readSeed($argv[5]);$proof=fgets(STDIN,9);
        if(!is_string($proof)||!preg_match('/\A[0-9]{6}\r?\n\z/D',$proof))throw new RuntimeException('One TOTP line required on stdin');
        try{$result=$provisioner->enroll($argv[5],$argv[7],(int)$argv[6],$seed,rtrim($proof,"\r\n"),$argv[8],$operator);}finally{sodium_memzero($seed);sodium_memzero($proof);}
    }
    echo $result."\n";
    if(in_array($result,['ENROLL','ROTATE'],true))echo "Remove the staged enrollment file from the private directory after verifying the committed generation. Never keep a plaintext seed backup there.\n";
    exit(in_array($result,['ENROLL','ROTATE','DISABLE','UNCHANGED'],true)?0:1);
}catch(Throwable){fwrite(STDERR,"Admin provisioning not confirmed. Usage: --prepare-seed PRIVATE_DIRECTORY WEB_ROOT USER_ID | --enroll DB_CONFIG PRIVATE_DIRECTORY WEB_ROOT USER_ID EXPECTED_GENERATION ROLE REASON (TOTP via stdin) | --disable DB_CONFIG PRIVATE_DIRECTORY WEB_ROOT USER_ID EXPECTED_GENERATION REASON. Inspect private state before retry.\n");exit(1);}
