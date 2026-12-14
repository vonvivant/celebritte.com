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
require __DIR__.'/../src/Event/PdoGuestInvitationDelivery.php';
use Celebritte\Event\PdoGuestInvitationDelivery;
$store=fn(SnapshotPdo $db)=>new PdoGuestInvitationDelivery($db,'merchant','sandbox');
$claim=str_repeat('9',32);$cb=hex2bin($claim);
$grant=[['FROM event_guest_grants','token_digest=?','redeemed_at IS NULL','revoked_at IS NULL','FOR UPDATE'],['scope'=>'INVITE_ONLY','policy_version'=>(string)$v,'expires_at'=>(string)($now+1800)],[$wb,$eb,$gb,$tokenHash],0];
$base=[$auto,$owner,$event,$clock,$rights,$grant];
$absent=[['SELECT claim_id','guest_invitation_mail_attempts'],false,[$wb,$eb,$gb],0];
$budget=[['COUNT(*) AS total','SUM(reserved_at>=?)'],['total'=>'1','recent'=>'0'],[$now-86400,$wb,$eb],0];
$insert=[['INSERT INTO guest_invitation_mail_attempts',"'RESERVED'"],false,[$wb,$eb,$gb,'RANDOM16',$now],1];
$reserve=fn(SnapshotPdo $db)=>$store($db)->reserve($digest,$w,$e,$id,$tokenHash);
$db=new SnapshotPdo([...$base,$absent,$clock,$budget,$owner,$clock,$insert]);ck(preg_match('/\A[0-9a-f]{32}\z/D',$reserve($db))===1&&!$db->steps&&!$db->active);
$present=$absent;$present[1]=$cb;$db=new SnapshotPdo([...$base,$present]);ck($reserve($db)===null&&!$db->steps);
$cap=$budget;$cap[1]['recent']='20';$db=new SnapshotPdo([...$base,$absent,$clock,$cap]);ck($reserve($db)===null&&!$db->steps);
$badGrant=$grant;$badGrant[1]['policy_version']='1';$db=new SnapshotPdo([$auto,$owner,$event,$clock,$rights,$badGrant]);ck($reserve($db)===null&&!$db->steps);
$late=$clock;$late[1]=$now+1740;$db=new SnapshotPdo([...$base,$absent,$clock,$budget,$owner,$late]);ck($reserve($db)===null&&!$db->steps);
$attempt=[['SELECT reserved_at','claim_id=?', "status='RESERVED'"],(string)$now,[$wb,$eb,$gb,$cb],0];
$eligible=fn(SnapshotPdo $db)=>$store($db)->eligible($digest,$w,$e,$id,$tokenHash,$claim);
$db=new SnapshotPdo([...$base,$attempt,$owner,$clock]);ck($eligible($db)&&!$db->steps);
$late=$clock;$late[1]=$now+60;$db=new SnapshotPdo([...$base,$attempt,$owner,$late]);ck(!$eligible($db)&&!$db->steps);
$missing=$attempt;$missing[1]=false;$db=new SnapshotPdo([...$base,$missing]);ck(!$eligible($db)&&!$db->steps);
$update=[['UPDATE guest_invitation_mail_attempts',"status='RESERVED'",'claim_id=?'],false,['SMTP_ACCEPTED',$wb,$eb,$gb,$cb],1];
$db=new SnapshotPdo([$auto,$update]);ck($store($db)->complete($w,$e,$id,$claim,'SMTP_ACCEPTED')&&!$db->steps);
$update[3]=0;$db=new SnapshotPdo([$auto,$update]);ck(!$store($db)->complete($w,$e,$id,$claim,'SMTP_ACCEPTED')&&!$db->steps);
$list=[['SELECT LOWER(HEX(grant_id))','LIMIT 10001'],[['grant_id'=>$id,'status'=>'RESERVED','reserved_at'=>(string)$now,'finished_at'=>null]],[$wb,$eb],0];
$db=new SnapshotPdo([$auto,$owner,$list,$owner]);$out=$store($db)->history($digest,$w,$e);ck($out===[['id'=>$id,'status'=>'RESERVED','reservedAt'=>$now,'finishedAt'=>null]]&&!$db->steps);
$denied=$owner;$denied[1]=false;$db=new SnapshotPdo([$auto,$denied]);ck($store($db)->history($digest,$w,$e)===null&&!$db->steps);
$recover=fn(SnapshotPdo $db)=>$store($db)->markUncertain($digest,$w,$e,$id,$now);
$record=[['SELECT status,reserved_at,finished_at','FOR UPDATE'],['status'=>'RESERVED','reserved_at'=>(string)$now,'finished_at'=>null],[$wb,$eb,$gb],0];
$expired=$clock;$expired[1]=$now+900;
$mark=[['UPDATE guest_invitation_mail_attempts',"status='UNCERTAIN'","status='RESERVED'",'reserved_at=?'],false,[$now+900,$wb,$eb,$gb,$now],1];
$db=new SnapshotPdo([$auto,$owner,$record,$owner,$expired,$mark]);ck($recover($db)==='UNCERTAIN'&&!$db->steps);
$early=$expired;$early[1]--; $db=new SnapshotPdo([$auto,$owner,$record,$owner,$early]);ck($recover($db)==='CONFLICT'&&!$db->steps);
$db=new SnapshotPdo([$auto,$denied]);ck($recover($db)==='DENIED'&&!$db->steps);
$wrong=$record;$wrong[1]['reserved_at']=(string)($now-1);$db=new SnapshotPdo([$auto,$owner,$wrong]);ck($recover($db)==='CONFLICT'&&!$db->steps);
$closed=$record;$closed[1]['status']='SMTP_ACCEPTED';$closed[1]['finished_at']=(string)($now+2);$db=new SnapshotPdo([$auto,$owner,$closed]);ck($recover($db)==='CONFLICT'&&!$db->steps);
$closed[1]['status']='UNCERTAIN';$db=new SnapshotPdo([$auto,$owner,$closed]);ck($recover($db)==='UNCHANGED'&&!$db->steps);
$db=new SnapshotPdo([$auto,$owner,$record,$denied]);ck($recover($db)==='DENIED'&&!$db->steps);
$db=new SnapshotPdo([$auto,$owner,$record,$owner,$expired,$mark],false);try{$recover($db);throw new LogicException('Expected failure');}catch(RuntimeException){ck(end($db->log)==='rollback'&&!$db->steps);}
echo "$n invitation mail persistence checks passed (PDO statements simulated)\n";
