<?php
declare(strict_types=1);

// Disposable acceptance only, with separate INSERT-only signup and restricted verification accounts.
if(PHP_SAPI!=='cli'){http_response_code(404);exit(1);}
ini_set('display_errors','0');ini_set('log_errors','0');ini_set('zend.exception_ignore_args','1');
if($argc!==8||$argv[1]!=='--disposable'){fwrite(STDERR,"Usage: identity-restricted-db-lab.php --disposable FIXTURE SIGNUP VERIFY RESET LOGIN WEB_ROOT\n");exit(2);}
use Celebritte\Infrastructure\{DatabaseConfig,MariaDbLab,PdoSchemaSecurity};
use Celebritte\Identity\{Registration,PdoRegistrationStore,EmailVerification,PdoEmailVerificationStore,PasswordReset,PdoPasswordResetStore,Credentials,PasswordSession,PdoPasswordSessionStore};
$n=0;$stage='load';$db=null;$lock=null;$held=false;$ok=false;
function expect(bool $ok):void{global $n;if(!$ok)throw new RuntimeException('Identity role assertion failed');++$n;}
function denied(PDO $pdo,string $sql):void{
    try{$pdo->exec($sql);}catch(PDOException $e){expect(in_array((int)($e->errorInfo[1]??0),[1044,1142,1143],true));return;}
    throw new RuntimeException('Unexpected SQL grant');
}
try{
    $root=dirname(__DIR__);require_once $root.'/src/identity-runtime.php';foreach(['MariaDbLab','SchemaSecurity','PdoSchemaSecurity'] as $class)require_once $root.'/src/Infrastructure/'.$class.'.php';
    foreach(['ProfileSlug','PdoRegistrationStore','EmailVerification','PdoEmailVerificationStore','PasswordReset','PdoPasswordResetStore'] as $class)require_once $root.'/src/Identity/'.$class.'.php';
    $cfg=DatabaseConfig::load($argv[2],$argv[7],$root);$signup=DatabaseConfig::load($argv[3],$argv[7],$root);$verify=DatabaseConfig::load($argv[4],$argv[7],$root);
    $resetCfg=DatabaseConfig::load($argv[5],$argv[7],$root);
    $loginCfg=DatabaseConfig::load($argv[6],$argv[7],$root);
    MariaDbLab::target($cfg->database);
    foreach([$signup,$verify,$resetCfg,$loginCfg] as $c)expect($c->database===$cfg->database&&$c->host===$cfg->host&&$c->port===$cfg->port);
    $db=$cfg->connect();$insert=$signup->connect();$check=$verify->connect();$resetDb=$resetCfg->connect();$loginDb=$loginCfg->connect();
    $principals=[];
    foreach([$db,$insert,$check,$resetDb,$loginDb] as $conn){
        expect($conn->query('SELECT DATABASE()')->fetchColumn()===$cfg->database);
        $principals[]=$conn->query('SELECT CURRENT_USER()')->fetchColumn();
    }
    expect(count(array_unique($principals))===5&&str_contains((string)$db->query('SELECT VERSION()')->fetchColumn(),'MariaDB'));
    $lock='cele:'.substr(hash('sha256',$cfg->database),0,58);$stmt=$db->prepare('SELECT GET_LOCK(?,0)');expect($stmt->execute([$lock])&&(int)$stmt->fetchColumn()===1);$held=true;
    expect((int)$db->query('SELECT COUNT(*) FROM users')->fetchColumn()===2);
    $stage='exact-grants';
    foreach(['signup'=>$insert,'verify'=>$check,'reset'=>$resetDb,'identity_login'=>$loginDb] as $role=>$connection){
        PdoSchemaSecurity::columnRole($connection,$role);expect(true);
        $rejected=false;try{PdoSchemaSecurity::columnRole($db,$role);}catch(RuntimeException){$rejected=true;}expect($rejected);
    }
    PdoSchemaSecurity::columnRoles(['signup'=>$insert,'verify'=>$check,'reset'=>$resetDb,'identity_login'=>$loginDb],$cfg->database,true);expect(true);
    $stage='signup';
    $reg=new Registration(new PdoRegistrationStore($insert));$email='restricted-'.bin2hex(random_bytes(8)).'@example.invalid';
    $password=bin2hex(random_bytes(24));$new=bin2hex(random_bytes(24));
    $account=$reg->register($email,$password,'lab-restricted','es');
    $stmt=$db->prepare("SELECT u.email_verified_at,u.state,p.public_opt_in,m.role,m.state AS membership_state FROM users u JOIN profiles p ON p.user_id=u.id JOIN memberships m ON m.workspace_id=p.workspace_id AND m.user_id=u.id WHERE u.id=? AND p.workspace_id=?");
    expect($stmt->execute([hex2bin($account['userId']),hex2bin($account['workspaceId'])]));
    $row=$stmt->fetch(PDO::FETCH_ASSOC);
    expect(is_array($row)&&$row['email_verified_at']===null&&$row['state']==='ACTIVE'&&(int)$row['public_opt_in']===0&&$row['role']==='OWNER'&&$row['membership_state']==='ACTIVE');
    $stage='verification';
    $service=new EmailVerification(new PdoEmailVerificationStore($check));
    $a=$service->issue($account['userId']);$b=$service->issue($account['userId']);
    expect(is_string($a)&&is_string($b)&&$a!==$b);
    expect(!$service->consume($a)&&$service->consume($b)&&!$service->consume($b)&&$service->issue($account['userId'])===null);
    expect($stmt->execute([hex2bin($account['userId']),hex2bin($account['workspaceId'])])&&is_string($stmt->fetch(PDO::FETCH_ASSOC)['email_verified_at']));
    $stage='restricted-reset';
    $sessions=new PasswordSession(new PdoPasswordSessionStore($loginDb),Credentials::hashPassword(bin2hex(random_bytes(24))));
    $token=$sessions->login($email,$password);expect(is_string($token)&&$sessions->resolve($token)===$account['userId']);
    $other=$db->query("SELECT LOWER(HEX(token_digest)) FROM sessions WHERE revoked_at IS NULL AND user_id<>UNHEX('".$account['userId']."') LIMIT 1")->fetchColumn();
    expect(is_string($other));
    $reset=new PasswordReset(new PdoPasswordResetStore($resetDb));
    $first=$reset->issue($account['userId']);$current=$reset->issue($account['userId']);
    expect(is_string($first)&&is_string($current)&&$first!==$current);
    expect(!$reset->consume($first,$new)&&$sessions->resolve($token)===$account['userId']);
    expect($reset->consume($current,$new)&&!$reset->consume($current,$password));
    expect($sessions->resolve($token)===null&&$sessions->login($email,$password)===null);
    $fresh=$sessions->login($email,$new);expect(is_string($fresh)&&$sessions->resolve($fresh)===$account['userId']);
    $s=$db->prepare('SELECT revoked_at FROM sessions WHERE token_digest=UNHEX(?)');expect($s->execute([$other])&&$s->fetchColumn()===null);
    $stage='denials';
    // VALUES tests isolate INSERT privilege without requiring SELECT on a protected column.
    foreach(["INSERT INTO users(id,email_key,password_hash,locale,created_at,email_verified_at) VALUES(UNHEX(REPEAT('01',16)),'denied@example.invalid',NULL,'es',UTC_TIMESTAMP(6),UTC_TIMESTAMP(6))","INSERT INTO profiles(user_id,workspace_id,slug,created_at,public_opt_in) VALUES(UNHEX(REPEAT('01',16)),UNHEX(REPEAT('02',16)),'denied',UTC_TIMESTAMP(6),1)"] as $sql)denied($insert,$sql);
    foreach(['SELECT email_key FROM users LIMIT 0','UPDATE users SET state=state WHERE 1=0','UPDATE users SET email_verified_at=UTC_TIMESTAMP(6) WHERE 1=0','DELETE FROM sessions WHERE 1=0','INSERT INTO sessions(token_digest,user_id,created_at,expires_at) VALUES(UNHEX(REPEAT("01",32)),UNHEX(REPEAT("02",16)),UTC_TIMESTAMP(6),UTC_TIMESTAMP(6)+INTERVAL 1 HOUR)','UPDATE identity_tokens SET purpose=purpose WHERE 1=0','SELECT * FROM profiles LIMIT 0','SELECT * FROM identities LIMIT 0'] as $sql)denied($resetDb,$sql);
    // Zero-row writes still require SQL grants. No destructive operation on successful fixture rows.
    foreach(['SELECT password_hash FROM users LIMIT 0','SELECT * FROM identity_tokens LIMIT 0','UPDATE users SET email_verified_at=UTC_TIMESTAMP(6) WHERE 1=0','DELETE FROM users WHERE 1=0','INSERT INTO users(id,email_verified_at) SELECT id,email_verified_at FROM users WHERE 1=0','INSERT INTO profiles(user_id,public_opt_in) SELECT user_id,public_opt_in FROM profiles WHERE 1=0','SELECT * FROM sessions LIMIT 0'] as $sql)denied($insert,$sql);
    foreach(['SELECT password_hash FROM users LIMIT 0','SELECT email_key FROM users LIMIT 0','SELECT * FROM sessions LIMIT 0','UPDATE users SET password_hash=password_hash WHERE 1=0','UPDATE users SET state=state WHERE 1=0','DELETE FROM identity_tokens WHERE 1=0','UPDATE profiles SET public_opt_in=1 WHERE 1=0','UPDATE identity_tokens SET purpose=purpose WHERE 1=0'] as $sql)denied($check,$sql);
    foreach(['SELECT locale FROM users LIMIT 0','UPDATE users SET password_hash=password_hash WHERE 1=0','UPDATE sessions SET expires_at=expires_at WHERE 1=0','UPDATE sessions SET user_id=user_id WHERE 1=0','DELETE FROM sessions WHERE 1=0','SELECT * FROM identity_tokens LIMIT 0','SELECT * FROM profiles LIMIT 0'] as $sql)denied($loginDb,$sql);
    $sessions->logout($fresh);expect($sessions->resolve($fresh)===null);
    expect(!$insert->inTransaction()&&!$check->inTransaction()&&!$resetDb->inTransaction()&&!$loginDb->inTransaction());
    $ok=true;
}catch(Throwable){fwrite(STDERR,"Restricted identity lab not confirmed at ".$stage."; assertion ".($n+1)."; discard isolated schema\n");}
finally{if($held&&$db instanceof PDO){try{$s=$db->prepare('SELECT RELEASE_LOCK(?)');if(!$s->execute([$lock])||(int)$s->fetchColumn()!==1)$ok=false;}catch(Throwable){$ok=false;}}}
if(!$ok)exit(1);
echo "IDENTITY_RESTRICTED_DB_LAB_OK; $n assertions; separate SQL accounts; no row-level security or production approval\n";
