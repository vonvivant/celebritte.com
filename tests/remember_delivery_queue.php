<?php
declare(strict_types=1);
foreach (['Billing/PriceQuote','Billing/PaymentReconciliation','Billing/PdoPublicationEntitlements','Publication/Policy','Publication/PdoPublicationSnapshot','Event/OwnerEvents','Event/RememberPlanner','Event/RememberRule','Event/RememberOccurrence','Event/RememberDeliveryPolicy','Event/NotificationIntent','Event/OutboxPolicy','Event/OrganizerOutboxWorker','Event/PdoRememberDelivery'] as $file) require __DIR__.'/../src/'.$file.'.php';
use Celebritte\Event\{RememberRule as R,RememberOccurrence as O,NotificationIntent as N,PdoRememberDelivery as Q};
set_error_handler(static function(int $severity,string $message):never{throw new ErrorException($message,0,$severity);});
final class DeliveryStatement extends PDOStatement
{
    public function __construct(private mixed $v,private array $p=[],private int $affected=0){}
    public function execute(?array $params=null):bool{if($params!==$this->p)throw new RuntimeException('Wrong params');return true;}
    public function fetch(int $mode=PDO::FETCH_DEFAULT,int $cursorOrientation=PDO::FETCH_ORI_NEXT,int $cursorOffset=0):mixed{return $this->v;}
    public function fetchAll(int $mode=PDO::FETCH_DEFAULT,mixed ...$args):array{return $this->v;}
    public function fetchColumn(int $column=0):mixed{return $this->v;}
    public function rowCount():int{return $this->affected;}
}
final class DeliveryPdo extends PDO
{
    public bool $active=false;public array $log=[];
    public function __construct(public array $queue,private int $now,private bool $commitOk=true){}
    public function getAttribute(int $a):mixed{return match($a){PDO::ATTR_DRIVER_NAME=>'mysql',PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,default=>false};}
    public function inTransaction():bool{return $this->active;}
    public function beginTransaction():bool{$this->active=true;$this->log[]='begin';return true;}
    public function commit():bool{$this->log[]='commit';if(!$this->commitOk)return false;$this->active=false;return true;}
    public function rollBack():bool{$this->active=false;$this->log[]='rollback';return true;}
    public function query(string $query,?int $fetchMode=null,mixed ...$args):PDOStatement|false{
        if($query==='SELECT @@autocommit'&&!$this->active)return new DeliveryStatement(1);
        if($query==='SELECT UNIX_TIMESTAMP()'&&$this->active)return new DeliveryStatement($this->now);
        if(str_contains($query,'UTC_TIMESTAMP(6)')&&$this->active)return new DeliveryStatement(gmdate('Y-m-d H:i:s',$this->now).'.000000');
        throw new RuntimeException('Unexpected query');
    }
    public function prepare(string $query,array $options=[]):PDOStatement|false{
        if(!$this->queue)throw new RuntimeException('Unexpected statement');
        [$fragments,$value,$params,$affected,$active]=array_shift($this->queue);
        if($this->active!==$active)throw new RuntimeException('Transaction mismatch');
        foreach($fragments as $fragment)if(!str_contains($query,$fragment))throw new RuntimeException('Wrong SQL: '.$fragment);
        $this->log[]=$query;return new DeliveryStatement($value,$params,$affected);
    }
}
$n=0;function ck(bool $ok):void{global $n;if(!$ok)throw new RuntimeException('Assertion '.($n+1));++$n;}
function reject(callable $f):void{try{$f();throw new LogicException('Expected failure');}catch(InvalidArgumentException){ck(true);}}
$w=str_repeat('a',32);$e=str_repeat('b',32);$rule=str_repeat('c',32);$u=str_repeat('d',32);$rev=str_repeat('e',32);
$o=O::id($w,$e,$rule,0);$scope=[hex2bin($w),hex2bin($e)];$merchant='test-merchant';$now=strtotime('2027-01-01T10:01:00Z');
$f=array_replace(array_fill_keys(array_keys(R::FIELDS),''),['label'=>'Plan','mode'=>'absolute','zone'=>'UTC','fold'=>'reject','local'=>'2027-01-01T10:00:00','frequency'=>'once','interval'=>'1','count'=>'1']);
$before='2026-12-30 10:00:00.000000';
$intent=N::build($w,$e,$o,$u,'remember.due','es');$key=hex2bin($intent['key']);$lease=$intent+['attempt'=>1,'generation'=>1];$fence=[...$scope,$merchant,'sandbox',$key,1,1];$queueScope=[...$scope,$merchant,'sandbox'];$recoveryScope=[$merchant,'sandbox',...$scope];
$factory=fn(DeliveryPdo $db)=>new Q($db,$w,$e,$merchant,'sandbox',true);
$lock=[["lifecycle='PUBLISHED'",'FOR UPDATE'],1,$scope,0,true];$denied=$lock;$denied[1]=false;
$pub=[['SELECT e.lifecycle','event_publications'],['lifecycle'=>'PUBLISHED','visibility'=>'PRIVATE','index_opt_in'=>0,'policy_version'=>'1','revision_id'=>$rev],$scope,0,true];
$rights=[['SELECT MAX(r.expires_at)',"o.state='APPROVED'",'billing_free_grants'],(string)($now+3600),[...$scope,$merchant,'sandbox',$now,$now],0,true];
$live=[$pub,$rights];$expired=$rights;$expired[1]=null;$near=$rights;$near[1]=(string)($now+50);
$candidate=['occurrenceId'=>$o,'recipientId'=>$u,'locale'=>'es'];
$list=[['LEFT JOIN organizer_remember_delivery','c.version=o.consent_version','p.published_at','INTERVAL 850 SECOND','LIMIT 100'],[$candidate],$scope,0,true];
$insert=[['INSERT INTO organizer_remember_delivery',"'PENDING'"],false,[hex2bin($o),$key,$merchant,'sandbox','es'],1,true];
foreach([[[$denied],0],[[$lock,$pub,$expired],0],[[$lock,$pub,$near],0],[[$lock,...$live,$list,$insert],1]] as [$q,$expected]){
    $db=new DeliveryPdo($q,$now);ck($factory($db)->enqueue()===$expected);ck($db->queue===[]&&!$db->active&&end($db->log)==='commit');
}
$claim=[["d.state='PENDING'",'FOR UPDATE','INTERVAL 850 SECOND'],['key'=>$intent['key'],'attempts'=>'0','generation'=>'0' ]+$candidate,$queueScope,0,true];
$take=[["state='LEASED'",'lease_generation=lease_generation+1','INTERVAL 120 SECOND'],false,[$key,$merchant,'sandbox',0,0],1,true];
$db=new DeliveryPdo([$claim,$take],$now);ck($factory($db)->claim()===$lease);ck($db->queue===[]&&!$db->active);
$due=[['LIMIT 1',"d.state='PENDING'",'d.merchant=? AND d.environment=?'],1,$queueScope,0,false];
$db=new DeliveryPdo([$due],$now);ck($factory($db)->hasDue()&&$db->queue===[]);
$due[1]=false;$db=new DeliveryPdo([$due],$now);ck(!$factory($db)->hasDue()&&$db->queue===[]);
$none=$claim;$none[1]=false;$db=new DeliveryPdo([$none],$now);ck($factory($db)->claim()===null&&$db->queue===[]);
$eligible=[["d.state='LEASED'",'INTERVAL 50 SECOND','o.workspace_id=?'],1,$fence,0,false];
$db=new DeliveryPdo([$eligible],$now);ck($factory($db)->eligible($intent['key'],1,1)&&$db->queue===[]);
$eligible[1]=false;$db=new DeliveryPdo([$eligible],$now);ck(!$factory($db)->eligible($intent['key'],1,1)&&$db->queue===[]);
$row=['ruleId'=>$rule,'ordinal'=>'0','ruleVersion'=>'1','plannedAt'=>'2027-01-01 10:00:00.000000','createdAt'=>'2027-01-01 10:00:05.000000','anchorAt'=>null,'rule_json'=>R::encode($f),'ruleCreated'=>$before,'consentEnabled'=>$before,'address'=>'owner@example.invalid'];
$resolve=[['c.version=o.consent_version','c.email_digest=UNHEX(SHA2(u.email_key,256))','c.verified_at=u.email_verified_at','newer.version>r.version','p.published_at','d.lease_until>UTC_TIMESTAMP(6)+INTERVAL 50 SECOND','m.role=','FOR UPDATE'],$row,[...$fence,hex2bin($o),hex2bin($u),'es'],0,true];
$last=[['INTERVAL 850 SECOND','INTERVAL 50 SECOND','FOR UPDATE'],1,$fence,0,true];
$db=new DeliveryPdo([$lock,...$live,$resolve,...$live,$last],$now);ck($factory($db)->resolve($lease)==='owner@example.invalid');ck($db->queue===[]&&!$db->active&&end($db->log)==='commit');
$missing=$resolve;$missing[1]=false;$db=new DeliveryPdo([$lock,...$live,$missing],$now);ck($factory($db)->resolve($lease)===null&&$db->queue===[]);
$lastDenied=$last;$lastDenied[1]=false;$db=new DeliveryPdo([$lock,...$live,$resolve,...$live,$lastDenied],$now);ck($factory($db)->resolve($lease)===null&&$db->queue===[]);
$db=new DeliveryPdo([$lock,...$live,$resolve,$pub,$near],$now);ck($factory($db)->resolve($lease)===null&&$db->queue===[]);
$changed=$resolve;$changed[1]['rule_json']=R::encode(array_replace($f,['local'=>'2027-01-01T10:00:01']));$db=new DeliveryPdo([$lock,...$live,$changed],$now);ck($factory($db)->resolve($lease)===null&&$db->queue===[]);
$rel=array_replace($f,['mode'=>'relative','local'=>'','frequency'=>'','interval'=>'','count'=>'','anchorId'=>'event','offset'=>'-1','unit'=>'days']);
$relative=$resolve;$relative[1]['rule_json']=R::encode($rel);$relative[1]['anchorAt']='2027-01-02T10:00:00Z';
$anchor=[['organizer_event_timing_revisions','created_at','FOR UPDATE'],['utc'=>'2027-01-02T10:00:00Z','changedAt'=>$before,'zone'=>'UTC'],$scope,0,true];
$db=new DeliveryPdo([$lock,...$live,$relative,$anchor,...$live,$last],$now);ck($factory($db)->resolve($lease)==='owner@example.invalid'&&$db->queue===[]);
$anchor[1]['changedAt']='2027-01-01 10:00:00.000001';$db=new DeliveryPdo([$lock,...$live,$relative,$anchor],$now);ck($factory($db)->resolve($lease)===null&&$db->queue===[]);
foreach(['workspaceId'=>str_repeat('f',32),'kind'=>'wish.received','key'=>str_repeat('f',64),'generation'=>0,'attempt'=>7] as $k=>$v){$db=new DeliveryPdo([],$now);reject(fn()=>$factory($db)->resolve(array_replace($lease,[$k=>$v])));ck($db->log===[]);}
foreach(['accepted'=>['SENT',null],'transient_failure'=>['PENDING',60],'uncertain'=>['AMBIGUOUS',null],'permanent_failure'=>['FAILED',null],'suppressed'=>['SUPPRESSED',null]] as $outcome=>$state){
    $complete=[["d.state='LEASED'",'d.lease_until>UTC_TIMESTAMP(6)','o.workspace_id=?'],false,[...$state,...$fence],1,false];
    $db=new DeliveryPdo([$complete],$now);ck($factory($db)->complete($intent['key'],1,1,$outcome)&&$db->queue===[]);
}
$complete[3]=0;$db=new DeliveryPdo([$complete],$now);ck(!$factory($db)->complete($intent['key'],1,1,'suppressed')&&$db->queue===[]);
$quarantine=[["state='AMBIGUOUS'","state='LEASED'",'LIMIT 100'],false,$recoveryScope,2,false];$suppress=[["state='SUPPRESSED'","state='PENDING'",'INTERVAL 850 SECOND','LIMIT 100'],false,$recoveryScope,3,false];
$obsolete=[["state='SUPPRESSED'","state='PENDING'",'c.version=o.consent_version','r.version>o.rule_version','merchant=?','LIMIT 100'],false,$recoveryScope,4,false];
$db=new DeliveryPdo([$quarantine,$suppress,$obsolete],$now);$q=$factory($db);ck($q->quarantineExpired()===2&&$q->expiredPending()===3&&$q->obsoletePending()===4&&$db->queue===[]);
foreach ([[[$claim,$take],false], [[$claim,array_replace($take,[3=>0])],true]] as [$q,$commit]){
    $db=new DeliveryPdo($q,$now,$commit);try{$factory($db)->claim();throw new LogicException('Expected failure');}catch(RuntimeException $ex){ck($ex->getMessage()==='Remember lease not confirmed'&&end($db->log)==='rollback');}
}
$blockedFactory=fn(DeliveryPdo $db)=>new Q($db,$w,$e,$merchant,'sandbox',true,true);
$blockedList=$list;$blockedList[0][]='organizer_mail_suppression';$blockedList[0][]='b.changed_at>=o.planned_at';$blockedList[1]=[];
$db=new DeliveryPdo([$lock,...$live,$blockedList],$now);ck($blockedFactory($db)->enqueue()===0&&$db->queue===[]);
$blockedResolve=$resolve;$blockedResolve[0][]='organizer_mail_suppression';$blockedResolve[0][]='b.changed_at>=o.planned_at';$blockedResolve[1]=false;
$db=new DeliveryPdo([$lock,...$live,$blockedResolve],$now);ck($blockedFactory($db)->resolve($lease)===null&&$db->queue===[]);
$blockedResolve[1]=$row;$db=new DeliveryPdo([$lock,...$live,$blockedResolve,...$live,$last],$now);ck($blockedFactory($db)->resolve($lease)==='owner@example.invalid'&&$db->queue===[]);
// Canonical legacy rule cannot resolve a destination; malformed storage remains an error.
$legacy=$resolve;$legacy[1]['rule_json']=json_encode(array_replace($f,['zone'=>'Asia/Tokyo','local'=>'2000-01-01T00:00:00']),JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
$db=new DeliveryPdo([$lock,...$live,$legacy],$now);
ck($factory($db)->resolve($lease)===null&&$db->queue===[]&&!$db->active&&end($db->log)==='commit');
$corrupt=$legacy;$corrupt[1]['rule_json']=' '.$legacy[1]['rule_json'];
$db=new DeliveryPdo([$lock,...$live,$corrupt],$now);
try{$factory($db)->resolve($lease);throw new LogicException('Expected rejection');}
catch(RuntimeException $ex){ck($ex->getMessage()==='Remember destination unavailable'&&end($db->log)==='rollback');}
echo "$n Remember delivery queue scripted PDO checks passed\n";
