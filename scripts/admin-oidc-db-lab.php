<?php
declare(strict_types=1);

// MUTATING disposable exercise. Never run on a shared/production database. Synthetic rows retained.
if (PHP_SAPI!=='cli') { http_response_code(404); exit(1); }
ini_set('display_errors','0'); ini_set('log_errors','0'); ini_set('zend.exception_ignore_args','1');
if ($argc!==4 || ($argv[1]??'')!=='--disposable') {
    fwrite(STDERR,"Usage: admin-oidc-db-lab.php --disposable DB_CONFIG WEB_ROOT\n"); exit(2);
}
use Celebritte\Infrastructure\{DatabaseConfig,MariaDbLab,MigrationPlan,PdoSchemaTopology,PdoSchemaColumns,PdoSchemaIntegrity,PdoSchemaSecurity};
use Celebritte\Admin\{AdminSeedVault,AdminTotp,AdminThrottle,PdoAdminAccess,PdoAdminProvisioner,PdoAdminPrices};
use Celebritte\Identity\{Credentials,OidcProvider,OidcEncoding,OidcIdentity,PdoOidcAttempts,PdoFederatedAccounts,PdoPasswordSessionStore};
use Celebritte\Security\FileRateLimitStore;
use Celebritte\Billing\PriceVersion;

$n=0;
function expect(bool $ok):void { global $n;if (!$ok) throw new RuntimeException('Lab assertion failed');++$n; }
function writeRow(PDO $db,string $sql,#[\SensitiveParameter] array $params):void
{ $s=$db->prepare($sql); expect($s->execute($params)&&$s->rowCount()===1); }

$root=dirname(__DIR__);$stage='load';$db=null;$second=null;$held=false;$lock=null;$ok=false;$quotaDir=null;
try {
    require_once $root.'/src/identity-runtime.php';
    require_once $root.'/src/admin-runtime.php';
    require_once $root.'/src/oidc-runtime.php';
    foreach (['MariaDbLab','MigrationPlan','SchemaTopology','PdoSchemaTopology','SchemaColumns','PdoSchemaColumns','SchemaIntegrity','PdoSchemaIntegrity','SchemaSecurity','PdoSchemaSecurity'] as $class)
        require_once $root.'/src/Infrastructure/'.$class.'.php';
    $config=DatabaseConfig::load($argv[2],$argv[3],$root); MariaDbLab::target($config->database);
    $stage='connect';$db=$config->connect();
    expect($db->query('SELECT DATABASE()')->fetchColumn()===$config->database&&str_contains((string)$db->query('SELECT VERSION()')->fetchColumn(),'MariaDB'));
    $stage='lock';$lock='cele:'.substr(hash('sha256',$config->database),0,58);
    $s=$db->prepare('SELECT GET_LOCK(?,0)');expect($s->execute([$lock])&&(int)$s->fetchColumn()===1);$held=true;
    $stage='base-audit';PdoSchemaSecurity::objects($db);PdoSchemaTopology::verify($db);PdoSchemaColumns::verify($db);
    PdoSchemaIntegrity::verify($db,MigrationPlan::inventory($root.'/database/migrations'));
    $counts=[];foreach(MariaDbLab::TABLES as $table)$counts[$table]=$db->query('SELECT COUNT(*) FROM '.$table)->fetchColumn();
    MariaDbLab::emptyApplication($counts);
    $stage='draft-preflight';$ddl=[];
    // Verify every input before the first implicit DDL commit. No retries or destructive cleanup.
    foreach ([
        ['005_billing_checkout.sql','43767aa8be1f28737f2a70ad23579588a7bea992',['billing_price_versions','billing_price_addons','billing_coupons','billing_orders']],
        ['013_admin_access.sql','fb2d072b0446fafa86c281c34f0c9311fda9f0f6',['admin_principals','admin_sessions','admin_audit','admin_provision_audit']],
        ['014_admin_catalog_mutex.sql','e3a293ca43301bc05b7b00cc4d26c355d1677459',['admin_catalog_mutex','@mutex']],
        ['017_oidc_attempts.sql','9afdd1ea391c559cec7511bf63b725f02656e0f7',['oidc_attempts']],
    ] as [$name,$hash,$tables]) {
        $sql=file_get_contents($root.'/database/drafts/'.$name);
        expect(is_string($sql)&&sha1('blob '.strlen($sql)."\0".$sql)===$hash);
        $parts=array_map('trim',explode(';',(string)preg_replace('/^--[^\r\n]*(?:\r?\n|$)/m','',$sql)));
        expect(array_pop($parts)===''&&count($parts)===count($tables));
        foreach($parts as $i=>$part){expect($tables[$i]==='@mutex'?$part==='INSERT INTO admin_catalog_mutex(id) VALUES(1)':str_starts_with($part,'CREATE TABLE '.$tables[$i].' ('));$ddl[]=$part;}
    }
    $stage='draft-ddl';foreach($ddl as $statement)expect($db->exec($statement)!==false);
    $stage='fixtures';$second=$config->connect();expect($second->query('SELECT CONNECTION_ID()')->fetchColumn()!==$db->query('SELECT CONNECTION_ID()')->fetchColumn());
    // Freeze ONLY the two disposable session clocks so TOTP boundary tests cannot race wall time.
    $now=(int)$db->query('SELECT UNIX_TIMESTAMP()')->fetchColumn();
    foreach([$db,$second] as $conn){expect($conn->exec('SET timestamp='.(string)$now)!==false);expect((int)$conn->query('SELECT UNIX_TIMESTAMP()')->fetchColumn()===$now);}
    $accounts=[];foreach(['admin','local'] as $name){
        $u=random_bytes(16);$base=random_bytes(32);$pass=bin2hex(random_bytes(24));$email='lab-'.bin2hex($u).'@example.invalid';
        writeRow($db,"INSERT INTO users(id,email_key,password_hash,email_verified_at,state,locale,created_at) VALUES(?,?,?,UTC_TIMESTAMP(6),'ACTIVE','es',UTC_TIMESTAMP(6))",[$u,$email,Credentials::hashPassword($pass)]);
        writeRow($db,'INSERT INTO sessions(token_digest,user_id,created_at,expires_at) VALUES(?,?,UTC_TIMESTAMP(6),UTC_TIMESTAMP(6)+INTERVAL 1 HOUR)',[$base,$u]);
        $accounts[$name]=['id'=>bin2hex($u),'base'=>$base,'pass'=>$pass,'email'=>$email];
    }
    $a=$accounts['admin'];$b=$accounts['local'];
    $stage='quota';
    $quotaDir=dirname($argv[2]).'/admin-lab-quota-'.bin2hex(random_bytes(12));
    expect(mkdir($quotaDir,0700));
    expect(file_put_contents($quotaDir.'/quota.lock','')===0&&chmod($quotaDir.'/quota.lock',0600));
    $initial='{"last":0,"buckets":[]}';expect(file_put_contents($quotaDir.'/quota.json',$initial)===strlen($initial)&&chmod($quotaDir.'/quota.json',0600));
    $vault=new AdminSeedVault(random_bytes(32));$quota=new AdminThrottle(new FileRateLimitStore($quotaDir),random_bytes(32));
    $provision=new PdoAdminProvisioner($db,$vault);$provision2=new PdoAdminProvisioner($second,$vault);
    $access=new PdoAdminAccess($db,$vault,$quota);$access2=new PdoAdminAccess($second,$vault,$quota);
    $stage='mfa';
    $counter=intdiv($now,30);
    // Avoid the extremely rare collision of adjacent random TOTP fixture codes.
    do{$seed=random_bytes(20);$codes=array_map(fn($c)=>AdminTotp::code($seed,$c),[$counter-1,$counter,$counter+1]);}while(count(array_unique($codes))!==3);
    expect($provision->enroll($a['id'],'FINANCE',0,$seed,$codes[0],'Synthetic enrollment',1000)==='ENROLL');
    expect($provision2->enroll($a['id'],'FINANCE',0,$seed,$codes[0],'Synthetic enrollment',1000)==='CONFLICT');
    expect($access2->elevate($b['base'],$b['pass'],$codes[1],'127.0.0.1')===null);
    expect($access->elevate($a['base'],$a['pass'],$codes[0],'127.0.0.1')===null);
    $elevated=$access->elevate($a['base'],$a['pass'],$codes[1],'127.0.0.1');expect(is_array($elevated)&&$elevated['role']==='FINANCE'&&$elevated['expiresAt']===$now+900);
    $admin=Credentials::tokenDigest($elevated['token']);
    expect($access2->elevate($a['base'],$a['pass'],$codes[1],'127.0.0.1')===null);
    expect($second->beginTransaction());
    expect($access2->actorWithin($admin,$a['base'],'prices.write',true)['id']===$a['id']);
    expect($access2->actorWithin($admin,$a['base'],'events.write',true)===null&&$access2->actorWithin($admin,$b['base'],'prices.read',false)===null);
    expect($second->commit());
    $stage='catalog';$prices=new PdoAdminPrices($db,$access);$prices2=new PdoAdminPrices($second,$access2);
    $p=new PriceVersion(bin2hex(random_bytes(16)),'lab','AR','ARS',10000,2100,30,$now-60,$now+3600,['photos'=>['minor'=>1000,'max'=>2]]);
    $p2=new PriceVersion(bin2hex(random_bytes(16)),'lab','AR','ARS',11000,2100,30,$now-30,$now+3600);
    expect($prices->create($admin,$a['base'],$p,false,'Synthetic price')['result']==='CREATED');
    expect($prices2->create($admin,$a['base'],$p,false,'Synthetic duplicate')['result']==='CONFLICT');
    expect($prices2->availability($admin,$a['base'],$p->id,'1',false,true,'Synthetic activation')['result']==='SAVED');
    expect($prices2->availability($admin,$a['base'],$p->id,'1',false,true,'Synthetic stale')['result']==='CONFLICT');
    expect($prices->create($admin,$a['base'],$p2,false,'Synthetic price')['result']==='CREATED');
    expect($prices2->availability($admin,$a['base'],$p2->id,'1',false,true,'Synthetic overlap')['result']==='OVERLAP');
    expect(count($prices2->list($admin,$a['base'])['prices'])===2&&$prices2->list($admin,$b['base'])===null);
    $stage='oidc-attempt';$google=new OidcProvider('google','synthetic-client',bin2hex(random_bytes(24)));
    $alternate=new OidcProvider('google','synthetic-client-other',bin2hex(random_bytes(24)));
    $ms=new OidcProvider('microsoft','synthetic-ms',bin2hex(random_bytes(24)),OidcProvider::CONSUMER_TENANT);
    $key=random_bytes(32);$attempts=new PdoOidcAttempts($db,$key);$attempts2=new PdoOidcAttempts($second,$key);
    $state=OidcEncoding::generate();$browser=Credentials::issueToken();$nonce=OidcEncoding::generate();$verifier=OidcEncoding::generate();
    $attempts->issue($google,$state,$browser,$nonce,$verifier,'signup','lab-social','pt',null);
    $row=$db->query('SELECT secret_envelope,state_digest,browser_digest FROM oidc_attempts')->fetch(PDO::FETCH_ASSOC);
    expect(strlen($row['secret_envelope'])===126&&!str_contains($row['secret_envelope'],$nonce)&&$row['state_digest']===hash('sha256',$state,true)&&$row['browser_digest']===Credentials::tokenDigest($browser));
    expect($attempts2->consume($alternate,$state,$browser)===null&&$attempts2->consume($ms,$state,$browser)===null&&$attempts2->consume($google,$state,Credentials::issueToken())===null);
    expect($attempts2->consume($google,$state,$browser)===['nonce'=>$nonce,'verifier'=>$verifier,'mode'=>'signup','slug'=>'lab-social','locale'=>'pt','baseDigest'=>null]);
    expect($attempts->consume($google,$state,$browser)===null);
    $state2=OidcEncoding::generate();$attempts->issue($google,$state2,$browser,$nonce,$verifier,'login',null,'es',null);
    writeRow($db,'UPDATE oidc_attempts SET created_at=?,expires_at=? WHERE state_digest=?',[$now-601,$now-1,hash('sha256',$state2,true)]);
    expect($attempts2->consume($google,$state2,$browser)===null&&(int)$db->query('SELECT COUNT(*) FROM oidc_attempts')->fetchColumn()===0);
    $stage='federation';$federated=new PdoFederatedAccounts($db);$federated2=new PdoFederatedAccounts($second);
    $googleId=new OidcIdentity($google->issuer,'synthetic-google-sub','new-'.bin2hex(random_bytes(8)).'@example.invalid',true,$now+300);
    expect($federated->authenticate($googleId,'login',null,'es',null)===['result'=>'DENIED']);
    $login=$federated->authenticate($googleId,'signup','lab-social','pt',null);expect($login['result']==='AUTHENTICATED');
    $sessions=new PdoPasswordSessionStore($second);
    $socialUser=$sessions->resolve(Credentials::tokenDigest($login['token']));expect(is_string($socialUser)&&$socialUser!==$a['id']&&$socialUser!==$b['id']);
    $login2=$federated2->authenticate($googleId,'login',null,'es',null);expect($login2['result']==='AUTHENTICATED'&&$sessions->resolve(Credentials::tokenDigest($login2['token']))===$socialUser);
    $collision=new OidcIdentity($google->issuer,'synthetic-collision',$b['email'],true,$now+300);
    expect($federated->authenticate($collision,'signup','lab-other','es',null)===['result'=>'DENIED']);
    $microsoftId=new OidcIdentity($ms->issuer,'synthetic-ms-sub',$b['email'],false,$now+300);
    expect($federated->authenticate($microsoftId,'signup','lab-ms','es',null)===['result'=>'EMAIL_PROOF_REQUIRED']);
    expect(!$federated->permitsLink($a['base'],$a['pass'])&&!$federated2->permitsLink($b['base'],'wrong-password')&&$federated2->permitsLink($b['base'],$b['pass']));
    expect($federated->authenticate($microsoftId,'link',null,'es',$a['base'])===['result'=>'DENIED']);
    expect($federated2->authenticate($microsoftId,'link',null,'es',$b['base'])===['result'=>'LINKED']);
    expect($sessions->resolve($b['base'])===null&&$sessions->resolve($a['base'])===$a['id']);
    $linked=$federated->authenticate($microsoftId,'login',null,'es',null);
    expect($linked['result']==='AUTHENTICATED'&&$sessions->resolve(Credentials::tokenDigest($linked['token']))===$b['id']);
    $stage='federated-expiry';
    $unsafe=$config->connect();expect($unsafe->exec('SET autocommit=0')!==false);
    expect(!(new PdoFederatedAccounts($unsafe))->permitsLink($a['base'],$a['pass']));$unsafe=null;
    $expired=new OidcIdentity($google->issuer,'synthetic-expired','expired-'.bin2hex(random_bytes(8)).'@example.invalid',true,$now);
    $before=(int)$db->query('SELECT COUNT(*) FROM users')->fetchColumn();
    expect($federated->authenticate($expired,'signup','lab-expired','es',null)===['result'=>'DENIED']);
    expect((int)$db->query('SELECT COUNT(*) FROM users')->fetchColumn()===$before);
    $expiredLinked=new OidcIdentity($google->issuer,'synthetic-google-sub',null,false,$now);
    $before=(int)$db->query('SELECT COUNT(*) FROM sessions')->fetchColumn();
    expect($federated2->authenticate($expiredLinked,'login',null,'es',null)===['result'=>'DENIED']);
    expect((int)$db->query('SELECT COUNT(*) FROM sessions')->fetchColumn()===$before);
    $stage='disable';
    expect($provision2->disable($a['id'],1,'Synthetic disable',1000)==='DISABLE');
    expect($prices2->list($admin,$a['base'])===null&&$prices2->availability($admin,$a['base'],$p->id,'2',true,false,'Synthetic revoked')['result']==='DENIED');
    expect((int)$db->query('SELECT COUNT(*) FROM admin_provision_audit')->fetchColumn()===2&&(int)$db->query('SELECT COUNT(*) FROM admin_audit')->fetchColumn()===4);
    expect((int)$db->query('SELECT COUNT(*) FROM identities')->fetchColumn()===2);
    $ok=true;
} catch(Throwable) {fwrite(STDERR,"Admin/OIDC DB lab not confirmed at ".$stage."; discard isolated schema; no provider call or deploy\n");}
finally {
    foreach([$second,$db] as $connection)if($connection instanceof PDO&&$connection->inTransaction()){try{if(!$connection->rollBack())$ok=false;}catch(Throwable){$ok=false;}}
    if($held&&$db instanceof PDO){try{$stmt=$db->prepare('SELECT RELEASE_LOCK(?)');if(!$stmt->execute([$lock])||(int)$stmt->fetchColumn()!==1)$ok=false;}catch(Throwable){$ok=false;}}
    if($quotaDir!==null&&is_dir($quotaDir)){
        foreach(['quota.json','quota.lock'] as $name)if(is_file($quotaDir.'/'.$name)&&!unlink($quotaDir.'/'.$name))$ok=false;
        if(!rmdir($quotaDir))$ok=false;
    }
}
if(!$ok)exit(1);
echo "ADMIN_OIDC_DB_LAB_OK; $n assertions; synthetic identities and session clocks; no provider call or production approval\n";
