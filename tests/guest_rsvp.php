<?php
declare(strict_types=1);
foreach(['PriceQuote','PaymentReconciliation','PdoPublicationEntitlements'] as $file) require __DIR__.'/../src/Billing/'.$file.'.php';
foreach(['Policy','PdoPublicationSnapshot'] as $file) require __DIR__.'/../src/Publication/'.$file.'.php';
use Celebritte\Publication\{Policy,GuestGrant,Visibility,PdoPublicationSnapshot};
use Celebritte\Billing\PdoPublicationEntitlements;
use Celebritte\Event\PdoGuestRsvp;
foreach(['Identity/Credentials','Event/NotificationIntent','Event/PdoGuestRsvp'] as $file)require __DIR__.'/../src/'.$file.'.php';
final class SnapshotStatement extends PDOStatement {
    public function __construct(private mixed $value,private array $params=[],private int $affected=0){}
    public function execute(?array $params=null):bool {foreach($this->params as $i=>$v){if($v==='RANDOM16'||$v==='RANDOM32'){if(!is_string($params[$i])||strlen($params[$i])!==(int)substr($v,6))throw new RuntimeException('Invalid random bytes');$this->params[$i]=$params[$i];}}if($params!==$this->params)throw new RuntimeException('Parameters differ');return true;}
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
$w=str_repeat('a',32);$e=str_repeat('b',32);$rev=str_repeat('c',32);$id=str_repeat('d',32);$u=str_repeat('e',32);$token=str_repeat('f',64);$now=1800000000;$v=9007199254740993;
[$wb,$eb,$ib,$ub]=array_map(hex2bin(...),[$w,$e,$id,$u]);$digest=hash('sha256',$token,true);
$auto=[['@@autocommit'],1,[],0];$owner=[['FROM events e',"m.role='OWNER'",'u.email_verified_at IS NOT NULL','FOR UPDATE'],['owner_id'=>$u,'locale'=>'es'],[$wb,$eb],0];
$event=[['FROM events e','LEFT JOIN event_publications'],['lifecycle'=>'PUBLISHED','visibility'=>'INVITE_ONLY','index_opt_in'=>'0','policy_version'=>(string)$v,'revision_id'=>$rev],[$wb,$eb],0];$clock=[['UNIX_TIMESTAMP()'],$now,[],0];$rights=[['MAX(r.expires_at)'],(string)($now+3600),[$wb,$eb,'merchant','sandbox',$now,$now],0];
$inv=[['event_guest_grants g JOIN organizer_invitations i','i.workspace_id=g.workspace_id','i.event_id=g.event_id','g.session_digest=?',"g.scope='INVITE_ONLY'",'g.policy_version=?','g.redeemed_at IS NOT NULL','g.revoked_at IS NULL','g.expires_at>?','g.session_expires_at>?','FOR UPDATE'],['id'=>$ib,'capacity'=>'4','confirmed'=>'0','status'=>'pending','version'=>(string)$v,'grant_until'=>(string)($now+300)],[$wb,$eb,$digest,$v,$now,$now],0];
$base=[$auto,$owner,$event,$clock,$rights,$inv];$store=fn(SnapshotPdo $db)=>new PdoGuestRsvp($db,'merchant','sandbox');$read=fn(SnapshotPdo $db,?string $t=null)=>$store($db)->read($w,$e,$t??$token);$update=fn(SnapshotPdo $db,?int $version=null,string $status='confirmed',int $confirmed=3)=>$store($db)->update($w,$e,$token,$version??$v,$status,$confirmed);
$db=new SnapshotPdo([...$base,$clock]);ck($read($db)===['capacity'=>4,'confirmed'=>0,'status'=>'pending','version'=>(string)$v]&&!$db->steps&&!$db->active&&end($db->log)==='commit');
$write=[['UPDATE organizer_invitations','version=version+1','workspace_id=? AND event_id=? AND id=? AND version=?'],false,['confirmed',3,$wb,$eb,$ib,$v],1];$intent=[['INSERT INTO organizer_outbox','PENDING'],false,['RANDOM32',$wb,$eb,'RANDOM16',$ub,'rsvp.confirmed','es'],1];
$db=new SnapshotPdo([...$base,$write,$intent,$clock]);ck($update($db)===['result'=>'UPDATED']&&!$db->steps&&!$db->active&&end($db->log)==='commit');
$db=new SnapshotPdo([...$base,$clock]);ck($update($db,$v-1)===['result'=>'CONFLICT']&&!$db->steps);$db=new SnapshotPdo([...$base,$clock]);ck($update($db,$v,'confirmed',5)===['result'=>'INVALID_CAPACITY']&&!$db->steps);$db=new SnapshotPdo([...$base,$clock]);ck($update($db,$v,'pending',0)===['result'=>'UNCHANGED']&&!$db->steps);
$confirmed=$inv;$confirmed[1]['confirmed']='3';$confirmed[1]['status']='confirmed';$decline=$write;$decline[2][0]='declined';$decline[2][1]=0;$changed=$intent;$changed[2][5]='rsvp.changed';$db=new SnapshotPdo([$auto,$owner,$event,$clock,$rights,$confirmed,$decline,$changed,$clock]);ck($update($db,$v,'declined',0)===['result'=>'UPDATED']&&!$db->steps);
$missing=$owner;$missing[1]=false;$noEvent=$event;$noEvent[1]=false;$private=$event;$private[1]['visibility']='PRIVATE';$public=$event;$public[1]['visibility']='PUBLIC';$expired=$rights;$expired[1]=null;$absent=$inv;$absent[1]=false;
foreach([[$auto,$missing],[$auto,$owner,$noEvent],[$auto,$owner,$private,$clock,$rights],[$auto,$owner,$public,$clock,$rights],[$auto,$owner,$event,$clock,$expired],[$auto,$owner,$event,$clock,$rights,$absent]] as $steps){foreach([$read,$update] as $op){$db=new SnapshotPdo($steps);ck($op($db)===null&&!$db->steps&&!$db->active&&end($db->log)==='commit');}}
$db=new SnapshotPdo([]);ck($read($db,'bad')===null&&$db->log===[]);
foreach([[0,'confirmed',3],[999999999999999999,'confirmed',3],[$v,'confirmed',0],[$v,'declined',1],[$v,'bad',0]] as [$version,$status,$count]){$db=new SnapshotPdo([]);try{$update($db,$version,$status,$count);throw new LogicException('Expected failure');}catch(InvalidArgumentException){ck($db->log===[]);}}
$badWrite=$write;$badWrite[3]=0;$badIntent=$intent;$badIntent[3]=0;$badRow=$inv;$badRow[1]['capacity']='0';foreach([[[$auto,$owner,$event,$clock,$rights,$badRow],true],[[...$base,$badWrite],true],[[...$base,$write,$badIntent],true],[[...$base,$write,$intent,$clock],false]] as [$steps,$ok]){$db=new SnapshotPdo($steps,$ok);try{$update($db);throw new LogicException('Expected failure');}catch(RuntimeException $ex){ck($ex->getMessage()==='Guest RSVP not confirmed; reload before retry'&&end($db->log)==='rollback'&&!$db->active&&!$db->steps);}}
$late=$clock;$late[1]=$now+300;
$db=new SnapshotPdo([...$base,$late]);ck($read($db)===null&&!$db->steps&&!$db->active&&end($db->log)==='rollback');
$db=new SnapshotPdo([...$base,$write,$intent,$late]);ck($update($db)===null&&!$db->steps&&!$db->active&&end($db->log)==='rollback');
$earlyRight=$rights;$earlyRight[1]=(string)($now+1);$lateRight=$clock;$lateRight[1]=$now+1;
$db=new SnapshotPdo([$auto,$owner,$event,$clock,$earlyRight,$inv,$lateRight]);ck($read($db)===null&&!$db->steps&&end($db->log)==='rollback');
$regressed=$clock;$regressed[1]=$now-1;
$db=new SnapshotPdo([...$base,$regressed]);try{$read($db);throw new LogicException('Expected failure');}catch(RuntimeException $ex){ck($ex->getMessage()==='Guest RSVP not confirmed; reload before retry'&&end($db->log)==='rollback'&&!$db->steps);}
echo "$n guest RSVP checks passed\n";
