<?php
declare(strict_types=1);
// Real disposable SQL acceptance. No HTTP, mail delivery, provider, or production connection.
if(PHP_SAPI!=='cli'){http_response_code(404);exit(1);}
ini_set('display_errors','0');ini_set('log_errors','0');ini_set('zend.exception_ignore_args','1');
if($argc!==4||($argv[1]??'')!=='--disposable'){fwrite(STDERR,"Usage: identity-lifecycle-db-lab.php --disposable DB_CONFIG WEB_ROOT\n");exit(2);}
use Celebritte\Infrastructure\{DatabaseConfig,MariaDbLab,MigrationPlan,PdoSchemaTopology,PdoSchemaColumns,PdoSchemaIntegrity,PdoSchemaSecurity};
use Celebritte\Identity\{Registration,PdoRegistrationStore,EmailVerification,PdoEmailVerificationStore,PasswordReset,PdoPasswordResetStore,Credentials,PasswordSession,PdoPasswordSessionStore};
$n=0;$stage='load';$lockDb=null;$lock=null;$held=false;$ok=false;
function expect(bool $ok):void{global $n;if(!$ok)throw new RuntimeException('Lab assertion failed');++$n;}
function rejected(callable $f):void{try{$f();}catch(RuntimeException $e){expect($e->getMessage()==='Account provisioning not confirmed');return;}throw new RuntimeException('Expected duplicate rejection');}
function counts(PDO $db):array{$rows=[];foreach(MariaDbLab::TABLES as $table)$rows[$table]=(int)$db->query('SELECT COUNT(*) FROM '.$table)->fetchColumn();return $rows;}
function expire(PDO $db,#[SensitiveParameter] string $token):void{
    $s=$db->prepare('UPDATE identity_tokens SET created_at=UTC_TIMESTAMP(6)-INTERVAL 2 DAY,expires_at=UTC_TIMESTAMP(6)-INTERVAL 1 DAY WHERE token_digest=?');
    expect($s->execute([Credentials::tokenDigest($token)])&&$s->rowCount()===1);
}
try{
    $root=dirname(__DIR__);require_once $root.'/src/identity-runtime.php';
    foreach(['ProfileSlug','PdoRegistrationStore','EmailVerification','PdoEmailVerificationStore','PasswordReset','PdoPasswordResetStore'] as $class)require_once $root.'/src/Identity/'.$class.'.php';
    foreach(['MariaDbLab','MigrationPlan','SchemaTopology','PdoSchemaTopology','SchemaColumns','PdoSchemaColumns','SchemaIntegrity','PdoSchemaIntegrity','SchemaSecurity','PdoSchemaSecurity'] as $class)require_once $root.'/src/Infrastructure/'.$class.'.php';
    $config=DatabaseConfig::load($argv[2],$argv[3],$root);MariaDbLab::target($config->database);
    $stage='connect';$db=$config->connect();$other=$config->connect();
    expect($db->query('SELECT DATABASE()')->fetchColumn()===$config->database&&str_contains((string)$db->query('SELECT VERSION()')->fetchColumn(),'MariaDB'));
    expect($db->query('SELECT CONNECTION_ID()')->fetchColumn()!==$other->query('SELECT CONNECTION_ID()')->fetchColumn());
    $stage='lock';$lockDb=$config->connect();$lock='cele:'.substr(hash('sha256',$config->database),0,58);
    $s=$lockDb->prepare('SELECT GET_LOCK(?,0)');expect($s->execute([$lock])&&(int)$s->fetchColumn()===1);$held=true;
    $stage='audit';PdoSchemaSecurity::objects($db);PdoSchemaTopology::verify($db);PdoSchemaColumns::verify($db);PdoSchemaIntegrity::verify($db,MigrationPlan::inventory($root.'/database/migrations'));
    MariaDbLab::emptyApplication(counts($db));
    $stage='registration';$register=new Registration(new PdoRegistrationStore($db));
    $emailA='a-'.bin2hex(random_bytes(8)).'@example.invalid';$emailB='b-'.bin2hex(random_bytes(8)).'@example.invalid';
    $old=bin2hex(random_bytes(24));$new=bin2hex(random_bytes(24));$passB=bin2hex(random_bytes(24));
    $stage='registration-autocommit';
    $unsafe=$config->connect();expect($unsafe->exec('SET autocommit=0')!==false);
    rejected(fn()=>(new Registration(new PdoRegistrationStore($unsafe)))->register($emailA,$old,'lab-account-a','es'));
    expect(counts($other)===array_fill_keys(MariaDbLab::TABLES,0));$unsafe=null;
    $stage='registration';
    $a=$register->register(strtoupper($emailA),$old,'lab-account-a','es');
    $b=$register->register($emailB,$passB,'lab-account-b','pt');
    $before=counts($other);
    expect($before===array_replace(array_fill_keys(MariaDbLab::TABLES,0),['users'=>2,'workspaces'=>2,'memberships'=>2,'profiles'=>2]));
    $s=$other->prepare("SELECT u.email_key,u.locale,u.email_verified_at,p.slug,p.public_opt_in,m.role,m.state FROM users u JOIN profiles p ON p.user_id=u.id JOIN memberships m ON m.workspace_id=p.workspace_id AND m.user_id=u.id WHERE u.id=? AND p.workspace_id=?");
    expect($s->execute([hex2bin($a['userId']),hex2bin($a['workspaceId'])]));
    $row=$s->fetch(PDO::FETCH_ASSOC);
    expect($row['email_key']===$emailA&&$row['locale']==='es'&&$row['email_verified_at']===null&&$row['slug']==='lab-account-a'&&(int)$row['public_opt_in']===0&&$row['role']==='OWNER'&&$row['state']==='ACTIVE');
    // Duplicate slug fails on the fourth insert: verify rollback from another connection.
    rejected(fn()=>$register->register($emailA,$old,'lab-duplicate','en'));
    expect(counts($other)===$before&&!$db->inTransaction());
    // The adapter requires discarding a connection after error, even if rollback seems confirmed.
    $db=$config->connect();$register=new Registration(new PdoRegistrationStore($db));
    rejected(fn()=>$register->register('c-'.bin2hex(random_bytes(8)).'@example.invalid',$old,'lab-account-a','en'));
    expect(counts($other)===$before&&!$db->inTransaction());
    $db=$config->connect();
    $v=new EmailVerification(new PdoEmailVerificationStore($db));$v2=new EmailVerification(new PdoEmailVerificationStore($other));
    $reset=new PasswordReset(new PdoPasswordResetStore($db));$reset2=new PasswordReset(new PdoPasswordResetStore($other));
    $sessionStore=new PdoPasswordSessionStore($other);
    $sessions=new PasswordSession($sessionStore,Credentials::hashPassword(bin2hex(random_bytes(24))));
    $stage='verification-autocommit';
    $unsafe=$config->connect();expect($unsafe->exec('SET autocommit=0')!==false);
    $badStore=new PdoEmailVerificationStore($unsafe);
    foreach(['issue','consume'] as $op){
        $denied=false;try{$badStore->$op(...($op==='issue'?[$a['userId'],random_bytes(32)]:[random_bytes(32)]));}catch(RuntimeException $e){$denied=$e->getMessage()==='Verification operation not confirmed';}
        expect($denied);
    }
    expect(counts($other)===$before);$badStore=null;$unsafe=null;
    $stage='unverified';expect($sessions->login($emailA,$old)===null&&$reset->issue($a['userId'])===null);
    $stage='verify';$expired=$v->issue($a['userId']);expect(is_string($expired));expire($db,$expired);
    expect(!$v2->consume($expired));
    $first=$v->issue($a['userId']);$current=$v2->issue($a['userId']);$vb=$v->issue($b['userId']);
    expect(is_string($first)&&is_string($current)&&is_string($vb)&&$first!==$current);
    expect(!$v->consume($first)&&$v2->consume($current)&&!$v->consume($current)&&$v->issue($a['userId'])===null);
    expect($sessions->login($emailB,$passB)===null&&$v2->consume($vb));
    $stage='sessions';$sa=$sessions->login($emailA,$old);$sa2=$sessions->login($emailA,$old);$sb=$sessions->login($emailB,$passB);
    expect(is_string($sa)&&is_string($sa2)&&is_string($sb)&&$sa!==$sa2);
    expect($sessions->resolve($sa)===$a['userId']&&$sessions->resolve($sa2)===$a['userId']&&$sessions->resolve($sb)===$b['userId']);
    $snapshot=$sessionStore->candidate($emailA);expect(is_array($snapshot));
    $stage='reset';$expired=$reset->issue($a['userId']);expect(is_string($expired));expire($db,$expired);
    expect(!$reset2->consume($expired,$new)&&$sessions->resolve($sa)===$a['userId']);
    $first=$reset->issue($a['userId']);$current=$reset2->issue($a['userId']);expect(is_string($first)&&is_string($current)&&$first!==$current);
    expect(!$v->consume($current)&&!$reset->consume($first,$new));
    expect($reset2->consume($current,$new)&&!$reset->consume($current,$old));
    expect($sessions->resolve($sa)===null&&$sessions->resolve($sa2)===null&&$sessions->resolve($sb)===$b['userId']);
    // A stale password snapshot must not issue a session after reset committed.
    expect(!$sessionStore->issue($a['userId'],$snapshot['passwordHash'],random_bytes(32)));
    expect($sessions->login($emailA,$old)===null);
    $fresh=$sessions->login($emailA,$new);expect(is_string($fresh)&&$sessions->resolve($fresh)===$a['userId']);
    $stage='audit-state';$s=$db->prepare("SELECT COUNT(*) FROM identity_tokens WHERE user_id=? AND purpose='RESET_PASSWORD' AND consumed_at IS NULL AND revoked_at IS NULL");
    expect($s->execute([hex2bin($a['userId'])])&&(int)$s->fetchColumn()===0);
    expect(!$db->inTransaction()&&!$other->inTransaction());
    $ok=true;
}catch(Throwable){fwrite(STDERR,"Identity lifecycle lab not confirmed at ".$stage."; discard isolated schema; no retry or deploy\n");}
finally{
    if($held&&$lockDb instanceof PDO){try{$s=$lockDb->prepare('SELECT RELEASE_LOCK(?)');if(!$s->execute([$lock])||(int)$s->fetchColumn()!==1)$ok=false;}catch(Throwable){$ok=false;}}
}
if(!$ok)exit(1);
echo "IDENTITY_LIFECYCLE_LAB_OK; $n assertions; synthetic rows retained; no production approval\n";
