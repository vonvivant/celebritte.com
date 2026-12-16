<?php
declare(strict_types=1);
// Synthetic billing capability integration; no actual provider, customer or commercial grant.
if(PHP_SAPI!=='cli'){http_response_code(404);exit(1);}
ini_set('display_errors','0');ini_set('log_errors','0');ini_set('zend.exception_ignore_args','1');
if($argc!==5||$argv[1]!=='--disposable'){fwrite(STDERR,"Usage: billing-owner-restricted-db-lab.php --disposable FIXTURE WEB_ROOT CONFIG_DIR\n");exit(2);}
use Celebritte\Infrastructure\{DatabaseConfig,MariaDbLab,PdoSchemaSecurity,BillingLabBootstrap};
use Celebritte\Billing\{PdoBillingCheckout,PdoBillingDispatch,PdoFreePublication,PdoFreeCampaignSelector,PdoBillingOwnerRead,PdoMercadoPagoPreferenceStore,MercadoPago,MercadoPagoDispatch,MercadoPagoTransport};
use Celebritte\Security\{RateLimitStore,OrganizerThrottle,SessionTransport};
use Celebritte\Http\BillingLabEntry;
$n=0;$stage='load';$db=null;$held=false;$lock=null;$ok=false;
function expect(bool $ok):void{global $n;if(!$ok)throw new RuntimeException('Billing owner assertion failed');++$n;}
function denied(PDO $pdo,string $sql):void{try{$pdo->exec($sql);}catch(PDOException $e){expect(in_array((int)($e->errorInfo[1]??0),[1044,1142,1143],true));return;}throw new RuntimeException('Unexpected SQL grant');}
function writeRow(PDO $pdo,string $sql,array $args):void{$q=$pdo->prepare($sql);expect($q->execute($args)&&$q->rowCount()===1);}
try{
    $root=dirname(__DIR__);require_once $root.'/src/billing-runtime.php';
    foreach(['MariaDbLab','SchemaSecurity','PdoSchemaSecurity'] as $class)require_once $root.'/src/Infrastructure/'.$class.'.php';
    $cfg=DatabaseConfig::load($argv[2],$argv[3],$root);MariaDbLab::target($cfg->database);$db=$cfg->connect();
    $roles=['billing_owner_read','billing_checkout','billing_free_grant','billing_dispatch','billing_preference'];$p=[];$names=[$db->query('SELECT CURRENT_USER()')->fetchColumn()];
    foreach($roles as $role){$c=DatabaseConfig::load($argv[4].'/'.$role.'.json',$argv[3],$root);expect($c->database===$cfg->database&&$c->host===$cfg->host&&$c->port===$cfg->port);$p[$role]=$c->connect();PdoSchemaSecurity::columnRole($p[$role],$role);$names[]=$p[$role]->query('SELECT CURRENT_USER()')->fetchColumn();}
    expect(count(array_unique($names))===6);
    [$read,$checkout,$free,$dispatch,$pref]=array_values($p);
    $lock='cele:'.substr(hash('sha256',$cfg->database),0,58);$q=$db->prepare('SELECT GET_LOCK(?,0)');expect($q->execute([$lock])&&(int)$q->fetchColumn()===1);$held=true;
    $stage='fixture';$merchant='123456789';$now=(int)$db->query('SELECT UNIX_TIMESTAMP()')->fetchColumn();
    $rows=$db->query("SELECT m.workspace_id AS w,m.user_id AS u,s.token_digest AS d FROM memberships m JOIN sessions s ON s.user_id=m.user_id WHERE m.role='OWNER' AND s.revoked_at IS NULL AND s.expires_at>UTC_TIMESTAMP(6) LIMIT 2")->fetchAll(PDO::FETCH_ASSOC);
    expect(count($rows)===2);[$a,$b]=$rows;$w=bin2hex($a['w']);$d=$a['d'];$e=bin2hex(random_bytes(16));$f=bin2hex(random_bytes(16));
    foreach([$e,$f] as $i=>$id)writeRow($db,"INSERT INTO events(id,workspace_id,owner_user_id,slug,title,created_at) VALUES(?,?,?,?, 'Synthetic billing owner',UTC_TIMESTAMP(6))",[hex2bin($id),$a['w'],$a['u'],'restricted-billing-'.$i]);
    $price=random_bytes(16);$zero=random_bytes(16);$coupon=random_bytes(16);$policy=random_bytes(16);
    writeRow($db,"INSERT INTO billing_price_versions (id,plan_code,market,currency,base_minor,tax_bps,duration_days,valid_from,valid_until,enabled,free_allowed) VALUES (?,'restricted-paid','AR','ARS',10000,0,30,?,?,1,0)",[$price,$now-60,$now+3600]);
    writeRow($db,"INSERT INTO billing_price_versions (id,plan_code,market,currency,base_minor,tax_bps,duration_days,valid_from,valid_until,enabled,free_allowed) VALUES (?,'restricted-free','AR','ARS',0,0,7,?,?,1,1)",[$zero,$now-60,$now+3600]);
    writeRow($db,"INSERT INTO billing_coupons (price_version_id,id,kind,discount_value,expires_at,max_uses,enabled) VALUES (?,?,'fixed',1000,?,1,1)",[$price,$coupon,$now+3600]);
    writeRow($db,"INSERT INTO billing_free_policies (id,price_version_id,valid_from,valid_until,max_grants,max_per_workspace,enabled) VALUES (?,?,?,?,1,1,1)",[$policy,$zero,$now-60,$now+3600]);
    $r=new PdoBillingOwnerRead($read,$merchant);$c=new PdoBillingCheckout($checkout,$merchant,'sandbox','AR','ARS',true,new PdoFreeCampaignSelector($checkout));$g=new PdoFreePublication($free,$merchant,'sandbox','AR','ARS',null,true,new PdoFreeCampaignSelector($free));$claim=new PdoBillingDispatch($dispatch,$merchant,'sandbox','AR','ARS');$receipt=new PdoMercadoPagoPreferenceStore($pref,$merchant,'sandbox');
    $key=static fn()=>bin2hex(random_bytes(16));$pid=bin2hex($price);$zid=bin2hex($zero);$cid=bin2hex($coupon);
    $stage='checkout';expect($r->read($b['d'],$w,$e)===null);expect($c->create($b['d'],$w,$e,$key(),$pid,[])['result']==='DENIED');$k=$key();
    $o=$c->create($d,$w,$e,$k,$pid,[],$cid);expect($o['result']==='CREATED'&&$o['quote']['totalMinor']===9000);
    expect($c->create($d,$w,$e,$k,$pid,[],$cid)['result']==='EXISTING');expect($c->cancelDraft($d,$w,$e,$o['id'])['result']==='CANCELLED');
    $o=$c->create($d,$w,$e,$key(),$pid,[],$cid);expect($o['result']==='CREATED');
    $stage='provider';$t=new class implements MercadoPagoTransport{public int $calls=0;public function request(string $method,string $path,?string $body=null):array{if($method!=='POST'||$path!=='/checkout/preferences'||$body===null)throw new LogicException('Unexpected synthetic request');++$this->calls;$j=json_decode($body,true,16,JSON_THROW_ON_ERROR);return ['id'=>'lab-restricted','external_reference'=>$j['external_reference'],'collector_id'=>123456789,'init_point'=>'https://sandbox.mercadopago.com.ar/checkout/restricted'];}};
    $provider=new MercadoPago($t,$merchant,'sandbox');$service=new MercadoPagoDispatch($claim,$provider,$receipt);
    expect($service->start($b['d'],$w,$e,$o['id'],$now)['result']==='DENIED'&&$t->calls===0);
    $out=$service->start($d,$w,$e,$o['id'],(int)$db->query('SELECT UNIX_TIMESTAMP()')->fetchColumn());expect($out['result']==='READY'&&$t->calls===1);
    expect($service->start($d,$w,$e,$o['id'],(int)$db->query('SELECT UNIX_TIMESTAMP()')->fetchColumn())===$out&&$t->calls===1);
    expect($receipt->read($b['d'],$w,$e,$o['id'])===null);expect($c->cancelDraft($d,$w,$e,$o['id'])['result']==='NOT_CANCELLABLE');
    $stage='free';expect($c->create($d,$w,$f,$key(),$zid,[])['result']==='FREE_UNAVAILABLE');
    expect($db->exec('UPDATE billing_free_switch SET enabled=1 WHERE id=1')===1);
    $fo=$c->create($d,$w,$f,$key(),$zid,[]);expect($fo['result']==='CREATED');expect($claim->claim($d,$w,$f,$fo['id'])['result']==='FREE_REQUIRES_INTERNAL_GRANT');
    expect($g->grant($b['d'],$w,$f,$fo['id'])==='DENIED');expect($g->grant($d,$w,$f,$fo['id'])==='FREE_GRANTED');expect($g->grant($d,$w,$f,$fo['id'])==='ALREADY_GRANTED');
    $view=$r->read($d,$w,$f);expect(is_array($view)&&$view['orders'][0]['state']==='FREE_GRANTED'&&$view['orders'][0]['right']!==null);
    expect($db->exec('UPDATE billing_free_switch SET enabled=0 WHERE id=1')===1);
    $stage='mount';$quota=new OrganizerThrottle(new class implements RateLimitStore{public function consume(array $limits):bool{return true;}},random_bytes(32));$session=new SessionTransport(random_bytes(32));
    $router=BillingLabBootstrap::assembleOwnerRestricted($read,$checkout,$free,$session,$quota,$merchant,$dispatch,$pref,$provider);expect(is_object($router));
    expect(is_object(BillingLabBootstrap::assembleOwnerRestricted($read,$checkout,$free,$session,$quota,$merchant)));
    $bad=false;try{BillingLabBootstrap::assembleOwnerRestricted($read,$checkout,$free,$session,$quota,$merchant,$dispatch);}catch(InvalidArgumentException){$bad=true;}expect($bad);
    $bad=false;try{BillingLabBootstrap::assembleOwnerRestricted($db,$checkout,$free,$session,$quota,$merchant);}catch(RuntimeException){$bad=true;}expect($bad);
    $stage='capability-set';
    PdoSchemaSecurity::columnRoles($p,$cfg->database,true);expect(true);
    foreach([[$p,'wrong_database'],[['billing_owner_read'=>$read,'billing_checkout'=>$read],$cfg->database],[['billing_owner_read'=>$read],$cfg->database]] as [$set,$name]){
        $bad=false;try{PdoSchemaSecurity::columnRoles($set,$name,true);}catch(RuntimeException){$bad=true;}expect($bad);
    }
    // A successful audit releases its private advisory lock and does not leave a transaction.
    foreach($p as $pdo)expect(!$pdo->inTransaction());
    PdoSchemaSecurity::columnRoles(array_reverse($p,true),$cfg->database,true);expect(true);
    $stage='denials';
    foreach($p as $pdo){denied($pdo,'SELECT password_hash FROM users LIMIT 0');denied($pdo,'UPDATE events SET visibility=visibility WHERE 0');denied($pdo,'DELETE FROM billing_orders WHERE 0');}
    denied($read,'UPDATE billing_orders SET state=state WHERE 0');denied($checkout,'INSERT INTO billing_entitlements(order_id) VALUES(NULL)');denied($free,'UPDATE billing_orders SET total_minor=total_minor WHERE 0');denied($dispatch,'INSERT INTO billing_provider_preferences(order_id) VALUES(NULL)');denied($pref,'UPDATE billing_orders SET state=state WHERE 0');denied($free,'UPDATE billing_free_switch SET enabled=enabled WHERE 0');
    $ok=true;
}catch(Throwable $e){fwrite(STDERR,"Billing owner restricted lab failed at ".$stage."\n");}
finally{if($held&&$db instanceof PDO){try{$q=$db->prepare('SELECT RELEASE_LOCK(?)');$q->execute([$lock]);}catch(Throwable){$ok=false;}}}
if(!$ok)exit(1);
echo "BILLING_OWNER_RESTRICTED_DB_LAB_OK; $n assertions; synthetic transport, no production approval\n";
