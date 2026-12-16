<?php
declare(strict_types=1);

// MUTATING disposable exercise. Never run on a shared/production database. Synthetic rows retained.
if (PHP_SAPI!=='cli') { http_response_code(404); exit(1); }
ini_set('display_errors','0'); ini_set('log_errors','0'); ini_set('zend.exception_ignore_args','1');
if ($argc!==4 || ($argv[1]??'')!=='--disposable') {
    fwrite(STDERR,"Usage: billing-db-lab.php --disposable DB_CONFIG WEB_ROOT\n"); exit(2);
}
use Celebritte\Infrastructure\{DatabaseConfig,MariaDbLab,MigrationPlan,PdoSchemaTopology,PdoSchemaColumns,PdoSchemaIntegrity,PdoSchemaSecurity};
use Celebritte\Billing\{PdoBillingCheckout,PdoBillingDispatch,PdoBillingReconciliation,PdoFreePublication,PdoPublicationEntitlements,PdoBillingOwnerRead,PdoMercadoPagoPreferenceStore,PdoMercadoPagoInbox,VerifiedPayment};

$n=0;
function expect(bool $ok):void { global $n;if (!$ok) throw new RuntimeException('Lab assertion failed');++$n; }
function writeRow(PDO $db,string $sql,#[\SensitiveParameter] array $params):void
{ $s=$db->prepare($sql); expect($s->execute($params)&&$s->rowCount()===1); }

$root=dirname(__DIR__);$stage='load';$db=null;$second=null;$held=false;$lock=null;$ok=false;
try {
    require_once $root.'/src/identity-runtime.php';
    require_once $root.'/src/publication-runtime.php';
    require_once $root.'/src/billing-runtime.php';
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
        ['006_billing_reconciliation.sql','5513058308627beeefcd34df20ba5033a29e1c7e',['billing_payment_bindings','billing_payment_ledger','billing_entitlements']],
        ['007_free_publication.sql','3278efcacc0a6cf970e58e970f62bd4bba27dc4b',['billing_free_policies','billing_free_grants']],
        ['011_provider_preferences.sql','bd380eb546edd22c11e4e3a79684f2b593f7b380',['billing_provider_preferences']],
        ['012_provider_webhook_inbox.sql','5763cea0e5102a44c48dceabd59493ae6654afd0',['billing_provider_inbox']],
        ['015_free_switch.sql','3cb1f2429cdc90f02fa57619747daf63cd0a276d',['billing_free_switch','@switch']],
    ] as [$name,$hash,$tables]) {
        $sql=file_get_contents($root.'/database/drafts/'.$name);
        expect(is_string($sql)&&sha1('blob '.strlen($sql)."\0".$sql)===$hash);
        $parts=array_map('trim',explode(';',(string)preg_replace('/^--[^\r\n]*(?:\r?\n|$)/m','',$sql)));
        expect(array_pop($parts)===''&&count($parts)===count($tables));
        foreach($parts as $i=>$part){expect($tables[$i]==='@switch'?$part==='INSERT INTO billing_free_switch(id) VALUES(1)':str_starts_with($part,'CREATE TABLE '.$tables[$i].' ('));$ddl[]=$part;}
    }
    $stage='draft-ddl';foreach($ddl as $statement)expect($db->exec($statement)!==false);
    $stage='fixtures';$accounts=[];$now=(int)$db->query('SELECT UNIX_TIMESTAMP()')->fetchColumn();
    $merchant='123456789';$price=random_bytes(16);$free=random_bytes(16);$coupon=random_bytes(16);$policy=random_bytes(16);
    writeRow($db,"INSERT INTO billing_price_versions (id,plan_code,market,currency,base_minor,tax_bps,duration_days,valid_from,valid_until,enabled,free_allowed) VALUES (?,'lab-paid','AR','ARS',10000,2100,30,?,?,1,0)",[$price,$now-60,$now+3600]);
    writeRow($db,"INSERT INTO billing_price_versions (id,plan_code,market,currency,base_minor,tax_bps,duration_days,valid_from,valid_until,enabled,free_allowed) VALUES (?,'lab-free','AR','ARS',0,0,7,?,?,1,1)",[$free,$now-60,$now+3600]);
    writeRow($db,"INSERT INTO billing_price_addons (price_version_id,code,unit_minor,max_quantity) VALUES (?,'photos',1500,2)",[$price]);
    writeRow($db,"INSERT INTO billing_coupons (price_version_id,id,kind,discount_value,expires_at,max_uses,enabled) VALUES (?,?,'fixed',1000,?,1,1)",[$price,$coupon,$now+3600]);
    writeRow($db,"INSERT INTO billing_free_policies (id,price_version_id,valid_from,valid_until,max_grants,max_per_workspace,enabled) VALUES (?,?,?,?,1,1,1)",[$policy,$free,$now-60,$now+3600]);
    foreach(['a','b'] as $name){
        [$u,$w,$e]=array_map(static fn()=>random_bytes(16),range(1,3));$digest=random_bytes(32);
        writeRow($db,"INSERT INTO users (id,email_key,email_verified_at,state,locale,created_at) VALUES (?,?,UTC_TIMESTAMP(6),'ACTIVE','es',UTC_TIMESTAMP(6))",[$u,'lab-'.bin2hex($u).'@example.invalid']);
        writeRow($db,'INSERT INTO workspaces (id,created_at) VALUES (?,UTC_TIMESTAMP(6))',[$w]);
        writeRow($db,"INSERT INTO memberships (workspace_id,user_id,role,state,created_at) VALUES (?,?,'OWNER','ACTIVE',UTC_TIMESTAMP(6))",[$w,$u]);
        writeRow($db,"INSERT INTO events (id,workspace_id,owner_user_id,slug,title,lifecycle,visibility,created_at) VALUES (?,?,?,'lab','Evento sintético','DRAFT','PRIVATE',UTC_TIMESTAMP(6))",[$e,$w,$u]);
        writeRow($db,'INSERT INTO sessions (token_digest,user_id,created_at,expires_at) VALUES (?,?,UTC_TIMESTAMP(6),UTC_TIMESTAMP(6)+INTERVAL 1 HOUR)',[$digest,$u]);
        $accounts[$name]=['digest'=>$digest,'w'=>bin2hex($w),'e'=>bin2hex($e)];
    }
    $stage='connections';$second=$config->connect();
    expect($second->query('SELECT DATABASE()')->fetchColumn()===$config->database&&$second->query('SELECT CONNECTION_ID()')->fetchColumn()!==$db->query('SELECT CONNECTION_ID()')->fetchColumn());
    $a=$accounts['a'];$b=$accounts['b'];$w=$a['w'];$e=$a['e'];$d=$a['digest'];$p=bin2hex($price);$f=bin2hex($free);$c=bin2hex($coupon);
    $checkout=new PdoBillingCheckout($db,$merchant,'sandbox','AR','ARS',true);
    $checkout2=new PdoBillingCheckout($second,$merchant,'sandbox','AR','ARS',true);
    $dispatch=new PdoBillingDispatch($db,$merchant,'sandbox','AR','ARS');
    $dispatch2=new PdoBillingDispatch($second,$merchant,'sandbox','AR','ARS');
    $recon=new PdoBillingReconciliation($db,$merchant,'sandbox','AR','ARS');
    $read=new PdoBillingOwnerRead($second,$merchant);
    $pref=new PdoMercadoPagoPreferenceStore($db,$merchant,'sandbox');
    $pref2=new PdoMercadoPagoPreferenceStore($second,$merchant,'sandbox');
    $right=new PdoPublicationEntitlements($second,$merchant,'sandbox');
    $active=function(array $account)use($second,$right):?int{
        expect($second->beginTransaction());$v=$right->activeUntil($account['w'],$account['e'],(int)$second->query('SELECT UNIX_TIMESTAMP()')->fetchColumn());expect($second->commit());return $v;
    };
    $key=static fn()=>bin2hex(random_bytes(16));
    $create=static fn(PdoBillingCheckout $store,array $a,string $r,string $p,array $items=[],?string $c=null)=>$store->create($a['digest'],$a['w'],$a['e'],$r,$p,$items,$c);
    $stage='checkout';
    expect($checkout->create($b['digest'],$w,$e,$key(),$p,[])['result']==='DENIED');
    expect($create($checkout,$a,$key(),$p,['photos'=>3])['result']==='INVALID_QUOTE');
    $request=$key();$o=$create($checkout,$a,$request,$p,['photos'=>2],$c);
    expect($o['result']==='CREATED'&&$o['quote']['totalMinor']===14520&&$o['state']==='DRAFT_ORDER');
    $replay=$create($checkout2,$a,$request,$p,['photos'=>2],$c);
    expect($replay===array_replace($o,['result'=>'EXISTING']));
    expect($create($checkout2,$a,$request,$p,['photos'=>1],$c)['result']==='CONFLICT');
    expect($create($checkout2,$a,$key(),$p)['result']==='OPEN_ORDER');
    expect($create($checkout2,$b,$key(),$p,[],$c)['result']==='COUPON_UNAVAILABLE');
    expect($active($a)===null);
    expect($checkout2->cancelDraft($b['digest'],$w,$e,$o['id'])['result']==='DENIED');
    expect($checkout2->cancelDraft($d,$w,$e,$o['id'])['result']==='CANCELLED');
    expect($checkout->cancelDraft($d,$w,$e,$o['id'])['result']==='ALREADY_CANCELLED');
    expect((int)$db->query('SELECT used_slots FROM billing_coupons')->fetchColumn()===0);
    $o=$create($checkout,$a,$key(),$p,['photos'=>2],$c);expect($o['result']==='CREATED');$id=$o['id'];$total=$o['quote']['totalMinor'];
    $stage='dispatch';expect($dispatch2->claim($b['digest'],$w,$e,$id)['result']==='DENIED');
    $claim=$dispatch->claim($d,$w,$e,$id);expect($claim['result']==='CLAIMED'&&$claim['quote']===$o['quote']);
    expect($dispatch2->claim($d,$w,$e,$id)['result']==='RECONCILE');
    expect($checkout2->cancelDraft($d,$w,$e,$id)['result']==='NOT_CANCELLABLE');
    $receipt=['orderId'=>$id,'preferenceId'=>'lab-'.bin2hex(random_bytes(8)),'checkoutUrl'=>'https://sandbox.mercadopago.com.ar/checkout/lab-fixture'];
    $pref->record($w,$e,$id,$receipt);$pref2->record($w,$e,$id,$receipt);
    expect($pref2->read($d,$w,$e,$id)===$receipt&&$pref2->read($b['digest'],$w,$e,$id)===null);
    expect($active($a)===null);
    $stage='reconcile';
    // Construct synthetic observations only. No real merchant or provider is contacted.
    $payment=static fn(string $order,int $amount,string $state,int $time,int $refund=0,string $pid='1000001',string $env='sandbox')=>new VerifiedPayment($pid,$order,$merchant,$env,'ARS',$amount,$refund,$state,$time);
    expect($recon->apply($w,$e,$payment($id,$total,'approved',$now,0,'1000001','production'))==='REVIEW_CONFIGURATION');
    expect($recon->apply($b['w'],$b['e'],$payment($id,$total,'approved',$now))==='NOT_FOUND');
    expect($recon->apply($w,$e,$payment($id,$total+1,'approved',$now))==='REVIEW_MISMATCH'&&$active($a)===null);
    $pending=$payment($id,$total,'pending',$now);
    expect($recon->apply($w,$e,$pending)==='KEEP_PENDING');
    $approved=$payment($id,$total,'approved',$now+1);
    expect($recon->apply($w,$e,$approved)==='GRANT_ONCE');
    $expiry=$active($a);expect(is_int($expiry)&&$expiry>=$now+30*86400&&$active($b)===null);
    expect($recon->apply($w,$e,$approved)==='REPLAY'&&$active($a)===$expiry);
    expect($pref2->read($d,$w,$e,$id)===null);
    $view=$read->read($d,$w,$e);expect(is_array($view)&&count($view['plans'])===2&&count($view['orders'])===2&&$read->read($b['digest'],$w,$e)===null);
    $other=$create($checkout2,$b,$key(),$p);expect($other['result']==='CREATED');
    expect($dispatch2->claim($b['digest'],$b['w'],$b['e'],$other['id'])['result']==='CLAIMED');
    expect($recon->apply($b['w'],$b['e'],$payment($other['id'],$other['quote']['totalMinor'],'approved',$now+2))==='REVIEW_PAYMENT_REUSED'&&$active($b)===null);
    expect($recon->apply($b['w'],$b['e'],$payment($other['id'],$other['quote']['totalMinor'],'rejected',$now+3,0,'1000002'))==='REJECT');
    $stage='refund';$refund=$payment($id,$total,'refunded',$now+4,$total);
    expect($recon->apply($w,$e,$refund)==='REVOKE_REFUND'&&$active($a)===null);
    expect($recon->apply($w,$e,$refund)==='REPLAY');
    expect($recon->apply($w,$e,$payment($id,$total,'approved',$now+3))==='IGNORE_STALE');
    $q=$db->prepare('SELECT policy_version FROM events WHERE workspace_id=? AND id=?');expect($q->execute([hex2bin($w),hex2bin($e)])&&(int)$q->fetchColumn()===2);
    $stage='free';
    $g=new PdoFreePublication($db,$merchant,'sandbox','AR','ARS',bin2hex($policy),true);
    $g2=new PdoFreePublication($second,$merchant,'sandbox','AR','ARS',bin2hex($policy),true);
    $fa=$create($checkout,$a,$key(),$f);$fb=$create($checkout2,$b,$key(),$f);
    expect($fa['result']==='CREATED'&&$fb['result']==='CREATED'&&$fa['quote']['totalMinor']===0);
    expect($dispatch->claim($d,$w,$e,$fa['id'])['result']==='FREE_REQUIRES_INTERNAL_GRANT');
    expect($g2->grant($b['digest'],$w,$e,$fa['id'])==='DENIED');
    expect($g->grant($d,$w,$e,$fa['id'])==='FREE_GRANTED');
    expect($g2->grant($d,$w,$e,$fa['id'])==='ALREADY_GRANTED');
    expect($g2->grant($b['digest'],$b['w'],$b['e'],$fb['id'])==='LIMIT');
    expect(is_int($active($a))&&$active($b)===null&&(int)$db->query('SELECT used_slots FROM billing_free_policies')->fetchColumn()===1);
    $stage='inbox';
    $inbox=new PdoMercadoPagoInbox($db,$merchant,'sandbox');$inbox2=new PdoMercadoPagoInbox($second,$merchant,'sandbox');
    expect($inbox->accept('synthetic-receipt','1000001')&&$inbox2->accept('synthetic-receipt','1000001')&&!$inbox2->accept('synthetic-receipt','1000002'));
    $lease=$inbox->claim();expect(is_array($lease)&&$lease['attempt']===1&&$lease['paymentId']==='1000001'&&$inbox2->claim()===null);
    writeRow($db,'UPDATE billing_provider_inbox SET lease_until=UNIX_TIMESTAMP()-1 WHERE receipt_key=?',[hex2bin($lease['key'])]);
    $next=$inbox2->claim();expect(is_array($next)&&$next['attempt']===2&&$next['key']===$lease['key']);
    expect(!$inbox->complete($lease['key'],1,'REPLAY')&&$inbox2->complete($next['key'],2,'REPLAY')&&$inbox->claim()===null);
    $stage='audit';expect((int)$db->query('SELECT COUNT(*) FROM billing_entitlements')->fetchColumn()===2);
    expect((int)$db->query("SELECT COUNT(*) FROM billing_entitlements WHERE revoked_at IS NOT NULL")->fetchColumn()===1);
    expect((int)$db->query('SELECT COUNT(*) FROM billing_free_grants')->fetchColumn()===1);
    $ok=true;
} catch(Throwable) {fwrite(STDERR,"Billing DB lab not confirmed at ".$stage."; discard isolated schema; no provider call or deploy\n");}
finally {
    foreach([$second,$db] as $connection)if($connection instanceof PDO&&$connection->inTransaction()){try{if(!$connection->rollBack())$ok=false;}catch(Throwable){$ok=false;}}
    if($held&&$db instanceof PDO){try{$stmt=$db->prepare('SELECT RELEASE_LOCK(?)');if(!$stmt->execute([$lock])||(int)$stmt->fetchColumn()!==1)$ok=false;}catch(Throwable){$ok=false;}}
}
if(!$ok)exit(1);
echo "BILLING_DB_LAB_OK; $n assertions; synthetic observations only; no production approval\n";
