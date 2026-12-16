<?php
declare(strict_types=1);

// Disposable follow-up to lifecycle; all messages delivered only to an in-memory test transport.
if(PHP_SAPI!=='cli'){http_response_code(404);exit(1);}
ini_set('display_errors','0');ini_set('log_errors','0');ini_set('zend.exception_ignore_args','1');
$mode=$argv[1]??'';
if(($argv[2]??null)!=='--disposable'||!(($mode==='prepare'&&$argc===5)||($mode==='exercise'&&$argc===6))){fwrite(STDERR,"Usage: identity-mail-db-lab.php prepare|exercise --disposable FIXTURE WEB_ROOT [CONFIG_DIR]\n");exit(2);}
use Celebritte\Infrastructure\{DatabaseConfig,MariaDbLab,PdoSchemaSecurity,IdentityMailLabBootstrap};
use Celebritte\Identity\{IdentityMailVault,Credentials,PdoPasswordSessionStore,PasswordSession};
use Celebritte\Http\IdentityMailLabEntry;
use Celebritte\Security\{AuthThrottle,RateLimitStore,SessionTransport};
use Celebritte\Event\OrganizerMailTransport;
$n=0;$db=null;$held=false;$lock=null;$ok=false;$stage='load';
function expect(bool $ok):void{global $n;if(!$ok)throw new RuntimeException('Identity mail assertion failed');++$n;}
function denied(PDO $pdo,string $sql):void{try{$pdo->exec($sql);}catch(PDOException $e){expect(in_array((int)($e->errorInfo[1]??0),[1044,1142,1143],true));return;}throw new RuntimeException('Unexpected grant');}
function query(PDO $pdo,string $sql,array $args=[]):PDOStatement{$q=$pdo->prepare($sql);if(!$q->execute($args))throw new RuntimeException('Fixture query failed');return $q;}
try{
    $root=dirname(__DIR__);require_once $root.'/src/identity-mail-runtime.php';
    foreach(['MariaDbLab','SchemaSecurity','PdoSchemaSecurity'] as $class)require_once $root.'/src/Infrastructure/'.$class.'.php';
    $cfg=DatabaseConfig::load($argv[3],$argv[4],$root);MariaDbLab::target($cfg->database);$db=$cfg->connect();
    expect($db->query('SELECT DATABASE()')->fetchColumn()===$cfg->database&&str_contains((string)$db->query('SELECT VERSION()')->fetchColumn(),'MariaDB'));
    PdoSchemaSecurity::objects($db);
    $lock='cele:'.substr(hash('sha256',$cfg->database),0,58);$q=$db->prepare('SELECT GET_LOCK(?,0)');expect($q->execute([$lock])&&(int)$q->fetchColumn()===1);$held=true;
    if($mode==='prepare'){
        $stage='draft';$source=file_get_contents($root.'/database/drafts/029_identity_mail_outbox.sql');
        expect(is_string($source)&&hash('sha1','blob '.strlen($source)."\0".$source)==='856d05a3dac0a18806085e81708bb784366139ff');
        $ddl=trim(preg_replace('/^--[^\r\n]*(?:\r?\n|\z)/m','',$source));
        expect(str_starts_with($ddl,'CREATE TABLE identity_mail_outbox (')&&substr_count($ddl,';')===1&&str_ends_with($ddl,';'));
        expect($db->exec($ddl)!==false);
        $ok=true;
    }else{
        $stage='grants';$roles=['identity_mail_signup','identity_mail_request','identity_mail_worker','identity_mail_activate','reset','identity_login'];$p=[];
        foreach($roles as $role){
            $file=match($role){'identity_login'=>'identity-login',default=>$role};
            $config=DatabaseConfig::load($argv[5].'/'.$file.'.json',$argv[4],$root);expect($config->host===$cfg->host&&$config->port===$cfg->port&&$config->database===$cfg->database);$p[$role]=$config->connect();
        }
        PdoSchemaSecurity::columnRoles($p,$cfg->database,true);expect(true);
        [$signup,$requests,$workerPdo,$verify,$reset,$login]=array_values($p);
        $vault=new IdentityMailVault(random_bytes(32));$transport=new SessionTransport(random_bytes(32));
        $rate=new class implements RateLimitStore{public bool $allow=true;public int $calls=0;public function consume(array $rules):bool{++$this->calls;return $this->allow;}};
        $quota=new AuthThrottle($rate,random_bytes(32));
        $router=IdentityMailLabBootstrap::assembleRestricted($signup,$requests,$verify,$reset,$vault,$transport,$quota);
        $mail=new class implements OrganizerMailTransport{
            public array $messages=[];public string $result='accepted';
            public function send(string $address,string $subject,string $body):string{
                if(!str_ends_with($address,'@example.invalid')||!preg_match('/\n\n([0-9a-f]{64})\n\nhttps:\/\/celebritte\.com\/identity-mail-lab\/(verify|reset)\n\z/D',$body,$m))throw new RuntimeException('Synthetic mail body differs');
                $this->messages[]=[$address,$subject,$m[1],$m[2]];return $this->result;
            }
        };
        $worker=IdentityMailLabBootstrap::worker($workerPdo,$vault,$mail);
        $binding=SessionTransport::newPreauth();$now=time();$calls=0;
        $send=function(string $method,string $route,string $body='',array $override=[],bool $enabled=true,string $locale='es')use($router,$binding,$now,&$calls){
            $server=['HTTPS'=>'on','HTTP_HOST'=>'celebritte.com','REQUEST_URI'=>'/identity-mail-lab/'.$route,'REQUEST_METHOD'=>$method,'REMOTE_ADDR'=>'192.0.2.1','HTTP_COOKIE'=>SessionTransport::PREAUTH.'='.$binding,'CONTENT_LENGTH'=>(string)strlen($body)];
            if($method==='POST')$server+=['HTTP_ORIGIN'=>'https://celebritte.com','HTTP_SEC_FETCH_SITE'=>'same-origin','CONTENT_TYPE'=>'application/x-www-form-urlencoded'];
            $server=array_replace($server,$override);
            $stream=fopen('php://temp','w+b');fwrite($stream,$body);rewind($stream);
            try{return IdentityMailLabEntry::dispatch($enabled,$server,$stream,$locale,$now,function()use($router,&$calls){++$calls;return $router;});}finally{fclose($stream);}
        };
        $post=function(string $route,array $values,array $override=[],string $locale='es')use($send,$transport,$binding,$now){
            $action=match($route){'register'=>'register','verify-request'=>'verify_issue','verify'=>'verify_consume','reset-request'=>'reset_request','reset'=>'reset_consume'};
            return $send('POST',$route,http_build_query($values+['csrf'=>$transport->csrf(SessionTransport::PREAUTH,$binding,$action,$now)]),$override,true,$locale);
        };
        $stage='http';$suffix=bin2hex(random_bytes(6));$email='mail-'.$suffix.'@example.invalid';$password=bin2hex(random_bytes(24));$new=bin2hex(random_bytes(24));
        $fields=['email'=>$email,'slug'=>'mail-'.$suffix];
        expect($send('GET','register','',[],false)->status===503&&$calls===0);
        expect($send('GET','verify?token=secret')->status===404&&$calls===0);
        expect($send('POST','register','x',['HTTP_ORIGIN'=>'https://evil.invalid'])->status===403&&$calls===0);
        $page=$send('GET','register');expect($page->status===200&&str_contains($page->body(),'name="csrf"')&&$rate->calls===0);
        expect($send('GET','verify','x')->status===400&&$rate->calls===0);
        expect($send('POST','register',http_build_query($fields+['csrf'=>'bad']))->status===403&&$rate->calls===0);
        $rate->allow=false;expect($post('register',$fields)->status===429);$rate->allow=true;
        $stage='atomic-signup';$before=(int)$db->query('SELECT COUNT(*) FROM users')->fetchColumn();
        expect($db->exec("ALTER TABLE identity_mail_outbox ADD CONSTRAINT lab_mail_signup_rollback CHECK (locale<>'pt')")!==false);
        expect($post('register',$fields,[],'pt')->status===503&&(int)$db->query('SELECT COUNT(*) FROM users')->fetchColumn()===$before&&(int)$db->query('SELECT COUNT(*) FROM identity_mail_outbox')->fetchColumn()===0);
        expect($db->exec('ALTER TABLE identity_mail_outbox DROP CONSTRAINT lab_mail_signup_rollback')!==false);
        expect($post('register',$fields+['password'=>$password])->status===400);
        $response=$post('register',$fields);expect($response->status===200&&!str_contains($response->body(),$email)&&!str_contains($response->body(),$password));
        $duplicate=$post('register',$fields);expect($duplicate->status===200&&$duplicate->body()===$response->body());
        $u=query($db,'SELECT id FROM users WHERE email_key=?',[$email])->fetchColumn();expect(is_string($u)&&strlen($u)===16);
        expect(query($db,'SELECT password_hash FROM users WHERE id=?',[$u])->fetchColumn()===null);
        $first=$db->query('SELECT token_digest,envelope,state FROM identity_mail_outbox')->fetch(PDO::FETCH_ASSOC);
        expect(is_array($first)&&strlen($first['envelope'])===72&&$first['state']==='PENDING');
        $stage='verification';
        $cool=function(string $purpose)use($db,$u):void{query($db,'UPDATE identity_tokens SET created_at=LEAST(created_at,UTC_TIMESTAMP(6)-INTERVAL 61 SECOND) WHERE user_id=? AND purpose=?',[$u,$purpose]);};
        $unchanged=$post('verify-request',['email'=>$email]);expect($unchanged->status===200&&(int)$db->query('SELECT COUNT(*) FROM identity_mail_outbox')->fetchColumn()===1);
        expect(query($db,'SELECT revoked_at FROM identity_tokens WHERE token_digest=?',[$first['token_digest']])->fetchColumn()===null);
        $cool('VERIFY_EMAIL');
        $request=$post('verify-request',['email'=>$email]);$absent=$post('verify-request',['email'=>'absent-'.$suffix.'@example.invalid']);
        expect($request->status===200&&$request->body()===$absent->body());
        expect(is_string(query($db,'SELECT revoked_at FROM identity_tokens WHERE token_digest=?',[$first['token_digest']])->fetchColumn()));
        $deliveryQuota=new class implements RateLimitStore{public function consume(array $rules):bool{return false;}};
        $limited=IdentityMailLabBootstrap::worker($workerPdo,$vault,$mail,$deliveryQuota);
        $out=$limited->run();expect($out['quotaLimited']&&$out['claimed']===0&&(int)$db->query("SELECT COUNT(*) FROM identity_mail_outbox WHERE attempts<>0")->fetchColumn()===0);
        $out=$worker->run();expect($out['claimed']===2&&$out['suppressed']===1&&$out['accepted']===1&&count($mail->messages)===1);
        [$address,$subject,$token,$kind]=$mail->messages[0];expect($address===$email&&$kind==='verify'&&strlen($token)===64);
        expect((int)$db->query('SELECT COUNT(*) FROM identity_mail_outbox WHERE envelope IS NOT NULL')->fetchColumn()===0);
        expect($worker->run()['claimed']===0);
        expect($send('GET','verify','',[],true,'pt')->status===200&&query($db,'SELECT email_verified_at FROM users WHERE id=?',[$u])->fetchColumn()===null);
        expect($post('verify',['token'=>$token])->status===400);
        expect($post('verify',['token'=>str_repeat('0',64),'password'=>$password])->status===200&&query($db,'SELECT password_hash FROM users WHERE id=?',[$u])->fetchColumn()===null);
        $verified=$post('verify',['token'=>$token,'password'=>$password]);expect($verified->status===200&&is_string(query($db,'SELECT email_verified_at FROM users WHERE id=?',[$u])->fetchColumn()));
        expect($post('verify',['token'=>$token,'password'=>$new])->body()===$verified->body());
        $stage='reset';$sessions=new PasswordSession(new PdoPasswordSessionStore($login),Credentials::hashPassword(bin2hex(random_bytes(24))));
        $session=$sessions->login($email,$password);expect(is_string($session)&&$sessions->login($email,$new)===null);
        $r=$post('reset-request',['email'=>$email]);expect($r->body()===$post('reset-request',['email'=>'absent-'.$suffix.'@example.invalid'])->body());
        $mail->result='transient_failure';$out=$worker->run();expect($out['transient_failure']===1&&$out['claimed']===1);
        expect($worker->run()['claimed']===0);
        expect($db->exec("UPDATE identity_mail_outbox SET available_at=UTC_TIMESTAMP(6) WHERE state='PENDING'")===1);
        $mail->result='accepted';$out=$worker->run();expect($out['accepted']===1&&$mail->messages[1][2]===$mail->messages[2][2]&&$mail->messages[2][3]==='reset');
        $resetToken=$mail->messages[2][2];$wrong=$post('reset',['token'=>$token,'password'=>$new]);expect($wrong->status===200&&$sessions->resolve($session)!==null);
        $success=$post('reset',['token'=>$resetToken,'password'=>$new]);expect($success->body()===$wrong->body()&&$sessions->resolve($session)===null&&$sessions->login($email,$password)===null&&is_string($sessions->login($email,$new)));
        expect($post('reset',['token'=>$resetToken,'password'=>$password])->body()===$success->body()&&$sessions->login($email,$password)===null);
        $stage='quarantine';
        $cool('RESET_PASSWORD');expect($post('reset-request',['email'=>$email])->status===200);$mail->result='uncertain';$out=$worker->run();expect($out['uncertain']===1&&$worker->run()['claimed']===0);
        expect((int)$db->query("SELECT COUNT(*) FROM identity_mail_outbox WHERE state='AMBIGUOUS' AND envelope IS NULL")->fetchColumn()===1);
        $cool('RESET_PASSWORD');expect($post('reset-request',['email'=>$email])->status===200);
        expect($db->exec("UPDATE identity_mail_outbox SET state='LEASED',attempts=1,available_at=NULL,lease_until=UTC_TIMESTAMP(6)-INTERVAL 1 SECOND WHERE state='PENDING'")===1);
        expect($worker->run()['quarantined']===1&&(int)$db->query("SELECT COUNT(*) FROM identity_mail_outbox WHERE state='AMBIGUOUS' AND envelope IS NULL")->fetchColumn()===2);
        $cool('RESET_PASSWORD');expect($post('reset-request',['email'=>$email])->status===200);
        expect($db->exec("UPDATE identity_mail_outbox SET envelope=REPEAT('x',72) WHERE state='PENDING'")===1);
        $before=count($mail->messages);expect($worker->run()['permanent_failure']===1&&count($mail->messages)===$before);
        $cool('RESET_PASSWORD');expect($post('reset-request',['email'=>$email])->status===200);
        expect($db->exec("UPDATE identity_tokens t JOIN identity_mail_outbox o ON o.token_digest=t.token_digest SET t.created_at=UTC_TIMESTAMP(6)-INTERVAL 31 MINUTE,t.expires_at=UTC_TIMESTAMP(6)-INTERVAL 1 SECOND WHERE o.state='PENDING'")===1);
        expect($worker->run()['suppressed']===1&&count($mail->messages)===$before);
        // Leave exactly one pending ciphertext for restore quarantine; no mail is sent afterward.
        $cool('RESET_PASSWORD');expect($post('reset-request',['email'=>$email])->status===200);
        expect((int)$db->query("SELECT COUNT(*) FROM identity_mail_outbox WHERE state='PENDING' AND envelope IS NOT NULL")->fetchColumn()===1);
        $stage='denials';
        denied($signup,'SELECT email_key FROM users LIMIT 0');denied($signup,"INSERT INTO users(id,email_key,password_hash,locale,created_at) VALUES(UNHEX(REPEAT('01',16)),'denied@example.invalid','x','es',UTC_TIMESTAMP(6))");denied($signup,'UPDATE users SET email_verified_at=UTC_TIMESTAMP(6) WHERE 0');
        denied($requests,'SELECT envelope FROM identity_mail_outbox LIMIT 0');denied($requests,'UPDATE users SET password_hash=password_hash WHERE 0');
        denied($workerPdo,'UPDATE identity_tokens SET revoked_at=UTC_TIMESTAMP(6) WHERE 0');denied($workerPdo,'INSERT INTO identity_mail_outbox(token_digest) VALUES(NULL)');denied($workerPdo,'UPDATE users SET state=state WHERE 0');
        denied($verify,'SELECT envelope FROM identity_mail_outbox LIMIT 0');denied($reset,'SELECT envelope FROM identity_mail_outbox LIMIT 0');
        foreach($p as $pdo)expect(!$pdo->inTransaction());
        $ok=true;
    }
}catch(Throwable){fwrite(STDERR,"Identity mail lab not confirmed at ".$stage."; assertion ".($n+1)."; discard isolated schema\n");}
finally{if($held&&$db instanceof PDO){try{$q=$db->prepare('SELECT RELEASE_LOCK(?)');if(!$q->execute([$lock])||(int)$q->fetchColumn()!==1)$ok=false;}catch(Throwable){$ok=false;}}}
if(!$ok)exit(1);
echo $mode==='prepare'?"IDENTITY_MAIL_DRAFT_OK; $n assertions\n":"IDENTITY_MAIL_DB_LAB_OK; $n assertions; synthetic transport, no production approval\n";
