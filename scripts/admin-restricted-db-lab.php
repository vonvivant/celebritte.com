<?php
declare(strict_types=1);
// Disposable follow-up; no real admin, payment or public deployment.
if(PHP_SAPI!=='cli'){http_response_code(404);exit(1);}
ini_set('display_errors','0');ini_set('log_errors','0');ini_set('zend.exception_ignore_args','1');
if($argc!==8||$argv[1]!=='--disposable'){fwrite(STDERR,"Usage: admin-restricted-db-lab.php --disposable FIXTURE ELEVATION PRICES OFFERS MODERATION WEB_ROOT\n");exit(2);}
use Celebritte\Infrastructure\{DatabaseConfig,MariaDbLab,AdminLabConfig};
use Celebritte\Admin\{AdminSeedVault,AdminTotp,AdminThrottle,PdoAdminAccess,PdoAdminProvisioner,PdoAdminPrices,PdoAdminOffers,PdoAdminModeration,AdminCoupon,AdminFreeCampaign};
use Celebritte\Identity\Credentials;
use Celebritte\Security\{RateLimitStore,SessionTransport};
use Celebritte\Billing\PriceVersion;
$n=0;$db=null;$held=false;$lock=null;$ok=false;$stage='load';
function expect(bool $ok):void{global $n;if(!$ok)throw new RuntimeException('Admin restricted assertion failed');++$n;}
function denied(PDO $pdo,string $sql):void{try{$pdo->exec($sql);}catch(PDOException $e){expect(in_array((int)($e->errorInfo[1]??0),[1044,1142,1143],true));return;}throw new RuntimeException('Unexpected SQL grant');}
function one(PDO $pdo,string $sql,array $args):void{$s=$pdo->prepare($sql);expect($s->execute($args)&&$s->rowCount()===1);}
try{
    $root=dirname(__DIR__);require_once $root.'/src/admin-runtime.php';require_once $root.'/src/Infrastructure/MariaDbLab.php';
    $cfg=DatabaseConfig::load($argv[2],$argv[7],$root);MariaDbLab::target($cfg->database);$db=$cfg->connect();$connections=[];
    foreach([3,4,5,6] as $index){$c=DatabaseConfig::load($argv[$index],$argv[7],$root);expect($c->host===$cfg->host&&$c->port===$cfg->port&&$c->database===$cfg->database);$connections[]=$c->connect();}
    [$elev,$prices,$offers,$mod]=$connections;
    expect(count(array_unique(array_map(fn(PDO $p)=>$p->query('SELECT CURRENT_USER()')->fetchColumn(),[$db,...$connections])))===5);
    $quota=new AdminThrottle(new class implements RateLimitStore{public function consume(array $rules):bool{return true;}},random_bytes(32));
    $vault=new AdminSeedVault(random_bytes(32));$transport=new SessionTransport(random_bytes(32));
    $router=AdminLabConfig::assembleRestricted($elev,$prices,$offers,$mod,$cfg->database,$vault,$quota,$transport);expect(true);
    $rejected=false;try{AdminLabConfig::assembleRestricted($db,$prices,$offers,$mod,$cfg->database,$vault,$quota,$transport);}catch(RuntimeException){$rejected=true;}expect($rejected);
    $lock='cele:'.substr(hash('sha256',$cfg->database),0,58);$q=$db->prepare('SELECT GET_LOCK(?,0)');expect($q->execute([$lock])&&(int)$q->fetchColumn()===1);$held=true;
    $stage='fixture';$now=(int)$db->query('SELECT UNIX_TIMESTAMP()')->fetchColumn();
    foreach([$db,...$connections] as $pdo)expect($pdo->exec('SET timestamp='.$now)!==false);
    $u=random_bytes(16);$target=random_bytes(16);$base=random_bytes(32);$targetBase=random_bytes(32);$pass=bin2hex(random_bytes(24));$suffix=bin2hex(random_bytes(6));
    foreach([[$u,$base,'operator'],[$target,$targetBase,'target']] as [$id,$digest,$name]){
        one($db,"INSERT INTO users(id,email_key,password_hash,email_verified_at,state,locale,created_at) VALUES(?,?,?,UTC_TIMESTAMP(6),'ACTIVE','es',UTC_TIMESTAMP(6))",[$id,$name.'-'.$suffix.'@example.invalid',Credentials::hashPassword($pass)]);
        one($db,'INSERT INTO sessions(token_digest,user_id,created_at,expires_at) VALUES(?,?,UTC_TIMESTAMP(6),UTC_TIMESTAMP(6)+INTERVAL 1 HOUR)',[$digest,$id]);
    }
    $counter=intdiv($now,30);do{$seed=random_bytes(20);$codes=array_map(fn($c)=>AdminTotp::code($seed,$c),[$counter-1,$counter,$counter+1]);}while(count(array_unique($codes))!==3);
    expect((new PdoAdminProvisioner($db,$vault))->enroll(bin2hex($u),'SUPERADMIN',0,$seed,$codes[0],'Synthetic restricted enrollment',1000)==='ENROLL');
    $stage='elevation';$access=new PdoAdminAccess($elev,$vault,$quota);
    expect($access->elevate($base,$pass,$codes[0],'127.0.0.1')===null);
    $session=$access->elevate($base,$pass,$codes[1],'127.0.0.1');expect(is_array($session)&&$session['role']==='SUPERADMIN');
    $admin=Credentials::tokenDigest($session['token']);expect($access->elevate($base,$pass,$codes[1],'127.0.0.1')===null);
    $stage='prices';$p=new PdoAdminPrices($prices,new PdoAdminAccess($prices,$vault,$quota));
    $id=bin2hex(random_bytes(16));$price=new PriceVersion($id,'restricted-'.$suffix,'AR','ARS',10000,0,30,$now-60,$now+3600,['photos'=>['minor'=>100,'max'=>2]]);
    expect($p->create($admin,$base,$price,true,'Synthetic restricted price')['result']==='CREATED');
    expect($p->availability($admin,$base,$id,'1',false,true,'Synthetic activation')['result']==='SAVED');
    expect($p->availability($admin,$base,$id,'1',false,true,'Synthetic stale')['result']==='CONFLICT');
    expect($p->list($admin,$targetBase)===null&&is_array($p->list($admin,$base)));
    $stage='offers';$o=new PdoAdminOffers($offers,new PdoAdminAccess($offers,$vault,$quota));
    $coupon=new AdminCoupon(bin2hex(random_bytes(16)),$id,'fixed',100,$now+1800,1);
    expect($o->createCoupon($admin,$base,$coupon,'Synthetic coupon')['result']==='CREATED');
    expect($o->availability($admin,$base,'coupon',$id,$coupon->id,'1',false,true,'Synthetic activation')['result']==='SAVED');
    $campaign=new AdminFreeCampaign(bin2hex(random_bytes(16)),$id,$now-30,$now+1800,2,1);
    expect($o->createCampaign($admin,$base,$campaign,'Synthetic campaign')['result']==='CREATED');
    expect($o->availability($admin,$base,'campaign',$id,$campaign->id,'1',false,true,'Synthetic activation')['result']==='SAVED');
    expect(count($o->list($admin,$base,$id)['coupons'])===1);
    $stage='moderation';$m=new PdoAdminModeration($mod,new PdoAdminAccess($mod,$vault,$quota));
    expect(is_array($m->users($admin,$base,null))&&is_array($m->events($admin,$base,null))&&is_array($m->audit($admin,$base,null)));
    expect($m->changeUser($admin,$base,bin2hex($target),'1','suspend','Synthetic suspension')['state']==='SUSPENDED');
    expect($m->changeUser($admin,$base,bin2hex($target),'2','reactivate','Synthetic reactivation')['state']==='ACTIVE');
    expect($m->changeUser($admin,$base,bin2hex($u),'1','suspend','Synthetic self')['result']==='DENIED');
    $row=$db->query('SELECT workspace_id,event_id,order_id FROM billing_entitlements WHERE revoked_at IS NOT NULL LIMIT 1')->fetch(PDO::FETCH_ASSOC);
    expect(is_array($row)&&is_array($m->freeRights($admin,$base,bin2hex($row['workspace_id']),bin2hex($row['event_id']),null)));
    expect($m->revokeFree($admin,$base,bin2hex($row['workspace_id']),bin2hex($row['event_id']),bin2hex($row['order_id']),'Synthetic replay')['result']==='ALREADY_REVOKED');
    $stage='denials';
    foreach([$prices,$offers,$mod] as $pdo){denied($pdo,'SELECT password_hash FROM users LIMIT 0');denied($pdo,'SELECT seed_envelope FROM admin_principals LIMIT 0');denied($pdo,'UPDATE admin_principals SET enabled=0 WHERE 1=0');denied($pdo,'INSERT INTO admin_sessions(token_digest) VALUES (NULL)');}
    foreach(['SELECT base_minor FROM billing_price_versions LIMIT 0','UPDATE users SET state=state WHERE 1=0','DELETE FROM admin_audit WHERE 1=0'] as $sql)denied($elev,$sql);
    foreach(['UPDATE billing_price_versions SET base_minor=base_minor WHERE 1=0','UPDATE users SET state=state WHERE 1=0','UPDATE admin_sessions SET revoked_at=revoked_at WHERE 1=0'] as $sql)denied($prices,$sql);
    foreach(['UPDATE billing_coupons SET used_slots=used_slots WHERE 1=0','UPDATE billing_price_versions SET enabled=enabled WHERE 1=0'] as $sql)denied($offers,$sql);
    foreach(['SELECT payload_json FROM event_revisions LIMIT 0','UPDATE billing_orders SET state=state WHERE 1=0','DELETE FROM admin_audit WHERE 1=0'] as $sql)denied($mod,$sql);
    $access->revoke($admin,$base);expect($p->list($admin,$base)===null&&$m->users($admin,$base,null)===null);
    foreach([$db,...$connections] as $pdo){expect(!$pdo->inTransaction());expect($pdo->exec('SET timestamp=0')!==false);}
    $ok=true;
}catch(Throwable){fwrite(STDERR,"Admin restricted lab not confirmed at ".$stage."; assertion ".($n+1)."; discard isolated schema\n");}
finally{if($held&&$db instanceof PDO){try{$q=$db->prepare('SELECT RELEASE_LOCK(?)');if(!$q->execute([$lock])||(int)$q->fetchColumn()!==1)$ok=false;}catch(Throwable){$ok=false;}}}
if(!$ok)exit(1);
echo "ADMIN_RESTRICTED_DB_LAB_OK; $n assertions; no provider or production approval\n";
