<?php
declare(strict_types=1);
foreach(['PriceQuote','PaymentReconciliation','BillingQuoteSnapshot','PdoBillingReconciliation'] as $file) require __DIR__.'/../src/Billing/'.$file.'.php';
use Celebritte\Billing\{PriceVersion,PriceQuote,VerifiedPayment,PdoBillingReconciliation};
final class ReconcileStatement extends PDOStatement {
    public function __construct(private mixed $value,private array $params=[],private int $affected=0){}
    public function execute(?array $params=null):bool {if($params!==$this->params)throw new RuntimeException('Parameters differ');return true;}
    public function fetchColumn(int $column=0):mixed{return $this->value;}
    public function fetch(int $mode=PDO::FETCH_DEFAULT,int $cursorOrientation=PDO::FETCH_ORI_NEXT,int $cursorOffset=0):mixed{return $this->value;}
    public function rowCount():int{return $this->affected;}
}
final class ReconcilePdo extends PDO {
    public bool $active=false;public array $log=[];
    public function __construct(public array $steps,private bool $commitOk=true){}
    public function getAttribute(int $attribute):mixed{return match($attribute){PDO::ATTR_DRIVER_NAME=>'mysql',PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,default=>false};}
    public function inTransaction():bool{return $this->active;}
    public function beginTransaction():bool{$this->active=true;$this->log[]='begin';return true;}
    public function commit():bool{$this->log[]='commit';if(!$this->commitOk)return false;$this->active=false;return true;}
    public function rollBack():bool{$this->active=false;$this->log[]='rollback';return true;}
    private function step(string $sql):PDOStatement{$this->log[]=$sql;if(!$this->steps)throw new RuntimeException('Unexpected SQL');[$fragments,$value,$params,$affected]=array_shift($this->steps);foreach($fragments as $frag)if(!str_contains($sql,$frag))throw new RuntimeException('SQL mismatch');return new ReconcileStatement($value,$params,$affected);}
    public function query(string $query,?int $fetchMode=null,mixed ...$args):PDOStatement|false{return $this->step($query);}
    public function prepare(string $query,array $options=[]):PDOStatement|false{if(!$this->active)throw new RuntimeException('Missing transaction');return $this->step($query);}
}
$n=0;function ck(bool $ok):void{global $n;if(!$ok)throw new RuntimeException('Assertion '.($n+1));++$n;}
$w=str_repeat('a',32);$e=str_repeat('b',32);$p=str_repeat('c',32);$o=str_repeat('d',32);[$wb,$eb,$ob]=array_map(hex2bin(...),[$w,$e,$o]);$now=1800000000;
$q=PriceQuote::calculate($w,$e,new PriceVersion($p,'base','AR','ARS',1000,0,90,$now-1,$now+500),[],$now)->snapshot;$json=json_encode($q,JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES);
$row=['state'=>'PENDING','price_id'=>$p,'coupon_id'=>null,'total_minor'=>'1000','quote_json'=>$json,'quote_hash'=>hash('sha256',$json,true),'created_at'=>(string)$now,'quote_expires_at'=>(string)($now+500)];
$auto=[['@@autocommit'],1,[],0];$event=[['FROM events','workspace_id=?','FOR UPDATE'],$eb,[$wb,$eb],0];$load=[['billing_orders','workspace_id=?','merchant=?','FOR UPDATE'],$row,[$ob,$wb,$eb,'merchant','sandbox','ARS'],0];
$bind=[['SELECT payment_id','billing_payment_bindings','FOR UPDATE'],false,[$ob],0];$unique=[['merchant=?','environment=?','payment_id=?','FOR UPDATE'],false,['merchant','sandbox','pay-1'],0];$clock=[['UNIX_TIMESTAMP()'],$now+100,[],0];
$payment=fn(string $status='approved',int $refund=0,int $at=1800000010,string $id='pay-1',int $total=1000,string $merchant='merchant')=>new VerifiedPayment($id,$o,$merchant,'sandbox','ARS',$total,$refund,$status,$at);
$fingerprint=fn(VerifiedPayment $v)=>hash('sha256',json_encode([$v->paymentId,$v->orderId,$v->merchant,$v->environment,$v->currency,$v->totalMinor,$v->refundedMinor,$v->status,$v->observedAt],JSON_THROW_ON_ERROR),true);
$seen=fn(VerifiedPayment $v,mixed $result=false)=>[['SELECT 1 FROM billing_payment_ledger','observation_hash=?'],$result,[$ob,$fingerprint($v)],0];
$ledger=fn(VerifiedPayment $v,string $decision)=>[['INSERT INTO billing_payment_ledger'],false,[$ob,$fingerprint($v),$v->paymentId,$v->observedAt,$v->status,$v->totalMinor,$v->refundedMinor,$decision,$now+100],1];
$insert=fn(VerifiedPayment $v)=>[['INSERT INTO billing_payment_bindings'],false,[$ob,'merchant','sandbox',$v->paymentId,$v->observedAt,$v->status,$v->refundedMinor],1];
$state=fn(string $old,string $new)=>[['UPDATE billing_orders SET state=?','state=?'],false,[$new,$ob,$old],1];
$right=[['INSERT INTO billing_entitlements','revoked_at'],false,[$ob,$wb,$eb,$now+100,$now+100+90*86400],1];
$invoke=fn(ReconcilePdo $db,VerifiedPayment $v)=>(new PdoBillingReconciliation($db,'merchant','sandbox','AR','ARS'))->apply($w,$e,$v);
$v=$payment();$base=[$auto,$event,$load,$bind,$seen($v),$unique,$clock];$grant=[...$base,$insert($v),$right,$state('PENDING','APPROVED'),$ledger($v,'GRANT_ONCE')];
$db=new ReconcilePdo($grant);ck($invoke($db,$v)==='GRANT_ONCE');ck(!$db->steps&&!$db->active&&end($db->log)==='commit');ck(!str_contains(implode(' ',$db->log),"lifecycle='PUBLISHED'"));
$approved=$load;$approved[1]['state']='APPROVED';$bound=$bind;$bound[1]=['payment_id'=>'pay-1','observed_at'=>(string)$v->observedAt,'observed_status'=>'approved','refunded_minor'=>'0'];
$db=new ReconcilePdo([$auto,$event,$approved,$bound,$seen($v,1)]);ck($invoke($db,$v)==='REPLAY'&&!$db->steps);
$older=$payment('pending',0,$now+1);$db=new ReconcilePdo([$auto,$event,$approved,$bound,$seen($older)]);ck($invoke($db,$older)==='IGNORE_STALE'&&!$db->steps);
$new=$payment('approved',0,$now+20);$same=$unique;$same[1]=$ob;$update=fn(VerifiedPayment $v)=>[['UPDATE billing_payment_bindings','observed_at=?'],false,[$v->observedAt,$v->status,$v->refundedMinor,$ob,$v->paymentId,$now+10],1];
$db=new ReconcilePdo([$auto,$event,$approved,$bound,$seen($new),$same,$clock,$update($new),$ledger($new,'OBSERVE')]);ck($invoke($db,$new)==='OBSERVE'&&!$db->steps);
$refund=$payment('refunded',1000,$now+30);$revoke=[['UPDATE billing_entitlements','revoked_at IS NULL'],false,[$now+100,$ob,$wb,$eb],1];$fence=[['UPDATE events SET lifecycle=IF','policy_version+1'],false,[$wb,$eb],1];
$refundSteps=[$auto,$event,$approved,$bound,$seen($refund),$same,$clock,$update($refund),$revoke,$fence,$state('APPROVED','REFUNDED'),$ledger($refund,'REVOKE_REFUND')];$db=new ReconcilePdo($refundSteps);ck($invoke($db,$refund)==='REVOKE_REFUND'&&!$db->steps);
$exhausted=$fence;$exhausted[3]=0;$confirmed=[['SELECT 1 FROM events',"lifecycle='SUSPENDED'"],1,[$wb,$eb],0];$db=new ReconcilePdo([$auto,$event,$approved,$bound,$seen($refund),$same,$clock,$update($refund),$revoke,$exhausted,$confirmed,$state('APPROVED','REFUNDED'),$ledger($refund,'REVOKE_REFUND')]);ck($invoke($db,$refund)==='REVOKE_REFUND'&&!$db->steps);
$partial=$payment('partial_refund',100,$now+30);$db=new ReconcilePdo([$auto,$event,$approved,$bound,$seen($partial),$clock,$ledger($partial,'REVIEW_STATUS')]);ck($invoke($db,$partial)==='REVIEW_STATUS'&&!$db->steps);
$db=new ReconcilePdo([$auto,$event,$load,$bind,$seen($partial),$clock,$state('PENDING','REVIEW'),$ledger($partial,'REVIEW_STATUS')]);ck($invoke($db,$partial)==='REVIEW_STATUS'&&!$db->steps);
$wrong=$payment('approved',0,$now+10,'pay-1',999);$db=new ReconcilePdo([$auto,$event,$load,$bind,$seen($wrong),$clock,$ledger($wrong,'REVIEW_MISMATCH')]);ck($invoke($db,$wrong)==='REVIEW_MISMATCH'&&!$db->steps);
$reused=$unique;$reused[1]=$eb;$db=new ReconcilePdo([$auto,$event,$load,$bind,$seen($v),$reused,$clock,$ledger($v,'REVIEW_PAYMENT_REUSED')]);ck($invoke($db,$v)==='REVIEW_PAYMENT_REUSED'&&!$db->steps);
$draft=$load;$draft[1]['state']='DRAFT_ORDER';$db=new ReconcilePdo([$auto,$event,$draft,$bind,$seen($v),$clock,$ledger($v,'REVIEW_UNDISPATCHED')]);ck($invoke($db,$v)==='REVIEW_UNDISPATCHED'&&!$db->steps);
$cancelled=$load;$cancelled[1]['state']='CANCELLED';$db=new ReconcilePdo([$auto,$event,$cancelled,$bind,$seen($v),$clock,$ledger($v,'REVIEW_UNDISPATCHED')]);ck($invoke($db,$v)==='REVIEW_UNDISPATCHED'&&!$db->steps);
$declined=$payment('rejected');$db=new ReconcilePdo([$auto,$event,$load,$bind,$seen($declined),$unique,$clock,$insert($declined),$state('PENDING','REJECTED'),$ledger($declined,'REJECT')]);ck($invoke($db,$declined)==='REJECT'&&!$db->steps);
$missing=$event;$missing[1]=false;$db=new ReconcilePdo([$auto,$missing]);ck($invoke($db,$v)==='NOT_FOUND'&&!$db->steps);
$db=new ReconcilePdo([]);ck($invoke($db,$payment('approved',0,$now+10,'pay-1',1000,'other'))==='REVIEW_CONFIGURATION'&&$db->log===[]);
$badRight=$right;$badRight[3]=0;$badRevoke=$revoke;$badRevoke[3]=0;$badLedger=$ledger($v,'GRANT_ONCE');$badLedger[3]=0;
foreach([[ [...$base,$insert($v),$badRight],true,$v],[[...$base,$insert($v),$right,$state('PENDING','APPROVED'),$badLedger],true,$v],[$grant,false,$v],[[$auto,$event,$approved,$bound,$seen($refund),$same,$clock,$update($refund),$badRevoke],true,$refund]] as [$steps,$ok,$observation]){$db=new ReconcilePdo($steps,$ok);try{$invoke($db,$observation);throw new LogicException('Expected failure');}catch(RuntimeException $ex){ck($ex->getMessage()==='Reconciliation not confirmed; inspect before retry'&&end($db->log)==='rollback'&&!$db->active&&!$db->steps);}}
echo "$n billing reconciliation store checks passed\n";
