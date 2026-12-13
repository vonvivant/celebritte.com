<?php
declare(strict_types=1);
foreach(['PriceQuote','PaymentReconciliation','PdoPublicationEntitlements'] as $file) require __DIR__.'/../src/Billing/'.$file.'.php';
foreach(['Policy','PdoPublicationSnapshot'] as $file) require __DIR__.'/../src/Publication/'.$file.'.php';
use Celebritte\Publication\{Policy,GuestGrant,Visibility,PdoPublicationSnapshot};
use Celebritte\Billing\PdoPublicationEntitlements;
final class SnapshotStatement extends PDOStatement {
    public function __construct(private mixed $value,private array $params=[],private int $affected=0){}
    public function execute(?array $params=null):bool {if($params!==$this->params)throw new RuntimeException('Parameters differ');return true;}
    public function fetchColumn(int $column=0):mixed{return $this->value;}
    public function fetch(int $mode=PDO::FETCH_DEFAULT,int $cursorOrientation=PDO::FETCH_ORI_NEXT,int $cursorOffset=0):mixed{return $this->value;}
    public function rowCount():int{return $this->affected;}
}
final class SnapshotPdo extends PDO {
    public bool $active=false;public array $log=[];
    public function __construct(public array $steps,private bool $commitOk=true){}
    public function getAttribute(int $attribute):mixed{return match($attribute){PDO::ATTR_DRIVER_NAME=>'mysql',PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,default=>false};}
    public function inTransaction():bool{return $this->active;}
    public function beginTransaction():bool{$this->active=true;$this->log[]='begin';return true;}
    public function commit():bool{$this->log[]='commit';if(!$this->commitOk)return false;$this->active=false;return true;}
    public function rollBack():bool{$this->active=false;$this->log[]='rollback';return true;}
    private function step(string $sql):PDOStatement{$this->log[]=$sql;if(!$this->steps)throw new RuntimeException('Unexpected SQL');[$fragments,$value,$params,$affected]=array_shift($this->steps);foreach($fragments as $frag)if(!str_contains($sql,$frag))throw new RuntimeException('SQL mismatch');return new SnapshotStatement($value,$params,$affected);}
    public function query(string $query,?int $fetchMode=null,mixed ...$args):PDOStatement|false{return $this->step($query);}
    public function exec(string $statement):int|false{$this->step($statement);return 0;}
    public function prepare(string $query,array $options=[]):PDOStatement|false{if(!$this->active)throw new RuntimeException('Missing transaction');return $this->step($query);}
}
$n=0;function ck(bool $ok):void{global $n;if(!$ok)throw new RuntimeException('Assertion '.($n+1));++$n;}
$w=str_repeat('a',32);$e=str_repeat('b',32);$revision=str_repeat('c',32);[$wb,$eb]=array_map(hex2bin(...),[$w,$e]);$now=1800000000;
$auto=[['@@autocommit'],1,[],0];$isolation=[['SET TRANSACTION ISOLATION LEVEL REPEATABLE READ, READ ONLY'],null,[],0];
$row=['lifecycle'=>'PUBLISHED','visibility'=>'PUBLIC','index_opt_in'=>'1','policy_version'=>'9007199254740993','revision_id'=>$revision];
$event=[['FROM events e','m.role=\'OWNER\'','u.email_verified_at IS NOT NULL','LEFT JOIN event_publications','r.workspace_id=p.workspace_id'],$row,[$wb,$eb],0];
$clock=[['UNIX_TIMESTAMP()'],$now,[],0];$rights=[['MAX(r.expires_at)','o.workspace_id=r.workspace_id','r.revoked_at IS NULL','r.granted_at<=?','r.expires_at>?',"o.state='APPROVED'","o.state='FREE_GRANTED'","b.observed_status='approved'",'b.refunded_minor=0','g.owner_user_id=o.owner_user_id'],(string)($now+3600),[$wb,$eb,'merchant','sandbox',$now,$now],0];
$invoke=fn(SnapshotPdo $db,bool $index=true)=>(new PdoPublicationSnapshot($db,'merchant','sandbox',$index))->read($w,$e);
$db=new SnapshotPdo([$auto,$isolation,$event,$clock,$rights]);$s=$invoke($db);ck($s['activeUntil']===$now+3600&&$s['asOf']===$now&&$s['revisionId']===$revision&&$s['event']->policyVersion===9007199254740993);ck(Policy::isLive($s['event'])&&Policy::mayIndex($s['event']));ck(!$db->steps&&!$db->active&&end($db->log)==='commit');
$db=new SnapshotPdo([$auto,$isolation,$event,$clock,$rights]);$s=$invoke($db,false);ck(Policy::isLive($s['event'])&&!Policy::mayIndex($s['event']));
$none=$rights;$none[1]=null;$db=new SnapshotPdo([$auto,$isolation,$event,$clock,$none]);$s=$invoke($db);ck($s['activeUntil']===null&&!Policy::isLive($s['event']));
$unpublished=$event;$unpublished[1]['revision_id']=null;$db=new SnapshotPdo([$auto,$isolation,$unpublished,$clock,$rights]);$s=$invoke($db);ck($s['revisionId']===null&&!Policy::isLive($s['event']));
$draft=$event;$draft[1]['lifecycle']='DRAFT';$db=new SnapshotPdo([$auto,$isolation,$draft,$clock,$rights]);ck(!Policy::isLive($invoke($db)['event']));
$private=$event;$private[1]['visibility']='PRIVATE';$db=new SnapshotPdo([$auto,$isolation,$private,$clock,$rights]);$s=$invoke($db);$dt=new DateTimeImmutable('@'.$now);ck(!Policy::guestMayRead($s['event'],$dt)&&!Policy::mayIndex($s['event']));ck(Policy::guestMayRead($s['event'],$dt,new GuestGrant($e,Visibility::Private,new DateTimeImmutable('@'.($now+3600)),false,9007199254740993)));ck(!Policy::guestMayRead($s['event'],$dt,new GuestGrant($e,Visibility::Private,new DateTimeImmutable('@'.($now+3600)),false,9007199254740992)));
$denied=$event;$denied[1]=false;$db=new SnapshotPdo([$auto,$isolation,$denied]);ck($invoke($db)===null&&!$db->steps);
foreach([false,'abc',(string)$now,(string)($now-1),'253402300800',0,1.5] as $invalid){$bad=$rights;$bad[1]=$invalid;$db=new SnapshotPdo([$auto,$isolation,$event,$clock,$bad]);try{$invoke($db);throw new LogicException('Expected rejection');}catch(RuntimeException $ex){ck($ex->getMessage()==='Publication snapshot unavailable'&&end($db->log)==='rollback'&&!$db->steps);}}
foreach(['policy_version'=>'0','revision_id'=>'bad','index_opt_in'=>'2','lifecycle'=>'OTHER'] as $key=>$invalid){$bad=$event;$bad[1][$key]=$invalid;$db=new SnapshotPdo([$auto,$isolation,$bad,$clock]);try{$invoke($db);throw new LogicException('Expected rejection');}catch(RuntimeException $ex){ck(end($db->log)==='rollback'&&!$db->steps);}}
$db=new SnapshotPdo([$auto,$isolation,$event,$clock,$rights],false);try{$invoke($db);throw new LogicException('Expected failure');}catch(RuntimeException){ck(end($db->log)==='rollback'&&!$db->steps);}
$db=new SnapshotPdo([]);try{(new PdoPublicationEntitlements($db,'merchant','sandbox'))->activeUntil($w,$e,$now);throw new RuntimeException('Expected rejection');}catch(LogicException){ck($db->log===[]);}
$prod=$rights;$prod[2][3]='production';$db=new SnapshotPdo([$prod]);$db->active=true;ck((new PdoPublicationEntitlements($db,'merchant','production'))->activeUntil($w,$e,$now)===$now+3600&&$db->active&&!$db->steps);
echo "$n publication snapshot checks passed\n";
