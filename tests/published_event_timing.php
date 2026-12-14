<?php
declare(strict_types=1);
foreach(['PriceQuote','PaymentReconciliation','PdoPublicationEntitlements'] as $file) require __DIR__.'/../src/Billing/'.$file.'.php';
foreach(['Policy','PdoPublicationSnapshot','PdoGuestAccess'] as $file) require __DIR__.'/../src/Publication/'.$file.'.php';
use Celebritte\Publication\{Policy,GuestGrant,Visibility,PdoPublicationSnapshot,PdoGuestAccess};
require __DIR__.'/../src/Identity/Credentials.php';
use Celebritte\Billing\PdoPublicationEntitlements;
final class SnapshotStatement extends PDOStatement {
    public function __construct(private mixed $value,private array $params=[],private int $affected=0){}
    public function execute(?array $params=null):bool {foreach($this->params as $i=>$v){if($v==='RANDOM16'||$v==='RANDOM32'){if(!is_string($params[$i])||strlen($params[$i])!==(int)substr($v,6))throw new RuntimeException('Invalid random bytes');$this->params[$i]=$params[$i];}}if($params!==$this->params)throw new RuntimeException('Parameters differ');return true;}
    public function fetchColumn(int $column=0):mixed{return $this->value;}
    public function fetch(int $mode=PDO::FETCH_DEFAULT,int $cursorOrientation=PDO::FETCH_ORI_NEXT,int $cursorOffset=0):mixed{return $this->value;}
    public function fetchAll(int $mode=PDO::FETCH_DEFAULT,mixed ...$args):array{return $this->value;}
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
$w=str_repeat('a',32);$e=str_repeat('b',32);$revision=str_repeat('c',32);$inv=str_repeat('d',32);$id=str_repeat('e',32);$token=str_repeat('f',64);$digest=str_repeat('x',32);[$wb,$eb,$ib,$gb]=array_map(hex2bin(...),[$w,$e,$inv,$id]);$now=1800000000;$v=9007199254740993;$tokenHash=hash('sha256',$token,true);
$auto=[['@@autocommit'],1,[],0];$owner=[['JOIN sessions',"m.role='OWNER'",'FOR UPDATE'],$eb,[$wb,$eb,$digest],0];$lock=[['SELECT id FROM events','FOR UPDATE'],$eb,[$wb,$eb],0];
$row=['lifecycle'=>'PUBLISHED','visibility'=>'INVITE_ONLY','index_opt_in'=>'0','policy_version'=>(string)$v,'revision_id'=>$revision];$event=[['FROM events e','LEFT JOIN event_publications'],$row,[$wb,$eb],0];$clock=[['UNIX_TIMESTAMP()'],$now,[],0];$rights=[['MAX(r.expires_at)','r.revoked_at IS NULL'],(string)($now+3600),[$wb,$eb,'merchant','sandbox',$now,$now],0];$invite=[['organizer_invitations','FOR UPDATE'],$ib,[$wb,$eb,$ib],0];$count=[['COUNT(*) FROM event_guest_grants'],0,[$wb,$eb],0];
foreach(['RememberPlanner','EventTiming','PdoEventTiming'] as $file) require __DIR__.'/../src/Event/'.$file.'.php';
require __DIR__.'/../src/Publication/PdoPublishedTiming.php';
use Celebritte\Publication\PdoPublishedTiming;
$store=fn(SnapshotPdo $db)=>new PdoPublishedTiming($db,'merchant','sandbox');
$set=fn(SnapshotPdo $db,int $share=0,?int $time=1,?string $rev=null)=>$store($db)->set($digest,$w,$e,$v,$rev??$revision,$share,$time);
$prefix=[$auto,$owner,$event,$clock,$rights];
$none=[['FROM event_published_timing','FOR UPDATE'],false,[$wb,$eb],0];
$fields=['start'=>'2027-06-15T21:30:00Z','end'=>'2027-06-16T01:00:00Z','zone'=>'America/Argentina/Buenos_Aires'];
$latest=[['FROM organizer_event_timing_revisions','ORDER BY version DESC'],['version'=>'1']+$fields,[$wb,$eb],0];
$insert=[['INSERT INTO event_published_timing'],false,[$wb,$eb,1,$v,hex2bin($revision),1,$now],1];
$db=new SnapshotPdo([...$prefix,$none,$latest,$owner,$clock,$insert]);ck($set($db)===['result'=>'SHARED','shareVersion'=>'1']&&!$db->steps&&!$db->active);
$selected=$none;$selected[1]=['version'=>'1','policy_version'=>(string)$v,'revision_id'=>$revision,'timing_version'=>'1'];
$db=new SnapshotPdo([...$prefix,$selected]);ck($set($db)['result']==='CONFLICT'&&!$db->steps);
$db=new SnapshotPdo([...$prefix,$selected,$latest,$owner,$clock]);ck($set($db,1)['result']==='UNCHANGED'&&!$db->steps);
$new=$latest;$new[1]['version']='2';$new[1]['end']='2027-06-16T02:00:00Z';
$db=new SnapshotPdo([...$prefix,$selected,$new]);ck($set($db,1,1)['result']==='CONFLICT'&&!$db->steps);
$update=[['UPDATE event_published_timing','AND version=?'],false,[2,$v,hex2bin($revision),2,$now,$wb,$eb,1],1];
$db=new SnapshotPdo([...$prefix,$selected,$new,$owner,$clock,$update]);ck($set($db,1,2)['shareVersion']==='2'&&!$db->steps);
$withdraw=$update;$withdraw[2]=[2,null,null,null,$now,$wb,$eb,1];
$expired=$rights;$expired[1]=null;
$db=new SnapshotPdo([$auto,$owner,$event,$clock,$expired,$selected,$owner,$clock,$withdraw]);ck($set($db,1,null)['result']==='WITHDRAWN'&&!$db->steps);
$db=new SnapshotPdo([$auto,$owner,$event,$clock,$expired,$selected]);ck($set($db,1)['result']==='RIGHT_REQUIRED'&&!$db->steps);
$other=$owner;$other[1]=false;$db=new SnapshotPdo([$auto,$other]);ck($set($db)['result']==='DENIED'&&!$db->steps);
$late=$clock;$late[1]=$now+3600;$db=new SnapshotPdo([...$prefix,$none,$latest,$owner,$late]);ck($set($db)['result']==='RIGHT_REQUIRED'&&!$db->steps);
$state=new \Celebritte\Publication\EventState($e,\Celebritte\Publication\Lifecycle::Published,Visibility::InviteOnly,true,true,false,false,$v);
$snapshot=['event'=>$state,'revisionId'=>$revision,'activeUntil'=>$now+3600,'asOf'=>$now];
$shared=[['FROM event_published_timing s','JOIN organizer_event_timing_revisions','s.policy_version=?','s.revision_id=?'],['version'=>'1','changed_at'=>(string)$now,'timing_version'=>'1']+$fields,[$wb,$eb,$v,hex2bin($revision)],0];
$db=new SnapshotPdo([$shared]);$db->active=true;ck($store($db)->readWithin($w,$e,$snapshot)===$fields+['sequence'=>1,'updatedAt'=>$now]&&!$db->steps&&$db->active);
$notShared=$shared;$notShared[1]=false;$db=new SnapshotPdo([$notShared]);$db->active=true;ck($store($db)->readWithin($w,$e,$snapshot)===null&&!$db->steps);
$db=new SnapshotPdo([...$prefix,$selected,$new,$shared,$owner,$clock]);$out=$store($db)->view($digest,$w,$e);ck($out['status']==='ACTIVE'&&$out['shared']===$fields&&$out['current']['fields']['end']===$new[1]['end']&&$out['canShare']&&!$db->steps);
$db=new SnapshotPdo([...$prefix,$selected,$new,$notShared,$owner,$clock]);$out=$store($db)->view($digest,$w,$e);ck($out['status']==='STALE'&&$out['shared']===null&&$out['canShare']&&!$db->steps);
$db=new SnapshotPdo([...$prefix,$none,$latest,$owner,$clock,$insert],false);try{$set($db);throw new LogicException('Expected failure');}catch(RuntimeException $ex){ck(end($db->log)==='rollback'&&!$db->steps);}
$ceiling=PdoPublishedTiming::MAX_VERSION-1;
$last=$selected;$last[1]['version']=(string)$ceiling;
$lastShared=$shared;$lastShared[1]['version']=(string)$ceiling;
$db=new SnapshotPdo([...$prefix,$last,$new,$lastShared,$owner,$clock]);$out=$store($db)->view($digest,$w,$e);ck(!$out['canShare']&&$out['status']==='ACTIVE'&&!$db->steps);
$db=new SnapshotPdo([...$prefix,$last,$new,$owner,$clock]);ck($set($db,$ceiling,2)['result']==='LIMIT'&&!$db->steps);
$final=$withdraw;$final[2]=[PdoPublishedTiming::MAX_VERSION,null,null,null,$now,$wb,$eb,$ceiling];
$db=new SnapshotPdo([...$prefix,$last,$owner,$clock,$final]);ck($set($db,$ceiling,null)===['result'=>'WITHDRAWN','shareVersion'=>(string)PdoPublishedTiming::MAX_VERSION]&&!$db->steps);
echo "$n published timing persistence checks passed (PDO statements simulated)\n";
