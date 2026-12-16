<?php
declare(strict_types=1);
// Disposable follow-up; no provider HTTP, real identities or production deployment.
if(PHP_SAPI!=='cli'){http_response_code(404);exit(1);}
ini_set('display_errors','0');ini_set('log_errors','0');ini_set('zend.exception_ignore_args','1');
if($argc!==8||$argv[1]!=='--disposable'){fwrite(STDERR,"Usage: oidc-restricted-db-lab.php --disposable FIXTURE ATTEMPTS ACCOUNTS PROOF UNLINK WEB_ROOT\n");exit(2);}
use Celebritte\Infrastructure\{DatabaseConfig,MariaDbLab,OidcLabConfig};
use Celebritte\Identity\{Credentials,OidcProvider,OidcEncoding,OidcIdentity,PdoOidcAttempts,PdoFederatedAccounts};
$n=0;$db=null;$held=false;$lock=null;$ok=false;$stage='load';
function expect(bool $ok):void{global $n;if(!$ok)throw new RuntimeException('OIDC restricted assertion failed');++$n;}
function denied(PDO $pdo,string $sql):void{try{$pdo->exec($sql);}catch(PDOException $e){expect(in_array((int)($e->errorInfo[1]??0),[1044,1142,1143],true));return;}throw new RuntimeException('Unexpected SQL grant');}
function one(PDO $pdo,string $sql,array $args):void{$s=$pdo->prepare($sql);expect($s->execute($args)&&$s->rowCount()===1);}
try{
    $root=dirname(__DIR__);require_once $root.'/src/oidc-runtime.php';require_once $root.'/src/Infrastructure/MariaDbLab.php';
    $cfg=DatabaseConfig::load($argv[2],$argv[7],$root);MariaDbLab::target($cfg->database);$db=$cfg->connect();$connections=[];
    foreach([3,4,5,6] as $index){$c=DatabaseConfig::load($argv[$index],$argv[7],$root);expect($c->host===$cfg->host&&$c->port===$cfg->port&&$c->database===$cfg->database);$connections[]=$c->connect();}
    [$attempts,$accounts,$proof,$unlink]=$connections;
    expect(count(array_unique(array_map(fn(PDO $p)=>$p->query('SELECT CURRENT_USER()')->fetchColumn(),[$db,...$connections])))===5);
    OidcLabConfig::auditConnections($attempts,$accounts,$proof,$cfg->database,$unlink);expect(true);
    $rejected=false;try{OidcLabConfig::auditConnections($attempts,$db,$proof,$cfg->database);}catch(RuntimeException){$rejected=true;}expect($rejected);
    $lock='cele:'.substr(hash('sha256',$cfg->database),0,58);$q=$db->prepare('SELECT GET_LOCK(?,0)');expect($q->execute([$lock])&&(int)$q->fetchColumn()===1);$held=true;
    $stage='attempts';$provider=new OidcProvider('google','synthetic-restricted',bin2hex(random_bytes(24)));
    $alternate=new OidcProvider('google','synthetic-alternate',bin2hex(random_bytes(24)));
    $store=new PdoOidcAttempts($attempts,random_bytes(32));
    $state=OidcEncoding::generate();$browser=Credentials::issueToken();$nonce=OidcEncoding::generate();$verifier=OidcEncoding::generate();
    $store->issue($provider,$state,$browser,$nonce,$verifier,'login',null,'es',null);
    expect($store->consume($alternate,$state,$browser)===null&&$store->consume($provider,$state,Credentials::issueToken())===null);
    expect($store->consume($provider,$state,$browser)===['nonce'=>$nonce,'verifier'=>$verifier,'mode'=>'login','slug'=>null,'locale'=>'es','baseDigest'=>null]);
    expect($store->consume($provider,$state,$browser)===null);
    $expired=OidcEncoding::generate();$store->issue($provider,$expired,$browser,$nonce,$verifier,'login',null,'es',null);
    one($db,'UPDATE oidc_attempts SET created_at=UNIX_TIMESTAMP()-601,expires_at=UNIX_TIMESTAMP()-1 WHERE state_digest=?',[hash('sha256',$expired,true)]);
    expect($store->consume($provider,$expired,$browser)===null);
    $stage='account';$f=new PdoFederatedAccounts($accounts);$gate=new PdoFederatedAccounts($proof);
    $now=(int)$db->query('SELECT UNIX_TIMESTAMP()')->fetchColumn();$suffix=bin2hex(random_bytes(6));
    $id=new OidcIdentity($provider->issuer,'restricted-'.$suffix,'restricted-'.$suffix.'@example.invalid',true,$now+300);
    expect($f->authenticate($id,'login',null,'es',null)===['result'=>'DENIED']);
    $signup=$f->authenticate($id,'signup','lab-'.$suffix,'pt',null);expect($signup['result']==='AUTHENTICATED');
    expect($f->authenticate($id,'login',null,'es',null)['result']==='AUTHENTICATED');
    $ms=new OidcProvider('microsoft','synthetic-ms',bin2hex(random_bytes(24)),OidcProvider::CONSUMER_TENANT);
    $nonAuth=new OidcIdentity($ms->issuer,'restricted-ms-'.$suffix,null,false,$now+300);
    expect($f->authenticate($nonAuth,'signup','ms-'.$suffix,'es',null)===['result'=>'EMAIL_PROOF_REQUIRED']);
    $u=random_bytes(16);$pass=bin2hex(random_bytes(24));$base=random_bytes(32);
    one($db,"INSERT INTO users(id,email_key,password_hash,email_verified_at,state,locale,created_at) VALUES(?,?,?,UTC_TIMESTAMP(6),'ACTIVE','es',UTC_TIMESTAMP(6))",[$u,'local-'.$suffix.'@example.invalid',Credentials::hashPassword($pass)]);
    one($db,'INSERT INTO sessions(token_digest,user_id,created_at,expires_at) VALUES(?,?,UTC_TIMESTAMP(6),UTC_TIMESTAMP(6)+INTERVAL 1 HOUR)',[$base,$u]);
    expect(!$gate->permitsLink($base,'incorrect')&&$gate->permitsLink($base,$pass));
    expect($f->authenticate($nonAuth,'link',null,'es',$base)===['result'=>'LINKED']);
    expect(!$gate->permitsLink($base,$pass)&&$f->authenticate($nonAuth,'login',null,'es',null)['result']==='AUTHENTICATED');
    $stage='repeated-link';
    $repeatA=$f->authenticate($nonAuth,'login',null,'es',null)['token'];
    $repeatB=$f->authenticate($nonAuth,'login',null,'es',null)['token'];
    $repeatDigest=Credentials::tokenDigest($repeatA);
    expect($gate->permitsLink($repeatDigest,$pass));
    expect($f->authenticate($nonAuth,'link',null,'es',$repeatDigest)===['result'=>'ALREADY_LINKED']);
    expect(!$gate->permitsLink($repeatDigest,$pass)&&!$gate->permitsLink(Credentials::tokenDigest($repeatB),$pass));
    $stage='unlink';
    $service=new \Celebritte\Identity\PdoOidcUnlink($unlink);
    $session=$f->authenticate($nonAuth,'login',null,'es',null)['token'];$digest=Credentials::tokenDigest($session);
    $other=$f->authenticate($nonAuth,'login',null,'es',null)['token'];
    $foreign=Credentials::tokenDigest($signup['token']);
    expect(!$service->unlink($provider,$foreign,$pass)&&!$service->unlink($ms,$digest,'wrong')&&!$service->unlink($provider,$digest,$pass));
    $another=new OidcIdentity($provider->issuer,'local-google-'.$suffix,null,false,$now+300);
    // Add a second issuer using the fixture; the unlink account cannot insert identities.
    one($db,'INSERT INTO identities(user_id,issuer,subject,created_at) VALUES(?,?,?,UTC_TIMESTAMP(6))',[$u,$another->issuer,$another->subject]);
    $transport=new \Celebritte\Security\SessionTransport(random_bytes(32));
    $quota=new \Celebritte\Identity\OidcQuota(new class implements \Celebritte\Security\RateLimitStore{public function consume(array $rules):bool{return true;}},random_bytes(32));
    $flow=new \Celebritte\Identity\OidcFlow($store,new \Celebritte\Identity\OidcClient(new \Celebritte\Identity\OidcCurl()),$f);
    $router=new \Celebritte\Http\OidcLabRouter([$provider,$ms],$flow,$transport,$quota,$gate,$service);
    $clock=time();$send=function(string $method,string $uri,string $body='')use($router,$session,$clock){
        $server=['HTTPS'=>'on','HTTP_HOST'=>'celebritte.com','REQUEST_URI'=>$uri,'REQUEST_METHOD'=>$method,'REMOTE_ADDR'=>'192.0.2.1','HTTP_COOKIE'=>\Celebritte\Security\SessionTransport::SESSION.'='.$session,'CONTENT_LENGTH'=>(string)strlen($body)];
        if($method==='POST')$server+=['HTTP_ORIGIN'=>'https://celebritte.com','HTTP_SEC_FETCH_SITE'=>'same-origin','CONTENT_TYPE'=>'application/x-www-form-urlencoded'];
        $input=fopen('php://temp','w+b');fwrite($input,$body);rewind($input);
        try{return \Celebritte\Http\OidcLabEntry::dispatch(true,$server,$input,'es',$clock,fn()=>$router);}finally{fclose($input);}
    };
    $path='/oidc-lab/microsoft/unlink';$page=$send('GET','/oidc-lab');
    expect($page->status===200&&str_contains($page->body(),$path));
    expect($send('GET',$path)->status===405);
    $bad=http_build_query(['csrf'=>$transport->csrf(\Celebritte\Security\SessionTransport::SESSION,$session,'oidc_link',$clock),'password'=>$pass]);
    expect($send('POST',$path,$bad)->status===403);
    $body=http_build_query(['csrf'=>$transport->csrf(\Celebritte\Security\SessionTransport::SESSION,$session,'oidc_unlink',$clock),'password'=>$pass]);
    $result=$send('POST',$path,$body);expect($result->status===303&&in_array(['Location','/oidc-lab/result/unlinked'],$result->headers(),true));
    expect(count(array_filter($result->headers(),fn($h)=>$h[0]==='Set-Cookie'))===4);
    expect(!$service->unlink($ms,$digest,$pass)&&!$gate->permitsLink(Credentials::tokenDigest($other),$pass));
    expect($f->authenticate($nonAuth,'login',null,'es',null)===['result'=>'DENIED']);
    expect($f->authenticate($another,'login',null,'es',null)['result']==='AUTHENTICATED');
    expect($f->authenticate($id,'login',null,'es',null)['result']==='AUTHENTICATED');
    $local=new \Celebritte\Identity\PasswordSession(new \Celebritte\Identity\PdoPasswordSessionStore($db),Credentials::hashPassword(bin2hex(random_bytes(24))));
    expect(is_string($local->login('local-'.$suffix.'@example.invalid',$pass)));
    foreach(['UPDATE users SET password_hash=password_hash WHERE 0','INSERT INTO identities(user_id,issuer,subject,created_at) VALUES(NULL,NULL,NULL,NULL)','SELECT subject FROM identities LIMIT 0','SELECT secret_envelope FROM oidc_attempts LIMIT 0'] as $sql)denied($unlink,$sql);
    $stage='denials';
    foreach(['SELECT password_hash FROM users LIMIT 0','SELECT token_digest FROM sessions LIMIT 0','UPDATE oidc_attempts SET expires_at=expires_at WHERE 1=0'] as $sql)denied($attempts,$sql);
    foreach(['SELECT password_hash FROM users LIMIT 0','SELECT seed_envelope FROM admin_principals LIMIT 0','SELECT secret_envelope FROM oidc_attempts LIMIT 0','UPDATE users SET state=state WHERE 1=0','DELETE FROM sessions WHERE 1=0'] as $sql)denied($accounts,$sql);
    foreach(['UPDATE sessions SET revoked_at=revoked_at WHERE 1=0','INSERT INTO identities(user_id,issuer,subject,created_at) SELECT user_id,issuer,subject,created_at FROM identities WHERE 1=0','SELECT seed_envelope FROM admin_principals LIMIT 0','SELECT secret_envelope FROM oidc_attempts LIMIT 0'] as $sql)denied($proof,$sql);
    foreach($connections as $pdo)expect(!$pdo->inTransaction());
    $ok=true;
}catch(Throwable){fwrite(STDERR,"OIDC restricted lab not confirmed at ".$stage."; assertion ".($n+1)."; discard isolated schema\n");}
finally{if($held&&$db instanceof PDO){try{$q=$db->prepare('SELECT RELEASE_LOCK(?)');if(!$q->execute([$lock])||(int)$q->fetchColumn()!==1)$ok=false;}catch(Throwable){$ok=false;}}}
if(!$ok)exit(1);
echo "OIDC_RESTRICTED_DB_LAB_OK; $n assertions; no provider or production approval\n";
