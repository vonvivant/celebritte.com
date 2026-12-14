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
$insert=[['INSERT INTO event_guest_grants'],false,[$wb,$eb,'RANDOM16',$ib,'INVITE_ONLY',$v,'RANDOM32',$now,$now+3600],1];
$store=fn(SnapshotPdo $db)=>new PdoGuestAccess($db,'merchant','sandbox');$issue=fn(SnapshotPdo $db,?string $i)=>$store($db)->issue($digest,$w,$e,$i,86400);
$steps=[$auto,$owner,$event,$clock,$rights,$invite,$count,$owner,$clock,$insert];$db=new SnapshotPdo($steps);$out=$issue($db,$inv);ck(preg_match('/^[a-f0-9]{32}$/D',$out['id'])===1&&preg_match('/^[a-f0-9]{64}$/D',$out['token'])===1&&$out['expiresAt']===$now+3600);ck(!$db->steps&&!$db->active&&end($db->log)==='commit');
$denied=$owner;$denied[1]=false;$public=$event;$public[1]['visibility']='PUBLIC';$expired=$rights;$expired[1]=null;$missing=$invite;$missing[1]=false;$full=$count;$full[1]=5000;
foreach([[[$auto,$denied],$inv],[[$auto,$owner,$public,$clock,$rights],$inv],[[$auto,$owner,$event,$clock,$expired],$inv],[[$auto,$owner,$event,$clock,$rights],null],[[$auto,$owner,$event,$clock,$rights,$missing],$inv],[[$auto,$owner,$event,$clock,$rights,$invite,$full],$inv]] as [$steps,$i]){$db=new SnapshotPdo($steps);ck($issue($db,$i)===null&&!$db->steps&&!$db->active);}
$private=$event;$private[1]['visibility']='PRIVATE';$privateInsert=$insert;$privateInsert[2][3]=null;$privateInsert[2][4]='PRIVATE';$db=new SnapshotPdo([$auto,$owner,$private,$clock,$rights,$count,$owner,$clock,$privateInsert]);ck($issue($db,null)!==null&&!$db->steps);
$grant=['id'=>$gb,'scope'=>'INVITE_ONLY','policy_version'=>(string)$v,'expires_at'=>(string)($now+1800)];$lookup=[['token_digest=?','redeemed_at IS NULL','revoked_at IS NULL','FOR UPDATE'],$grant,[$wb,$eb,$tokenHash],0];$update=[['SET redeemed_at=?','session_digest=?','redeemed_at IS NULL'],false,[$now,'RANDOM32',$now+1800,$wb,$eb,$gb],1];$redeem=fn(SnapshotPdo $db,string $t)=>$store($db)->redeem($w,$e,$t);
$base=[$auto,$lock,$event,$clock,$rights];$db=new SnapshotPdo([...$base,$lookup,$clock,$update]);$session=$redeem($db,$token);ck($session['session']!==$token&&strlen($session['session'])===64&&$session['expiresAt']===$now+1800&&!$db->steps);
$absent=$lookup;$absent[1]=false;$stale=$lookup;$stale[1]['policy_version']=(string)($v-1);$old=$lookup;$old[1]['expires_at']=(string)$now;$wrong=$lookup;$wrong[1]['scope']='PRIVATE';foreach([$absent,$stale,$old,$wrong] as $bad){$db=new SnapshotPdo([...$base,$bad]);ck($redeem($db,$token)===null&&!$db->steps);}
$prefix=[$auto,$owner,$event,$clock,$rights,$invite,$count];
$db=new SnapshotPdo([...$prefix,$denied]);ck($issue($db,$inv)===null&&!$db->steps);
$lateClock=$clock;$lateClock[1]=$now+3600;
$db=new SnapshotPdo([...$prefix,$owner,$lateClock]);ck($issue($db,$inv)===null&&!$db->steps);
$lateClock[1]=$now+1800;$db=new SnapshotPdo([...$base,$lookup,$lateClock]);ck($redeem($db,$token)===null&&!$db->steps);
$lateClock[1]=$now+1;$lateInsert=$insert;$lateInsert[2][7]=$now+1;
$db=new SnapshotPdo([...$prefix,$owner,$lateClock,$lateInsert]);ck($issue($db,$inv)['expiresAt']===$now+3600&&!$db->steps);
$lateUpdate=$update;$lateUpdate[2][0]=$now+1;$db=new SnapshotPdo([...$base,$lookup,$lateClock,$lateUpdate]);ck($redeem($db,$token)['expiresAt']===$now+1800&&!$db->steps);
$back=$clock;$back[1]=$now-1;
foreach([[...$prefix,$owner,$back],[...$base,$lookup,$back]] as $k=>$seq){
    $db=new SnapshotPdo($seq);try{if($k===0)$issue($db,$inv);else $redeem($db,$token);throw new LogicException('Expected clock rejection');}
    catch(RuntimeException $ex){ck(end($db->log)==='rollback'&&!$db->steps);}
}
$db=new SnapshotPdo([]);ck($redeem($db,'malformed')===null&&$db->log===[]);
$snapshot=['event'=>new \Celebritte\Publication\EventState($e,\Celebritte\Publication\Lifecycle::Published,Visibility::InviteOnly,true,true,false,false,$v),'asOf'=>$now,'activeUntil'=>$now+3600,'revisionId'=>$revision];
$sessionRow=$grant;$sessionRow['session_expires_at']=(string)($now+1200);$resolve=[['session_digest=?','redeemed_at IS NOT NULL','revoked_at IS NULL'],$sessionRow,[$wb,$eb,$tokenHash],0];
$db=new SnapshotPdo([$resolve]);$db->active=true;$g=$store($db)->resolve($w,$e,$token,$snapshot);ck($g instanceof GuestGrant&&Policy::guestMayRead($snapshot['event'],new DateTimeImmutable('@'.$now),$g)&&$g->expiresAt->getTimestamp()===$now+1200&&!$db->steps&&$db->active);
foreach(['scope'=>'PRIVATE','policy_version'=>(string)($v+1),'expires_at'=>(string)$now,'session_expires_at'=>(string)$now] as $key=>$bad){$r=$resolve;$r[1][$key]=$bad;$db=new SnapshotPdo([$r]);$db->active=true;ck($store($db)->resolve($w,$e,$token,$snapshot)===null&&!$db->steps);}
$db=new SnapshotPdo([]);try{$store($db)->resolve($w,$e,$token,$snapshot);throw new RuntimeException('Expected rejection');}catch(LogicException){ck($db->log===[]);}
$revoke=[['SET revoked_at=UNIX_TIMESTAMP()','revoked_at IS NULL'],false,[$wb,$eb,$gb],1];$db=new SnapshotPdo([$auto,$owner,$revoke]);ck($store($db)->revoke($digest,$w,$e,$id)&&!$db->steps);$revoke[3]=0;$db=new SnapshotPdo([$auto,$owner,$revoke]);ck(!$store($db)->revoke($digest,$w,$e,$id)&&!$db->steps);
$badUpdate=$update;$badUpdate[3]=0;foreach([[...$base,$lookup,$clock,$badUpdate],[...$base,$lookup,$clock,$update]] as $k=>$steps){$db=new SnapshotPdo($steps,$k===0);try{$redeem($db,$token);throw new LogicException('Expected failure');}catch(RuntimeException $ex){ck($ex->getMessage()==='Guest operation not confirmed'&&end($db->log)==='rollback'&&!$db->active&&!$db->steps);}}
$leave=[['SET revoked_at=UNIX_TIMESTAMP()','session_digest=?','redeemed_at IS NOT NULL','revoked_at IS NULL'],false,[$wb,$eb,$tokenHash],1];
foreach([1,0] as $affected){$step=$leave;$step[3]=$affected;$db=new SnapshotPdo([$auto,$lock,$step]);$store($db)->leave($w,$e,$token);ck(!$db->steps&&!$db->active&&end($db->log)==='commit');}
$badLeave=$leave;$badLeave[3]=2;$db=new SnapshotPdo([$auto,$lock,$badLeave]);try{$store($db)->leave($w,$e,$token);throw new LogicException('Expected failure');}catch(RuntimeException $ex){ck(end($db->log)==='rollback');}
$record=['id'=>$id,'invitation_id'=>$inv,'scope'=>'INVITE_ONLY','policy_version'=>(string)$v,'issued_at'=>$now-100,'expires_at'=>$now+1800,'redeemed_at'=>null,'session_expires_at'=>null,'revoked_at'=>null];
$rows=[$record,array_replace($record,['revoked_at'=>$now-10]),array_replace($record,['expires_at'=>$now]),array_replace($record,['policy_version'=>(string)($v-1)]),array_replace($record,['redeemed_at'=>$now-50,'session_expires_at'=>$now]),array_replace($record,['redeemed_at'=>$now-50,'session_expires_at'=>$now+900])];
foreach($rows as $i=>&$r)$r['id']=sprintf('%032x',$i+1);unset($r);
$list=[['SELECT LOWER(HEX(id))','FROM event_guest_grants','LIMIT 5001'],$rows,[$wb,$eb],0];$db=new SnapshotPdo([$auto,$owner,$event,$clock,$rights,$list]);$result=$store($db)->listGrants($digest,$w,$e);ck(array_column($result['grants'],'status')===['PENDING','REVOKED','EXPIRED','INACTIVE','CONSUMED','REDEEMED']&&$result['canIssue']&&$result['visibility']==='INVITE_ONLY'&&$result['lifecycle']==='PUBLISHED'&&$result['indexOptIn']===false&&$result['policyVersion']===(string)$v&&$result['activeUntil']===$now+3600&&$result['revisionId']===$revision);ck(!$db->steps&&!$db->active&&end($db->log)==='commit');ck(array_keys($result['grants'][0])===['id','invitationId','scope','issuedAt','expiresAt','sessionExpiresAt','status']);
$db=new SnapshotPdo([$auto,$denied]);ck($store($db)->listGrants($digest,$w,$e)===null&&!$db->steps);
$db=new SnapshotPdo([$auto,$owner,$event,$clock,$expired,$list]);$result=$store($db)->listGrants($digest,$w,$e);ck(!$result['canIssue']&&$result['grants'][0]['status']==='INACTIVE'&&!$db->steps);
$db=new SnapshotPdo([$auto,$owner,$public,$clock,$rights,$list]);$result=$store($db)->listGrants($digest,$w,$e);ck(!$result['canIssue']&&$result['grants'][0]['status']==='INACTIVE');
foreach([array_fill(0,5001,$record),[array_replace($record,['scope'=>'PUBLIC'])],[array_replace($record,['session_expires_at'=>$now+100])],[array_replace($record,['policy_version'=>0])]] as $invalid){$bad=$list;$bad[1]=$invalid;$db=new SnapshotPdo([$auto,$owner,$event,$clock,$rights,$bad]);try{$store($db)->listGrants($digest,$w,$e);throw new LogicException('Expected failure');}catch(RuntimeException $ex){ck(end($db->log)==='rollback'&&!$db->steps);}}
echo "$n guest access checks passed\n";
