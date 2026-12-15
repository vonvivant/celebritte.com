<?php
declare(strict_types=1);

// Disposable test worker only; no production entry point, no tokens on argv or stdout.
if(PHP_SAPI!=='cli'||$argc!==4||$argv[1]!=='--disposable'){if(PHP_SAPI!=='cli')http_response_code(404);exit(2);}
ini_set('display_errors','0');ini_set('log_errors','0');ini_set('zend.exception_ignore_args','1');
use Celebritte\Infrastructure\{DatabaseConfig,MariaDbLab};
use Celebritte\Publication\PdoGuestAccess;
use Celebritte\Event\{PdoGuestRsvp,PdoGuestInbox};
use Celebritte\Identity\Credentials;
use Celebritte\Billing\{PdoBillingCheckout,PdoFreePublication,PdoFreeCampaignSelector};

try{
    $root=dirname(__DIR__);require_once $root.'/src/identity-runtime.php';require_once $root.'/src/publication-runtime.php';require_once $root.'/src/billing-runtime.php';
    require_once $root.'/src/Infrastructure/MariaDbLab.php';
    $config=DatabaseConfig::load($argv[2],$argv[3],$root);MariaDbLab::target($config->database);
    $db=$config->connect();
    if($db->query('SELECT DATABASE()')->fetchColumn()!==$config->database||!str_contains((string)$db->query('SELECT VERSION()')->fetchColumn(),'MariaDB'))throw new RuntimeException('Wrong database');
    $line=fgets(STDIN,8193);if(!is_string($line)||strlen($line)>8192||!str_ends_with($line,"\n"))throw new RuntimeException('Invalid worker input');
    $f=json_decode($line,true,8,JSON_THROW_ON_ERROR);
    if(!is_array($f)||!is_int($f['parent']??null)||$f['parent']<1||!is_string($f['op']??null))throw new RuntimeException('Invalid worker context');
    foreach(['w','e'] as $k)if(!is_string($f[$k]??null)||!preg_match('/\A[0-9a-f]{32}\z/D',$f[$k]))throw new RuntimeException('Invalid worker scope');
    if(!is_string($f['token']??null)||!preg_match('/\A[0-9a-f]{64}\z/D',$f['token']))throw new RuntimeException('Invalid worker credential');
    $lock='cele:'.substr(hash('sha256',$config->database),0,58);
    $q=$db->prepare('SELECT IS_USED_LOCK(?)');if(!$q->execute([$lock])||(int)$q->fetchColumn()!==$f['parent'])throw new RuntimeException('Parent lab lock absent');
    if($db->exec('SET SESSION innodb_lock_wait_timeout=5')===false)throw new RuntimeException('Lock budget unavailable');
    echo "READY\n";flush();
    if(fgets(STDIN,8)!=="GO\n")throw new RuntimeException('Worker not released');
    $result=match($f['op']){
        'redeem'=>(new PdoGuestAccess($db,'lab','sandbox'))->redeem($f['w'],$f['e'],$f['token'])===null?'DENIED':'REDEEMED',
        'rsvp'=>(new PdoGuestRsvp($db,'lab','sandbox'))->update($f['w'],$f['e'],$f['token'],$f['version'],'confirmed',$f['confirmed'])['result']??'DENIED',
        'inbox'=>(new PdoGuestInbox($db,'lab','sandbox'))->submit($f['w'],$f['e'],$f['token'],$f['request'],'wish','Synthetic concurrent wish')['result']??'DENIED',
        'checkout'=>(new PdoBillingCheckout($db,'lab','sandbox','AR','ARS',true,new PdoFreeCampaignSelector($db)))->create(Credentials::tokenDigest($f['token']),$f['w'],$f['e'],$f['request'],$f['price'],[],$f['coupon'])['result'],
        'grant'=>(new PdoFreePublication($db,'lab','sandbox','AR','ARS',null,true,new PdoFreeCampaignSelector($db)))->grant(Credentials::tokenDigest($f['token']),$f['w'],$f['e'],$f['order']),
        default=>throw new RuntimeException('Invalid worker operation')
    };
    if(!in_array($result,['DENIED','REDEEMED','UPDATED','CONFLICT','SUBMITTED','ALREADY_SUBMITTED','CREATED','COUPON_UNAVAILABLE','FREE_GRANTED','LIMIT'],true)||$db->inTransaction())throw new RuntimeException('Unconfirmed worker result');
    echo $result."\n";
}catch(Throwable){fwrite(STDERR,"Disposable race worker failed\n");exit(1);}
