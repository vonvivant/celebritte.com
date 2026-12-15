<?php
declare(strict_types=1);
foreach(['PriceQuote','PaymentReconciliation','BillingQuoteSnapshot','PdoBillingDispatch'] as $file) require __DIR__.'/../src/Billing/'.$file.'.php';
use Celebritte\Billing\{PriceVersion,PriceQuote,CouponTerms,BillingQuoteSnapshot,PdoBillingDispatch};
final class DispatchStatement extends PDOStatement {
    public function __construct(private mixed $value,private array $params=[],private int $affected=0){}
    public function execute(?array $params=null):bool {if($params!==$this->params)throw new RuntimeException('Parameters differ');return true;}
    public function fetchColumn(int $column=0):mixed{return $this->value;}
    public function fetch(int $mode=PDO::FETCH_DEFAULT,int $cursorOrientation=PDO::FETCH_ORI_NEXT,int $cursorOffset=0):mixed{return $this->value;}
    public function rowCount():int{return $this->affected;}
}
final class DispatchPdo extends PDO {
    public bool $active=false;public array $log=[];
    public function __construct(public array $steps,private bool $commitOk=true){}
    public function getAttribute(int $attribute):mixed{return match($attribute){PDO::ATTR_DRIVER_NAME=>'mysql',PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,default=>false};}
    public function inTransaction():bool{return $this->active;}
    public function beginTransaction():bool{$this->active=true;$this->log[]='begin';return true;}
    public function commit():bool{$this->log[]='commit';if(!$this->commitOk)return false;$this->active=false;return true;}
    public function rollBack():bool{$this->active=false;$this->log[]='rollback';return true;}
    private function step(string $sql):PDOStatement{$this->log[]=$sql;if(!$this->steps)throw new RuntimeException('Unexpected SQL');[$fragments,$value,$params,$affected]=array_shift($this->steps);foreach($fragments as $frag)if(!str_contains($sql,$frag))throw new RuntimeException('SQL mismatch');return new DispatchStatement($value,$params,$affected);}
    public function query(string $query,?int $fetchMode=null,mixed ...$args):PDOStatement|false{return $this->step($query);}
    public function prepare(string $query,array $options=[]):PDOStatement|false{if(!$this->active)throw new RuntimeException('Missing transaction');return $this->step($query);}
}
$n=0;function ck(bool $ok):void{global $n;if(!$ok)throw new RuntimeException('Assertion '.($n+1));++$n;}
function reject(callable $f):void{try{$f();throw new LogicException('Expected rejection');}catch(InvalidArgumentException|JsonException){ck(true);}}
$w=str_repeat('a',32);$e=str_repeat('b',32);$p=str_repeat('c',32);$c=str_repeat('d',32);$o=str_repeat('e',32);$u=hex2bin(str_repeat('f',32));$digest=str_repeat('x',32);$now=1800000000;
[$wb,$eb,$ob]=array_map(hex2bin(...),[$w,$e,$o]);
$v=new PriceVersion($p,'base','AR','ARS',1000,2100,90,$now-1,$now+1000,['music'=>['minor'=>250,'max'=>3]]);
$q=PriceQuote::calculate($w,$e,$v,['music'=>2],$now,new CouponTerms($c,$p,'fixed',100,$now+500))->snapshot;
$encode=fn(array $q)=>json_encode($q,JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES);$json=$encode($q);$hash=hash('sha256',$json,true);
$decode=fn(string $j,string $h)=>BillingQuoteSnapshot::decode($j,$h,$w,$e,$p,$c,'AR','ARS',$q['totalMinor'],$now,$now+500);
ck($decode($json,$hash)===$q);reject(fn()=>$decode($json,str_repeat('z',32)));reject(fn()=>$decode($json.' ',hash('sha256',$json.' ',true)));
foreach(['workspaceId'=>$e,'eventId'=>$w,'priceVersionId'=>$w,'couponId'=>null,'currency'=>'USD','market'=>'BR','totalMinor'=>'1694','durationDays'=>0,'baseMinor'=>-1,'subtotalMinor'=>1,'discountMinor'=>0,'taxMinor'=>0,'free'=>true,'expiresAt'=>$now+501,'unknown'=>1] as $k=>$bad){$j=$encode(array_replace($q,[$k=>$bad]));reject(fn()=>$decode($j,hash('sha256',$j,true)));}
foreach([[$q['addons'][0],$q['addons'][0]],[array_replace($q['addons'][0],['lineMinor'=>1])],[array_replace($q['addons'][0],['quantity'=>'2'])]] as $bad){$j=$encode(array_replace($q,['addons'=>$bad]));reject(fn()=>$decode($j,hash('sha256',$j,true)));}
$duplicate=substr($json,0,-1).',"free":false}';reject(fn()=>$decode($duplicate,hash('sha256',$duplicate,true)));
$auto=[['@@autocommit'],1,[],0];$owner=[['JOIN sessions',"m.role='OWNER'","e.lifecycle IN ('DRAFT','PUBLISHED','UNPUBLISHED')",'FOR UPDATE'],$u,[$wb,$eb,$digest],0];$denied=$owner;$denied[1]=false;
$row=['state'=>'DRAFT_ORDER','price_id'=>$p,'coupon_id'=>$c,'total_minor'=>(string)$q['totalMinor'],'quote_json'=>$json,'quote_hash'=>$hash,'created_at'=>(string)$now,'quote_expires_at'=>(string)($now+500)];
$load=[['billing_orders','merchant=?','environment=?','currency=?','FOR UPDATE'],$row,[$wb,$eb,$u,$ob,'merchant','sandbox','ARS'],0];$clock=[['UNIX_TIMESTAMP()'],$now+10,[],0];$update=[["SET state='PENDING'","state='DRAFT_ORDER'",'quote_hash=?'],false,[$ob,$wb,$eb,$u,$hash],1];
$invoke=fn(DispatchPdo $db)=>(new PdoBillingDispatch($db,'merchant','sandbox','AR','ARS'))->claim($digest,$w,$e,$o);
$db=new DispatchPdo([$auto,$owner,$load,$clock,$update,$owner,$clock]);ck($invoke($db)===['result'=>'CLAIMED','orderId'=>$o,'idempotencyKey'=>$o,'quote'=>$q]);ck(!$db->steps&&!$db->active&&end($db->log)==='commit');
$missing=$load;$missing[1]=false;$pending=$load;$pending[1]['state']='PENDING';$cancelled=$load;$cancelled[1]['state']='CANCELLED';$expired=$clock;$expired[1]=$now+500;$early=$clock;$early[1]=$now-1;
foreach([[[$auto,$denied],'DENIED'],[[$auto,$owner,$missing],'DENIED'],[[$auto,$owner,$pending],'RECONCILE'],[[$auto,$owner,$cancelled],'NOT_DISPATCHABLE'],[[$auto,$owner,$load,$expired],'QUOTE_EXPIRED'],[[$auto,$owner,$load,$early],'QUOTE_EXPIRED']] as [$steps,$expected]){$db=new DispatchPdo($steps);ck($invoke($db)===['result'=>$expected]&&!$db->steps&&!$db->active&&end($db->log)==='commit');}
$zero=PriceQuote::calculate($w,$e,new PriceVersion($p,'free','AR','ARS',0,0,90,$now-1,$now+500),[],$now,null,true)->snapshot;$z=$load;$z[1]=array_replace($row,['coupon_id'=>null,'total_minor'=>'0','quote_json'=>$encode($zero),'quote_hash'=>hash('sha256',$encode($zero),true)]);$db=new DispatchPdo([$auto,$owner,$z]);ck($invoke($db)===['result'=>'FREE_REQUIRES_INTERNAL_GRANT']&&!$db->steps);
$badHash=$load;$badHash[1]['quote_hash']=str_repeat('z',32);$badTotal=$load;$badTotal[1]['total_minor']='1';$badUpdate=$update;$badUpdate[3]=0;
foreach([[[$auto,$owner,$badHash],true],[[$auto,$owner,$badTotal],true],[[$auto,$owner,$load,$clock,$badUpdate],true],[[$auto,$owner,$load,$clock,$update,$owner,$clock],false]] as [$steps,$ok]){$db=new DispatchPdo($steps,$ok);try{$invoke($db);throw new LogicException('Expected failure');}catch(RuntimeException $ex){ck($ex->getMessage()==='Dispatch not confirmed; reconcile before retry'&&end($db->log)==='rollback');}}
$db=new DispatchPdo([]);reject(fn()=>(new PdoBillingDispatch($db,'merchant','sandbox','AR','ARS'))->claim('short',$w,$e,$o));ck($db->log===[]);
$late=$clock;$late[1]=$now+500;
$db=new DispatchPdo([$auto,$owner,$load,$clock,$update,$owner,$late]);ck($invoke($db)===['result'=>'QUOTE_EXPIRED']&&!$db->steps&&!$db->active&&end($db->log)==='rollback');
$db=new DispatchPdo([$auto,$owner,$load,$clock,$update,$denied,$clock]);ck($invoke($db)===['result'=>'DENIED']&&!$db->steps&&!$db->active&&end($db->log)==='rollback');
$back=$clock;$back[1]=$now+9;$db=new DispatchPdo([$auto,$owner,$load,$clock,$update,$owner,$back]);try{$invoke($db);throw new LogicException('Expected failure');}catch(RuntimeException $ex){ck(!$db->steps&&end($db->log)==='rollback'&&$ex->getMessage()==='Dispatch not confirmed; reconcile before retry');}
echo "$n billing dispatch checks passed\n";
