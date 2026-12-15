<?php
declare(strict_types=1);

// Actual durable queue and reconciliation with two restricted SQL accounts; synthetic GET only.
if(PHP_SAPI!=='cli'){http_response_code(404);exit(1);}
ini_set('display_errors','0');ini_set('log_errors','0');ini_set('zend.exception_ignore_args','1');
if($argc!==6||$argv[1]!=='--disposable'){fwrite(STDERR,"Usage: billing-worker-db-lab.php --disposable FIXTURE HOOK WORKER WEB_ROOT\n");exit(2);}
use Celebritte\Infrastructure\{DatabaseConfig,MariaDbLab,PdoSchemaSecurity,BillingLabBootstrap};
use Celebritte\Http\BillingLabEntry;
use Celebritte\Security\RateLimitStore;
use Celebritte\Billing\{PdoBillingCheckout,PdoBillingDispatch,PdoMercadoPagoInbox,PdoMercadoPagoReconcileTarget,MercadoPagoInboxWorker,MercadoPago,MercadoPagoTransport,MercadoPagoWebhook};
$n=0;$stage='load';$db=null;$held=false;$lock=null;$ok=false;
function expect(bool $ok):void{global $n;if(!$ok)throw new RuntimeException('Billing worker assertion failed');++$n;}
function denied(PDO $pdo,string $sql):void{
    try{$pdo->exec($sql);}catch(PDOException $e){expect(in_array((int)($e->errorInfo[1]??0),[1044,1142,1143],true));return;}
    throw new RuntimeException('Unexpected SQL grant');
}
try{
    $root=dirname(__DIR__);require_once $root.'/src/billing-runtime.php';
    foreach(['MariaDbLab','SchemaSecurity','PdoSchemaSecurity'] as $class)require_once $root.'/src/Infrastructure/'.$class.'.php';
    $cfg=DatabaseConfig::load($argv[2],$argv[5],$root);$h=DatabaseConfig::load($argv[3],$argv[5],$root);$w=DatabaseConfig::load($argv[4],$argv[5],$root);
    MariaDbLab::target($cfg->database);
    foreach([$h,$w] as $c)expect($c->host===$cfg->host&&$c->port===$cfg->port&&$c->database===$cfg->database);
    $db=$cfg->connect();$hook=$h->connect();$worker=$w->connect();
    $names=[];foreach([$db,$hook,$worker] as $p){expect($p->query('SELECT DATABASE()')->fetchColumn()===$cfg->database);$names[]=$p->query('SELECT CURRENT_USER()')->fetchColumn();}
    expect(count(array_unique($names))===3);
    $stage='grants';
    PdoSchemaSecurity::columnRole($hook,'mp_webhook');PdoSchemaSecurity::columnRole($worker,'mp_reconcile');expect(true);
    foreach([[$hook,'mp_reconcile'],[$worker,'mp_webhook'],[$db,'mp_reconcile']] as [$p,$role]){$rejected=false;try{PdoSchemaSecurity::columnRole($p,$role);}catch(RuntimeException){$rejected=true;}expect($rejected);}
    $lock='cele:'.substr(hash('sha256',$cfg->database),0,58);$q=$db->prepare('SELECT GET_LOCK(?,0)');expect($q->execute([$lock])&&(int)$q->fetchColumn()===1);$held=true;
    $stage='fixture';$merchant='123456789';$now=(int)$db->query('SELECT UNIX_TIMESTAMP()')->fetchColumn();
    // Create a new independent event under an existing synthetic owner, not a previously open order.
    $r=$db->query("SELECT e.workspace_id AS w,e.owner_user_id AS u,s.token_digest AS d FROM events e JOIN sessions s ON s.user_id=e.owner_user_id WHERE s.revoked_at IS NULL AND s.expires_at>UTC_TIMESTAMP(6) LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    expect(is_array($r));$eid=random_bytes(16);
    $q=$db->prepare("INSERT INTO events(id,workspace_id,owner_user_id,slug,title,created_at) VALUES(?,?,?,'lab-worker','Synthetic worker',UTC_TIMESTAMP(6))");expect($q->execute([$eid,$r['w'],$r['u']])&&$q->rowCount()===1);
    $price=$db->query("SELECT LOWER(HEX(id)) FROM billing_price_versions WHERE plan_code='lab-paid'")->fetchColumn();expect(is_string($price));
    $ws=bin2hex($r['w']);$event=bin2hex($eid);
    $order=(new PdoBillingCheckout($db,$merchant,'sandbox','AR','ARS',true))->create($r['d'],$ws,$event,bin2hex(random_bytes(16)),$price,[]);
    expect($order['result']==='CREATED');
    expect((new PdoBillingDispatch($db,$merchant,'sandbox','AR','ARS'))->claim($r['d'],$ws,$event,$order['id'])['result']==='CLAIMED');
    $pid='1000999';$receiver=new PdoMercadoPagoInbox($hook,$merchant,'sandbox');$queue=new PdoMercadoPagoInbox($worker,$merchant,'sandbox');
    $transport=new class($order['id'],$order['quote']['totalMinor'],$now) implements MercadoPagoTransport{
        public int $calls=0;public bool $fail=false;public string $status='approved';
        public function __construct(private string $order,private int $amount,private int $now){}
        public function request(string $method,string $path,?string $body=null):array{
            if($method!=='GET'||$path!=='/v1/payments/1000999'||$body!==null)throw new LogicException('Unexpected provider operation');
            ++$this->calls;if($this->fail)throw new RuntimeException('Synthetic timeout');
            $refund=$this->status==='refunded';
            return ['id'=>1000999,'collector_id'=>123456789,'external_reference'=>$this->order,'currency_id'=>'ARS','live_mode'=>false,'transaction_amount'=>$this->amount/100,'transaction_amount_refunded'=>$refund?$this->amount/100:0,'status'=>$this->status,'date_last_updated'=>gmdate('Y-m-d\TH:i:s\Z',$this->now+($refund?1:0))];
        }
    };
    $service=new MercadoPagoInboxWorker($queue,new MercadoPago($transport,$merchant,'sandbox'),new PdoMercadoPagoReconcileTarget($worker,$merchant,'sandbox'));
    $stage='receipt-privilege-probe';
    // Roll back this separate, synthetic probe. Report only the fixed stage and numeric SQL code.
    // Do not expose SQL text, credentials, identifiers, or raw provider/PDO messages.
    try{
        expect($hook->beginTransaction());
        $q=$hook->prepare("INSERT INTO billing_provider_inbox(merchant,environment,receipt_key,payment_id,received_at,available_at) VALUES(?,?,?,?,UNIX_TIMESTAMP(),UNIX_TIMESTAMP())");
        $probeKey=random_bytes(32);
        expect($q->execute([$merchant,'sandbox',$probeKey,$pid])&&$q->rowCount()===1);
        $duplicate=false;try{$q->execute([$merchant,'sandbox',$probeKey,$pid]);}catch(PDOException $e){$duplicate=(int)($e->errorInfo[1]??0)===1062;}
        expect($duplicate&&$hook->inTransaction());
        $stage='receipt-locking-read';
        $q=$hook->prepare('SELECT payment_id FROM billing_provider_inbox WHERE merchant=? AND environment=? AND receipt_key=? FOR UPDATE');
        expect($q->execute([$merchant,'sandbox',$probeKey])&&$q->fetchColumn()===$pid);
    }catch(PDOException $e){fwrite(STDERR,'Receipt probe SQL code: '.(int)($e->errorInfo[1]??0)."\n");throw new RuntimeException('Receipt probe not confirmed');}
    finally{if($hook->inTransaction()&&!$hook->rollBack())throw new RuntimeException('Receipt probe rollback failed');}
    $stage='grant';
    $secret=bin2hex(random_bytes(32));$verifier=new MercadoPagoWebhook($secret);
    $quota=new class implements RateLimitStore{public bool $allow=true;public function consume(array $rules):bool{return $this->allow;}};
    $connects=0;$ownerCalls=0;
    $connect=function()use(&$connects,$hook){++$connects;return $hook;};
    $ownerFactory=function()use(&$ownerCalls){++$ownerCalls;throw new RuntimeException('Unexpected checkout factory');};
    $hookFactory=fn()=>BillingLabBootstrap::assembleWebhook($connect,$verifier,$merchant,$quota,random_bytes(32));
    $send=function(string $request,string $payment,string $bodyId,bool $signed=true,?callable $factory=null)use($now,$secret,$verifier,$ownerFactory,$hookFactory):int{
        $body=json_encode(['type'=>'payment','data'=>['id'=>$bodyId]],JSON_THROW_ON_ERROR);
        $sig='ts='.$now.',v1='.hash_hmac('sha256','id:'.$payment.';request-id:'.$request.';ts:'.$now.';',$secret);
        $s=['HTTPS'=>'on','HTTP_HOST'=>'celebritte.com','REQUEST_METHOD'=>'POST','REQUEST_URI'=>'/mercadopago-webhook-lab?data.id='.$payment.'&type=payment','HTTP_X_REQUEST_ID'=>$request,'HTTP_X_SIGNATURE'=>$signed?$sig:'bad','REMOTE_ADDR'=>'192.0.2.1','CONTENT_TYPE'=>'application/json','CONTENT_LENGTH'=>(string)strlen($body)];
        $input=fopen('php://temp','w+b');fwrite($input,$body);rewind($input);
        try{return BillingLabEntry::dispatch(true,$s,$input,$now,$ownerFactory,preflightVerifier:$verifier,webhookFactory:$factory??$hookFactory)->status;}finally{fclose($input);}
    };
    expect($send('worker-approve',$pid,$pid,false)===403&&$connects===0&&$ownerCalls===0);
    expect($send('worker-approve',$pid,'1000998')===400&&$connects===0&&$ownerCalls===0);
    $quota->allow=false;expect($send('worker-approve',$pid,$pid)===429&&$connects===0&&$ownerCalls===0);$quota->allow=true;
    expect($send('worker-approve',$pid,$pid, true,fn()=>null)===503&&$connects===0&&$ownerCalls===0);
    expect($send('worker-approve',$pid,$pid)===200&&$connects===1&&$ownerCalls===0);
    expect($send('worker-approve',$pid,$pid)===200&&$connects===2&&$ownerCalls===0);
    expect($send('worker-approve','1000998','1000998')===409&&$connects===3&&$ownerCalls===0);
    expect($service->once()==='GRANT_ONCE'&&$transport->calls===1);
    expect($service->once()==='IDLE'&&$transport->calls===1);
    $q=$db->prepare('SELECT granted_at,expires_at,revoked_at FROM billing_entitlements WHERE order_id=?');expect($q->execute([hex2bin($order['id'])]));$right=$q->fetch(PDO::FETCH_ASSOC);expect(is_array($right)&&$right['revoked_at']===null);
    expect($receiver->accept('worker-replay',$pid)&&$service->once()==='REPLAY');
    expect($q->execute([hex2bin($order['id'])])&&$q->fetch(PDO::FETCH_ASSOC)===$right);
    $stage='retry-refund';
    expect($receiver->accept('worker-refund',$pid));$transport->fail=true;expect($service->once()==='RETRY');
    expect($service->once()==='IDLE');
    $q=$db->prepare('UPDATE billing_provider_inbox SET available_at=UNIX_TIMESTAMP() WHERE receipt_key=?');expect($q->execute([hash('sha256','worker-refund',true)])&&$q->rowCount()===1);
    $transport->fail=false;$transport->status='refunded';expect($service->once()==='REVOKE_REFUND');
    $q=$db->prepare('SELECT revoked_at FROM billing_entitlements WHERE order_id=?');expect($q->execute([hex2bin($order['id'])])&&$q->fetchColumn()!==null);
    expect($receiver->accept('worker-refund-replay',$pid)&&$service->once()==='REPLAY'&&$service->once()==='IDLE');
    $q=$db->prepare('SELECT policy_version FROM events WHERE id=?');expect($q->execute([$eid])&&(int)$q->fetchColumn()===2);
    $stage='denials';
    foreach(['SELECT quote_json FROM billing_orders LIMIT 0','UPDATE billing_provider_inbox SET receipt_key=receipt_key WHERE 1=0','UPDATE billing_provider_inbox SET state=state WHERE 1=0','UPDATE billing_provider_inbox SET payment_id=payment_id WHERE 1=0','DELETE FROM billing_provider_inbox WHERE 1=0','SELECT * FROM users LIMIT 0'] as $sql)denied($hook,$sql);
    foreach(['SELECT password_hash FROM users LIMIT 0','SELECT * FROM sessions LIMIT 0','UPDATE billing_orders SET total_minor=total_minor WHERE 1=0','UPDATE billing_entitlements SET expires_at=expires_at WHERE 1=0','DELETE FROM billing_payment_ledger WHERE 1=0','UPDATE billing_payment_ledger SET decision=decision WHERE 1=0','UPDATE billing_provider_inbox SET payment_id=payment_id WHERE 1=0','UPDATE events SET title=title WHERE 1=0'] as $sql)denied($worker,$sql);
    expect(!$hook->inTransaction()&&!$worker->inTransaction());$ok=true;
}catch(Throwable){fwrite(STDERR,"Billing worker lab not confirmed at ".$stage."; assertion ".($n+1)."; discard isolated schema\n");}
finally{if($held&&$db instanceof PDO){try{$q=$db->prepare('SELECT RELEASE_LOCK(?)');if(!$q->execute([$lock])||(int)$q->fetchColumn()!==1)$ok=false;}catch(Throwable){$ok=false;}}}
if(!$ok)exit(1);
echo "BILLING_RESTRICTED_WORKER_DB_LAB_OK; $n assertions; synthetic provider GET only, no production approval\n";
