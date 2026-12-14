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
    public function prepare(string $query,array $options=[]):PDOStatement|false{return $this->step($query);}
}
$n=0;function ck(bool $ok):void{global $n;if(!$ok)throw new RuntimeException('Assertion '.($n+1));++$n;}
$w=str_repeat('a',32);$e=str_repeat('b',32);$revision=str_repeat('c',32);$inv=str_repeat('d',32);$id=str_repeat('e',32);$token=str_repeat('f',64);$digest=str_repeat('x',32);[$wb,$eb,$ib,$gb]=array_map(hex2bin(...),[$w,$e,$inv,$id]);$now=1800000000;$v=9007199254740993;$tokenHash=hash('sha256',$token,true);
$auto=[['@@autocommit'],1,[],0];$owner=[['JOIN sessions',"m.role='OWNER'",'FOR UPDATE'],$eb,[$wb,$eb,$digest],0];$lock=[['SELECT id FROM events','FOR UPDATE'],$eb,[$wb,$eb],0];
$row=['lifecycle'=>'PUBLISHED','visibility'=>'INVITE_ONLY','index_opt_in'=>'0','policy_version'=>(string)$v,'revision_id'=>$revision];$event=[['FROM events e','LEFT JOIN event_publications'],$row,[$wb,$eb],0];$clock=[['UNIX_TIMESTAMP()'],$now,[],0];$rights=[['MAX(r.expires_at)','r.revoked_at IS NULL'],(string)($now+3600),[$wb,$eb,'merchant','sandbox',$now,$now],0];$invite=[['organizer_invitations','FOR UPDATE'],$ib,[$wb,$eb,$ib],0];$count=[['COUNT(*) FROM event_guest_grants'],0,[$wb,$eb],0];
require __DIR__.'/../src/Event/PdoInvitationRecipientConsent.php';
use Celebritte\Event\PdoInvitationRecipientConsent as Consent;
$store=fn(SnapshotPdo $db)=>new Consent($db,'merchant','sandbox');
$recipient=str_repeat('7',16);$address='guest@example.invalid';$emailDigest=hash('sha256',$address,true);$verified='2026-01-01 00:00:00.000000';
$user=[['FROM sessions s JOIN users u','u.email_verified_at IS NOT NULL','FOR UPDATE'],['id'=>$recipient,'email_key'=>$address,'verified_at'=>$verified],[$digest],0];
$none=[['FROM guest_invitation_recipient_consent','recipient_id=?','FOR UPDATE'],false,[$wb,$eb,$recipient],0];
$grant=[['FROM event_guest_grants','token_digest=?','redeemed_at IS NULL','revoked_at IS NULL'],['scope'=>'INVITE_ONLY','policy_version'=>(string)$v,'expires_at'=>(string)($now+1800)],[$wb,$eb,$tokenHash],0];
$prefix=[$auto,$lock,$event,$clock,$rights,$grant,$user,$none];
$count=[['COUNT(*) FROM guest_invitation_recipient_consent'],0,[$wb,$eb],0];
$insert=[['INSERT INTO guest_invitation_recipient_consent'],false,[$wb,$eb,$recipient,1,1,$emailDigest,$verified,$v,$now+1800,$now],1];
$enable=fn(SnapshotPdo $db,int $version=0)=>$store($db)->set($digest,$w,$e,$version,true,$token);
$db=new SnapshotPdo([...$prefix,$count,$user,$clock,$insert]);ck($enable($db)==='ENABLED'&&!$db->steps&&!$db->active);
$cap=$count;$cap[1]=5000;$db=new SnapshotPdo([...$prefix,$cap]);ck($enable($db)==='LIMIT'&&!$db->steps);
$bad=$grant;$bad[1]['policy_version']='1';$db=new SnapshotPdo([$auto,$lock,$event,$clock,$rights,$bad]);ck($enable($db)==='DENIED'&&!$db->steps);
$absent=$grant;$absent[1]=false;$db=new SnapshotPdo([$auto,$lock,$event,$clock,$rights,$absent]);ck($enable($db)==='DENIED'&&!$db->steps);
$denied=$user;$denied[1]=false;$db=new SnapshotPdo([$auto,$lock,$event,$clock,$rights,$grant,$denied]);ck($enable($db)==='DENIED'&&!$db->steps);
$late=$clock;$late[1]=$now+1740;$db=new SnapshotPdo([...$prefix,$count,$user,$late]);ck($enable($db)==='DENIED'&&!$db->steps);
$active=$none;$active[1]=['version'=>'1','enabled'=>'1','email_digest'=>$emailDigest,'verified_at'=>$verified,'policy_version'=>(string)$v,'expires_at'=>(string)($now+1800),'changed_at'=>(string)$now];
$db=new SnapshotPdo([$auto,$user,$active,$clock,$user]);ck($store($db)->view($digest,$w,$e)===['version'=>'1','enabled'=>true,'expiresAt'=>$now+1800]&&!$db->steps);
$other=$user;$other[1]['email_key']='other@example.invalid';$db=new SnapshotPdo([$auto,$other,$active,$clock,$other]);ck($store($db)->view($digest,$w,$e)===['version'=>'1','enabled'=>false,'expiresAt'=>null]&&!$db->steps);
$db=new SnapshotPdo([$auto,$user,$none,$clock,$user]);ck($store($db)->view($digest,$w,$e)===['version'=>'0','enabled'=>false,'expiresAt'=>null]&&!$db->steps);
$db=new SnapshotPdo([$auto,$user,$active,$clock,$denied]);ck($store($db)->view($digest,$w,$e)===null&&!$db->steps);
$withdraw=fn(SnapshotPdo $db,int $version=1)=>$store($db)->set($digest,$w,$e,$version,false,null);
$update=[['UPDATE guest_invitation_recipient_consent','AND version=?'],false,[2,0,null,null,null,null,$now,$wb,$eb,$recipient,1],1];
$db=new SnapshotPdo([$auto,$user,$active,$user,$clock,$update]);ck($withdraw($db)==='WITHDRAWN'&&!$db->steps);
$db=new SnapshotPdo([$auto,$user,$active]);ck($withdraw($db,0)==='CONFLICT'&&!$db->steps);
$db=new SnapshotPdo([$auto,$user,$none]);ck($withdraw($db,0)==='UNCHANGED'&&!$db->steps);
$db=new SnapshotPdo([$auto,$user,$active,$user,$clock,$update],false);try{$withdraw($db);throw new LogicException('Expected failure');}catch(RuntimeException){ck(end($db->log)==='rollback'&&!$db->steps);}
$gate=[['FROM guest_invitation_recipient_consent c','c.email_digest=?','u.email_key=?','c.verified_at=u.email_verified_at','c.policy_version=e.policy_version','c.expires_at>UNIX_TIMESTAMP()+60'],1,[$wb,$eb,$emailDigest,$address],0];
$db=new SnapshotPdo([$auto,$gate]);ck($store($db)->permitsInvitation($w,$e,'Guest@Example.Invalid')&&!$db->steps&&!$db->active);
$gate[1]=false;$db=new SnapshotPdo([$auto,$gate]);ck(!$store($db)->permitsInvitation($w,$e,$address)&&!$db->steps);
$db=new SnapshotPdo([]);$db->active=true;try{$store($db)->permitsInvitation($w,$e,$address);throw new RuntimeException('Expected stale transaction rejection');}catch(LogicException){ck(true);}
foreach([[0,true,null],[0,false,$token],[-1,false,null],[2147483648,false,null]] as [$version,$enabled,$value]){
    $db=new SnapshotPdo([]);try{$store($db)->set($digest,$w,$e,$version,$enabled,$value);throw new LogicException('Expected rejection');}catch(InvalidArgumentException){ck(!$db->steps&&!$db->log);}
}
echo "$n invitation consent persistence checks passed (PDO statements simulated)\n";
