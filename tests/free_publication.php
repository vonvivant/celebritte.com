<?php
declare(strict_types=1);
foreach(['PriceQuote','PaymentReconciliation','BillingQuoteSnapshot','PdoFreePublication'] as $file) require __DIR__.'/../src/Billing/'.$file.'.php';
use Celebritte\Billing\{PriceVersion,PriceQuote,PdoFreePublication};
final class FreeStatement extends PDOStatement {
    public function __construct(private mixed $value,private array $params=[],private int $affected=0){}
    public function execute(?array $params=null):bool {if($params!==$this->params)throw new RuntimeException('Parameters differ');return true;}
    public function fetchColumn(int $column=0):mixed{return $this->value;}
    public function fetch(int $mode=PDO::FETCH_DEFAULT,int $cursorOrientation=PDO::FETCH_ORI_NEXT,int $cursorOffset=0):mixed{return $this->value;}
    public function rowCount():int{return $this->affected;}
}
final class FreePdo extends PDO {
    public bool $active=false;public array $log=[];
    public function __construct(public array $steps,private bool $commitOk=true){}
    public function getAttribute(int $attribute):mixed{return match($attribute){PDO::ATTR_DRIVER_NAME=>'mysql',PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,default=>false};}
    public function inTransaction():bool{return $this->active;}
    public function beginTransaction():bool{$this->active=true;$this->log[]='begin';return true;}
    public function commit():bool{$this->log[]='commit';if(!$this->commitOk)return false;$this->active=false;return true;}
    public function rollBack():bool{$this->active=false;$this->log[]='rollback';return true;}
    private function step(string $sql):PDOStatement{$this->log[]=$sql;if(!$this->steps)throw new RuntimeException('Unexpected SQL');[$fragments,$value,$params,$affected]=array_shift($this->steps);foreach($fragments as $frag)if(!str_contains($sql,$frag))throw new RuntimeException('SQL mismatch');return new FreeStatement($value,$params,$affected);}
    public function query(string $query,?int $fetchMode=null,mixed ...$args):PDOStatement|false{return $this->step($query);}
    public function prepare(string $query,array $options=[]):PDOStatement|false{if(!$this->active)throw new RuntimeException('Missing transaction');return $this->step($query);}
}
$n=0;function ck(bool $ok):void{global $n;if(!$ok)throw new RuntimeException('Assertion '.($n+1));++$n;}
$w=str_repeat('a',32);$e=str_repeat('b',32);$p=str_repeat('c',32);$o=str_repeat('d',32);$policy=str_repeat('e',32);$u=hex2bin(str_repeat('f',32));$digest=str_repeat('x',32);$now=1800000000;
[$wb,$eb,$pb,$ob,$rb]=array_map(hex2bin(...),[$w,$e,$p,$o,$policy]);
$q=PriceQuote::calculate($w,$e,new PriceVersion($p,'free','AR','ARS',0,0,90,$now-1,$now+500),[],$now,null,true)->snapshot;$json=json_encode($q,JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES);$hash=hash('sha256',$json,true);
$row=['state'=>'DRAFT_ORDER','price_id'=>$p,'coupon_id'=>null,'total_minor'=>'0','quote_json'=>$json,'quote_hash'=>$hash,'created_at'=>(string)$now,'quote_expires_at'=>(string)($now+500)];
$auto=[['@@autocommit'],1,[],0];$owner=[['JOIN sessions',"m.role='OWNER'",'FOR UPDATE'],$u,[$wb,$eb,$digest],0];$load=[['billing_orders','workspace_id=?','merchant=?','FOR UPDATE'],$row,[$wb,$eb,$u,$ob,'merchant','sandbox','ARS'],0];
$price=[['billing_price_versions','free_allowed=1','FOR UPDATE'],1,[$pb,'AR','ARS'],0];$rule=[['billing_free_policies','enabled=1','FOR UPDATE'],['valid_from'=>(string)($now-1),'valid_until'=>(string)($now+600),'max_grants'=>'10','max_per_workspace'=>'2','used_slots'=>'3'],[$rb,$pb],0];$clock=[['UNIX_TIMESTAMP()'],$now+100,[],0];$count=[['COUNT(*) FROM billing_free_grants'],1,[$rb,$wb],0];
$reserve=[['UPDATE billing_free_policies','used_slots=used_slots+1'],false,[$rb,3],1];$right=[['INSERT INTO billing_entitlements'],false,[$ob,$wb,$eb,$now+100,$now+100+90*86400],1];$audit=[['INSERT INTO billing_free_grants'],false,[$ob,$rb,$wb,$eb,$u,$now+100],1];$state=[["SET state='FREE_GRANTED'","state='DRAFT_ORDER'",'total_minor=0'],false,[$ob,$wb,$eb,$u,$hash],1];
$invoke=fn(FreePdo $db,bool $enabled=true)=>(new PdoFreePublication($db,'merchant','sandbox','AR','ARS',$policy,$enabled))->grant($digest,$w,$e,$o);
$base=[$auto,$owner,$load,$price,$rule,$clock,$count];$grant=[...$base,$reserve,$right,$audit,$state,$owner,$clock];
$db=new FreePdo($grant);ck($invoke($db)==='FREE_GRANTED');ck(!$db->steps&&!$db->active&&end($db->log)==='commit');ck(!str_contains(implode(' ',$db->log),'billing_payment_'));
$db=new FreePdo([]);ck($invoke($db,false)==='DISABLED'&&$db->log===[]);
$denied=$owner;$denied[1]=false;$missing=$load;$missing[1]=false;$paid=$load;$paid[1]['total_minor']='1';$pending=$load;$pending[1]['state']='PENDING';$badPrice=$price;$badPrice[1]=false;$badRule=$rule;$badRule[1]=false;$expired=$clock;$expired[1]=$now+500;$oldPolicy=$rule;$oldPolicy[1]['valid_until']=(string)($now+1);$global=$rule;$global[1]['used_slots']='10';$local=$count;$local[1]=2;
foreach([[[$auto,$denied],'DENIED'],[[$auto,$owner,$missing],'DENIED'],[[$auto,$owner,$paid],'NOT_FREE'],[[$auto,$owner,$pending],'NOT_GRANTABLE'],[[$auto,$owner,$load,$badPrice],'POLICY_UNAVAILABLE'],[[$auto,$owner,$load,$price,$badRule],'POLICY_UNAVAILABLE'],[[$auto,$owner,$load,$price,$rule,$expired],'QUOTE_EXPIRED'],[[$auto,$owner,$load,$price,$oldPolicy,$clock],'POLICY_UNAVAILABLE'],[[$auto,$owner,$load,$price,$global,$clock],'LIMIT'],[[$auto,$owner,$load,$price,$rule,$clock,$local],'LIMIT']] as [$steps,$expected]){$db=new FreePdo($steps);ck($invoke($db)===$expected&&!$db->steps&&!$db->active&&end($db->log)==='commit');}
$done=$load;$done[1]['state']='FREE_GRANTED';$check=[['billing_free_grants g JOIN billing_entitlements'],1,[$ob,$wb,$eb],0];$db=new FreePdo([$auto,$owner,$done,$check]);ck($invoke($db)==='ALREADY_GRANTED'&&!$db->steps);
$noAudit=$check;$noAudit[1]=false;$corrupt=$load;$corrupt[1]['quote_hash']=str_repeat('z',32);$badReserve=$reserve;$badReserve[3]=0;$badRight=$right;$badRight[3]=0;$badAudit=$audit;$badAudit[3]=0;$badState=$state;$badState[3]=0;
foreach([[[$auto,$owner,$done,$noAudit],true],[[$auto,$owner,$corrupt],true],[[...$base,$badReserve],true],[[...$base,$reserve,$badRight],true],[[...$base,$reserve,$right,$badAudit],true],[[...$base,$reserve,$right,$audit,$badState],true],[$grant,false]] as [$steps,$ok]){$db=new FreePdo($steps,$ok);try{$invoke($db);throw new LogicException('Expected failure');}catch(RuntimeException $ex){ck($ex->getMessage()==='Free grant not confirmed; inspect before retry'&&end($db->log)==='rollback'&&!$db->active&&!$db->steps);}}
$late=$clock;$late[1]=$now+500;
$db=new FreePdo([...$base,$reserve,$right,$audit,$state,$owner,$late]);ck($invoke($db)==='QUOTE_EXPIRED'&&!$db->steps&&!$db->active&&end($db->log)==='rollback');
$db=new FreePdo([...$base,$reserve,$right,$audit,$state,$denied,$clock]);ck($invoke($db)==='DENIED'&&!$db->steps&&!$db->active&&end($db->log)==='rollback');
$shortRule=$rule;$shortRule[1]['valid_until']=(string)($now+101);$latePolicy=$clock;$latePolicy[1]=$now+101;
$db=new FreePdo([$auto,$owner,$load,$price,$shortRule,$clock,$count,$reserve,$right,$audit,$state,$owner,$latePolicy]);ck($invoke($db)==='POLICY_UNAVAILABLE'&&!$db->steps&&!$db->active&&end($db->log)==='rollback');
$back=$clock;$back[1]=$now+99;$db=new FreePdo([...$base,$reserve,$right,$audit,$state,$owner,$back]);try{$invoke($db);throw new LogicException('Expected failure');}catch(RuntimeException $ex){ck(!$db->steps&&end($db->log)==='rollback'&&$ex->getMessage()==='Free grant not confirmed; inspect before retry');}
echo "$n free publication checks passed\n";
