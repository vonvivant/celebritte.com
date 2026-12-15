<?php
declare(strict_types=1);
foreach(['PriceQuote','PaymentReconciliation','PdoBillingCheckout'] as $file)require __DIR__.'/../src/Billing/'.$file.'.php';
use Celebritte\Billing\{PriceVersion,PriceQuote,CouponTerms,PdoBillingCheckout};
final class CheckoutStatement extends PDOStatement {
    public function __construct(private mixed $value,private array $expected=[],private int $affected=0){}
    public function execute(?array $params=null):bool {
        if (($this->expected[0]??null)==='RANDOM') {if (!is_string($params[0])||strlen($params[0])!==16)throw new RuntimeException('Invalid generated ID');$this->expected[0]=$params[0];}
        if ($params!==$this->expected)throw new RuntimeException('Unexpected query parameters');return true;
    }
    public function fetchColumn(int $column=0):mixed{return $this->value;}
    public function fetch(int $mode=PDO::FETCH_DEFAULT,int $cursorOrientation=PDO::FETCH_ORI_NEXT,int $cursorOffset=0):mixed{return $this->value;}
    public function fetchAll(int $mode=PDO::FETCH_DEFAULT,mixed ...$args):array{return $this->value;}
    public function rowCount():int{return $this->affected;}
}
final class CheckoutPdo extends PDO {
    public bool $active=false;public array $log=[];
    public function __construct(public array $steps,private bool $commitOk=true){}
    public function getAttribute(int $attribute):mixed{return match($attribute){PDO::ATTR_DRIVER_NAME=>'mysql',PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,default=>false};}
    public function inTransaction():bool{return $this->active;}
    public function beginTransaction():bool{$this->active=true;$this->log[]='begin';return true;}
    public function commit():bool{$this->log[]='commit';if(!$this->commitOk)return false;$this->active=false;return true;}
    public function rollBack():bool{$this->active=false;$this->log[]='rollback';return true;}
    private function step(string $sql):PDOStatement{$this->log[]=$sql;if(!$this->steps)throw new RuntimeException('Unexpected SQL');[$fragments,$value,$params,$affected]=array_shift($this->steps);foreach($fragments as $frag)if(!str_contains($sql,$frag))throw new RuntimeException('SQL mismatch');return new CheckoutStatement($value,$params,$affected);}
    public function exec(string $statement):int|false{if($this->active||$statement!=='SET TRANSACTION ISOLATION LEVEL READ COMMITTED')throw new RuntimeException('Unexpected transaction isolation');$this->log[]=$statement;return 0;}
    public function query(string $query,?int $fetchMode=null,mixed ...$args):PDOStatement|false{return $this->step($query);}
    public function prepare(string $query,array $options=[]):PDOStatement|false{if(!$this->active)throw new RuntimeException('Missing transaction');return $this->step($query);}
}
$n=0;function ck(bool $ok):void{global $n;if(!$ok)throw new RuntimeException('Assertion '.($n+1));++$n;}
$w=str_repeat('a',32);$e=str_repeat('b',32);$price=str_repeat('c',32);$coupon=str_repeat('d',32);$key=str_repeat('e',32);$u=hex2bin(str_repeat('f',32));$digest=str_repeat('x',32);$now=1800000000;
[$wb,$eb,$pb,$cb,$kb]=array_map(hex2bin(...),[$w,$e,$price,$coupon,$key]);
$selection=['music'=>2];$fp=hash('sha256',json_encode([$price,$selection,$coupon,'merchant','sandbox','AR','ARS'],JSON_THROW_ON_ERROR),true);
$auto=[['@@autocommit'],1,[],0];$owner=[['JOIN sessions','m.role=\'OWNER\'','FOR UPDATE'],$u,[$wb,$eb,$digest],0];$deny=$owner;$deny[1]=false;
$prior=[['request_hash','request_key=?','FOR UPDATE'],false,[$wb,$eb,$u,$kb],0];$open=[['DRAFT_ORDER','PENDING','REVIEW','FOR UPDATE'],false,[$wb,$eb],0];$exists=$open;$exists[1]=$u;
$row=['plan_code'=>'base','market'=>'AR','currency'=>'ARS','base_minor'=>'1000','tax_bps'=>'0','duration_days'=>'90','valid_from'=>(string)($now-1),'valid_until'=>(string)($now+1000),'free_allowed'=>'0'];
$terms=['kind'=>'fixed','discount_value'=>'100','expires_at'=>(string)($now+500),'max_uses'=>'2','used_slots'=>'1'];
$pr=[['billing_price_versions','enabled=1','FOR UPDATE'],$row,[$pb],0];$add=[['billing_price_addons','LIMIT 51'],[['code'=>'music','unit_minor'=>'250','max_quantity'=>'3']],[$pb],0];$cp=[['billing_coupons','used_slots','FOR UPDATE'],$terms,[$pb,$cb],0];$clock=[['UNIX_TIMESTAMP()'],$now,[],0];$reserve=[['SET used_slots=used_slots+1','used_slots<max_uses'],false,[$pb,$cb,1],1];
$quote=PriceQuote::calculate($w,$e,new PriceVersion($price,'base','AR','ARS',1000,0,90,$now-1,$now+1000,['music'=>['minor'=>250,'max'=>3]]),$selection,$now,new CouponTerms($coupon,$price,'fixed',100,$now+500))->snapshot;
$json=json_encode($quote,JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES);$hash=hash('sha256',$json,true);
$insert=[['INSERT INTO billing_orders',"'DRAFT_ORDER'"],false,['RANDOM',$wb,$eb,$u,$kb,$fp,$pb,$cb,'merchant','sandbox','ARS',1400,$json,$hash,$now,$now+500],1];
$base=[$auto,$owner,$prior,$open,$pr,$add,$cp,$clock];
$invoke=fn(CheckoutPdo $db)=> (new PdoBillingCheckout($db,'merchant','sandbox','AR','ARS'))->create($digest,$w,$e,$key,$price,$selection,$coupon);
$db=new CheckoutPdo([...$base,$reserve,$insert,$owner,$clock]);$out=$invoke($db);ck($out['result']==='CREATED'&&$out['state']==='DRAFT_ORDER'&&$out['quote']===$quote&&preg_match('/^[0-9a-f]{32}$/D',$out['id'])===1);ck(!$db->steps&&!$db->active&&end($db->log)==='commit');
$repeat=$prior;$repeat[1]=['id'=>$out['id'],'request_hash'=>$fp,'quote_json'=>$json,'quote_hash'=>$hash,'state'=>'DRAFT_ORDER'];
$db=new CheckoutPdo([$auto,$owner,$repeat,$owner]);$again=$invoke($db);ck($again['result']==='EXISTING'&&$again['id']===$out['id']&&$again['quote']===$quote);ck(!$db->steps);
$conflict=$repeat;$conflict[1]['request_hash']=str_repeat('z',32);$unavailable=$pr;$unavailable[1]=false;$wrongMarket=$pr;$wrongMarket[1]['market']='BR';$used=$cp;$used[1]['used_slots']='2';$expired=$clock;$expired[1]=$now+1000;$badCoupon=$cp;$badCoupon[1]['expires_at']=(string)$now;
foreach([[[$auto,$deny],'DENIED'],[[$auto,$owner,$conflict],'CONFLICT'],[[$auto,$owner,$prior,$exists],'OPEN_ORDER'],[[$auto,$owner,$prior,$open,$unavailable],'PRICE_UNAVAILABLE'],[[$auto,$owner,$prior,$open,$wrongMarket],'PRICE_UNAVAILABLE'],[[$auto,$owner,$prior,$open,$pr,$add,$used],'COUPON_UNAVAILABLE'],[[$auto,$owner,$prior,$open,$pr,$add,$cp,$expired],'PRICE_UNAVAILABLE'],[[$auto,$owner,$prior,$open,$pr,$add,$badCoupon,$clock],'COUPON_UNAVAILABLE']] as [$steps,$expected]){$db=new CheckoutPdo($steps);ck($invoke($db)===['result'=>$expected]);ck(!$db->steps&&!$db->active&&end($db->log)==='commit');}
$badReserve=$reserve;$badReserve[3]=0;$badInsert=$insert;$badInsert[3]=0;$corrupt=$repeat;$corrupt[1]['quote_hash']=str_repeat('z',32);
foreach([[...$base,$badReserve],[...$base,$reserve,$badInsert],[$auto,$owner,$corrupt]] as $steps){$db=new CheckoutPdo($steps);try{$invoke($db);throw new LogicException('Expected failure');}catch(RuntimeException $ex){ck($ex->getMessage()==='Checkout not confirmed; reload before retry'&&end($db->log)==='rollback');}}
$db=new CheckoutPdo([...$base,$reserve,$insert,$owner,$clock],false);try{$invoke($db);throw new LogicException('Expected failure');}catch(RuntimeException $ex){ck(end($db->log)==='rollback'&&$ex->getMessage()==='Checkout not confirmed; reload before retry');}
$db=new CheckoutPdo([]);try{(new PdoBillingCheckout($db,'merchant','sandbox','AR','ARS'))->create($digest,$w,$e,$key,$price,['music'=>'2'],$coupon);throw new LogicException('Expected rejection');}catch(InvalidArgumentException){ck($db->log===[]);}
$oid=str_repeat('1',32);$ob=hex2bin($oid);$cancelOwner=$owner;
$cancelRow=[['state,price_version_id,coupon_id','FOR UPDATE'],['state'=>'DRAFT_ORDER','price_version_id'=>$pb,'coupon_id'=>$cb],[$wb,$eb,$u,$ob,'merchant','sandbox','ARS'],0];
$cancelUpdate=[["SET state='CANCELLED'","state='DRAFT_ORDER'"],false,[$ob,$wb,$eb,$u],1];$release=[['used_slots=used_slots-1','used_slots>0'],false,[$pb,$cb],1];
$cancel=fn(CheckoutPdo $db)=>(new PdoBillingCheckout($db,'merchant','sandbox','AR','ARS'))->cancelDraft($digest,$w,$e,$oid);
$noCoupon=$cancelRow;$noCoupon[1]['coupon_id']=null;$cancelled=$cancelRow;$cancelled[1]['state']='CANCELLED';$notFound=$cancelRow;$notFound[1]=false;
foreach([[[$auto,$cancelOwner,$cancelRow,$cancelUpdate,$release,$cancelOwner],'CANCELLED'],[[$auto,$cancelOwner,$noCoupon,$cancelUpdate,$cancelOwner],'CANCELLED'],[[$auto,$cancelOwner,$cancelled],'ALREADY_CANCELLED'],[[$auto,$deny],'DENIED'],[[$auto,$cancelOwner,$notFound],'DENIED']] as [$steps,$expected]){$db=new CheckoutPdo($steps);ck($cancel($db)===['result'=>$expected]);ck(!$db->steps&&!$db->active&&end($db->log)==='commit');}
foreach(['PENDING','REVIEW','APPROVED','FREE_GRANTED','REFUNDED','CHARGEBACK','EXPIRED','REJECTED'] as $state){$other=$cancelRow;$other[1]['state']=$state;$db=new CheckoutPdo([$auto,$cancelOwner,$other]);ck($cancel($db)===['result'=>'NOT_CANCELLABLE']&&!$db->steps);}
$badRelease=$release;$badRelease[3]=0;$badCancel=$cancelUpdate;$badCancel[3]=0;
foreach([[[$auto,$cancelOwner,$cancelRow,$cancelUpdate,$badRelease],true],[[$auto,$cancelOwner,$cancelRow,$badCancel],true],[[$auto,$cancelOwner,$cancelRow,$cancelUpdate,$release,$cancelOwner],false]] as [$steps,$commitOk]){$db=new CheckoutPdo($steps,$commitOk);try{$cancel($db);throw new LogicException('Expected failure');}catch(RuntimeException $ex){ck(end($db->log)==='rollback'&&$ex->getMessage()==='Checkout not confirmed; reload before retry');}}
$late=$clock;$late[1]=$now+500;
$db=new CheckoutPdo([...$base,$reserve,$insert,$owner,$late]);ck($invoke($db)===['result'=>'QUOTE_EXPIRED']&&!$db->steps&&end($db->log)==='rollback');
$db=new CheckoutPdo([...$base,$reserve,$insert,$deny,$clock]);ck($invoke($db)===['result'=>'DENIED']&&!$db->steps&&end($db->log)==='rollback');
$back=$clock;$back[1]=$now-1;$db=new CheckoutPdo([...$base,$reserve,$insert,$owner,$back]);try{$invoke($db);throw new LogicException('Expected failure');}catch(RuntimeException $ex){ck(!$db->steps&&end($db->log)==='rollback');}
$db=new CheckoutPdo([$auto,$owner,$repeat,$deny]);ck($invoke($db)===['result'=>'DENIED']&&!$db->steps&&end($db->log)==='rollback');
$db=new CheckoutPdo([$auto,$cancelOwner,$cancelRow,$cancelUpdate,$release,$deny]);ck($cancel($db)===['result'=>'DENIED']&&!$db->steps&&end($db->log)==='rollback');
$db=new CheckoutPdo([...$base,$reserve,$insert,$owner,$clock]);$invoke($db);ck(array_search('SET TRANSACTION ISOLATION LEVEL READ COMMITTED',$db->log,true)<array_search('begin',$db->log,true));
echo "$n billing checkout checks passed\n";
