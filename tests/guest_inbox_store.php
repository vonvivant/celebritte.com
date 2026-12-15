<?php
declare(strict_types=1);
foreach(['PriceQuote','PaymentReconciliation','PdoPublicationEntitlements'] as $file) require __DIR__.'/../src/Billing/'.$file.'.php';
foreach(['Policy','PdoPublicationSnapshot'] as $file) require __DIR__.'/../src/Publication/'.$file.'.php';
use Celebritte\Publication\{Policy,GuestGrant,Visibility,PdoPublicationSnapshot};
use Celebritte\Billing\PdoPublicationEntitlements;
use Celebritte\Event\PdoGuestInbox;
foreach(['Identity/Credentials','Event/NotificationIntent','Event/GuestInbox','Event/PdoGuestInbox'] as $file)require __DIR__.'/../src/'.$file.'.php';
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
$w=str_repeat('a',32);$e=str_repeat('b',32);$rev=str_repeat('c',32);$id=str_repeat('d',32);$u=str_repeat('e',32);$token=str_repeat('f',64);$request=str_repeat('1',32);$now=1800000000;$v=9007199254740993;$body='<script>literal</script>\n¡Felicidades!';
[$wb,$eb,$gb,$ub,$rb]=array_map(hex2bin(...),[$w,$e,$id,$u,$request]);$digest=hash('sha256',$token,true);$hash=hash('sha256',"wish\0".$body,true);
$auto=[['@@autocommit'],1,[],0];$owner=[['FROM events e',"m.role='OWNER'",'u.email_verified_at IS NOT NULL','FOR UPDATE'],['owner_id'=>$u,'locale'=>'es'],[$wb,$eb],0];
$event=[['FROM events e','LEFT JOIN event_publications'],['lifecycle'=>'PUBLISHED','visibility'=>'INVITE_ONLY','index_opt_in'=>'0','policy_version'=>(string)$v,'revision_id'=>$rev],[$wb,$eb],0];$clock=[['UNIX_TIMESTAMP()'],$now,[],0];$rights=[['MAX(r.expires_at)'],(string)($now+3600),[$wb,$eb,'merchant','sandbox',$now,$now],0];
$grant=[['FROM event_guest_grants','session_digest=?','scope=?','policy_version=?','redeemed_at IS NOT NULL','revoked_at IS NULL','expires_at>?','session_expires_at>?','FOR UPDATE'],['id'=>$gb,'grant_until'=>(string)($now+300)],[$wb,$eb,$digest,'INVITE_ONLY',$v,$now,$now],0];
$base=[$auto,$owner,$event,$clock,$rights,$grant];$share=[['SELECT share_wishes FROM organizer_settings'],'1',[$wb,$eb],0];$wishes=[["kind='wish'","moderation='approved'",'archived=0','LIMIT 101 OFFSET 0'],[['body'=>$body,'created_at'=>(string)$now]],[$wb,$eb],0];
$store=fn(SnapshotPdo $db)=>new PdoGuestInbox($db,'merchant','sandbox');$read=fn(SnapshotPdo $db,?string $t=null,int $page=0)=>$store($db)->read($w,$e,$t,$page);$submit=fn(SnapshotPdo $db,string $kind='wish',?string $text=null,string $key='11111111111111111111111111111111')=>$store($db)->submit($w,$e,$token,$key,$kind,$text??$body);
$db=new SnapshotPdo([...$base,$share,$wishes,$clock]);ck($read($db,$token)===['canSend'=>true,'wishes'=>[['body'=>$body,'createdAt'=>$now]],'page'=>0,'hasMore'=>false]&&!$db->steps&&end($db->log)==='commit');
$off=$share;$off[1]='0';$db=new SnapshotPdo([...$base,$off,$clock]);ck($read($db,$token)===['canSend'=>true,'wishes'=>[],'page'=>0,'hasMore'=>false]&&!$db->steps);
$public=$event;$public[1]['visibility']='PUBLIC';$db=new SnapshotPdo([$auto,$owner,$public,$clock,$rights,$share,$wishes,$clock]);ck($read($db)===['canSend'=>false,'wishes'=>[['body'=>$body,'createdAt'=>$now]],'page'=>0,'hasMore'=>false]&&!$db->steps);$db=new SnapshotPdo([$auto,$owner,$public,$clock,$rights]);ck($submit($db)===null&&!$db->steps);
$private=$event;$private[1]['visibility']='PRIVATE';$privateGrant=$grant;$privateGrant[2][3]='PRIVATE';$db=new SnapshotPdo([$auto,$owner,$private,$clock,$rights,$privateGrant,$off,$clock]);ck($read($db,$token)===['canSend'=>true,'wishes'=>[],'page'=>0,'hasMore'=>false]&&!$db->steps);
$receipt=[['SELECT payload_hash FROM guest_inbox_receipts','grant_id=?','request_id=?','FOR UPDATE'],false,[$wb,$eb,$gb,$rb],0];$local=[['COUNT(*) FROM guest_inbox_receipts'],0,[$wb,$eb,$gb],0];$total=[['COUNT(*) FROM organizer_inbox'],0,[$wb,$eb],0];
$insert=[["INSERT INTO organizer_inbox","'pending',0,0,?,1"],false,[$wb,$eb,'RANDOM16','wish',$body,$now],1];$record=[['INSERT INTO guest_inbox_receipts'],false,[$wb,$eb,$gb,$rb,'RANDOM16',$hash],1];$outbox=[['INSERT INTO organizer_outbox','PENDING'],false,['RANDOM32',$wb,$eb,'RANDOM16',$ub,'wish.received','es'],1];$steps=[...$base,$receipt,$local,$total,$insert,$record,$outbox,$clock];
$db=new SnapshotPdo($steps);ck($submit($db)===['result'=>'SUBMITTED']&&!$db->steps&&!$db->active&&end($db->log)==='commit');
$replay=$receipt;$replay[1]=$hash;$db=new SnapshotPdo([...$base,$replay,$clock]);ck($submit($db)===['result'=>'ALREADY_SUBMITTED']&&!$db->steps);$db=new SnapshotPdo([...$base,$replay,$clock]);ck($submit($db,'message')===['result'=>'CONFLICT']&&!$db->steps);
$limit=$local;$limit[1]=20;$db=new SnapshotPdo([...$base,$receipt,$limit,$clock]);ck($submit($db)===['result'=>'LIMIT']&&!$db->steps);$full=$total;$full[1]=1000;$db=new SnapshotPdo([...$base,$receipt,$local,$full,$clock]);ck($submit($db)===['result'=>'LIMIT']&&!$db->steps);
$missing=$owner;$missing[1]=false;$expired=$rights;$expired[1]=null;$absent=$grant;$absent[1]=false;foreach([[$auto,$missing],[$auto,$owner,$event,$clock,$expired],[$auto,$owner,$event,$clock,$rights,$absent]] as $bad){$db=new SnapshotPdo($bad);ck($submit($db)===null&&!$db->steps);}
$db=new SnapshotPdo([$auto,$owner,$event,$clock,$rights]);ck($read($db)===null&&!$db->steps);$db=new SnapshotPdo([]);ck($read($db,'invalid')===null&&$db->log===[]);
foreach([['bad',$body,$request],['wish','   ',$request],['wish',str_repeat('x',4001),$request],['wish',"bad\0text",$request],['wish',$body,'bad']] as [$kind,$text,$key]){$db=new SnapshotPdo([]);try{$submit($db,$kind,$text,$key);throw new LogicException('Expected failure');}catch(InvalidArgumentException){ck($db->log===[]);}}
foreach([0,1,2,3] as $fail){$bad=$steps;if($fail<3)$bad[count($bad)-4+$fail][3]=0;$bad=$fail<3?array_slice($bad,0,count($bad)-3+$fail):$bad;$db=new SnapshotPdo($bad,$fail!==3);try{$submit($db);throw new LogicException('Expected failure');}catch(RuntimeException $ex){ck($ex->getMessage()==='Guest inbox not confirmed; reuse the same request ID'&&end($db->log)==='rollback'&&!$db->active&&!$db->steps);}}
$next=$wishes;$next[0][3]='LIMIT 101 OFFSET 100';$next[1]=array_fill(0,101,['body'=>$body,'created_at'=>(string)$now]);$db=new SnapshotPdo([...$base,$share,$next,$clock]);$page=$read($db,$token,1);ck($page['page']===1&&$page['hasMore']&&count($page['wishes'])===100&&!$db->steps);
$db=new SnapshotPdo([]);try{$read($db,$token,10);throw new LogicException('Expected failure');}catch(InvalidArgumentException){ck($db->log===[]);}
$late=$clock;$late[1]=$now+300;
$db=new SnapshotPdo([...$base,$share,$wishes,$late]);ck($read($db,$token)===null&&!$db->steps&&!$db->active&&end($db->log)==='rollback');
$expiredWrite=$steps;$expiredWrite[count($expiredWrite)-1]=$late;
$db=new SnapshotPdo($expiredWrite);ck($submit($db)===null&&!$db->steps&&!$db->active&&end($db->log)==='rollback');
$latePaid=$clock;$latePaid[1]=$now+3600;
$db=new SnapshotPdo([$auto,$owner,$public,$clock,$rights,$share,$wishes,$latePaid]);ck($read($db)===null&&!$db->steps&&end($db->log)==='rollback');
$regressed=$clock;$regressed[1]=$now-1;
$db=new SnapshotPdo([...$base,$share,$wishes,$regressed]);try{$read($db,$token);throw new LogicException('Expected failure');}catch(RuntimeException $ex){ck($ex->getMessage()==='Guest inbox not confirmed; reuse the same request ID'&&end($db->log)==='rollback'&&!$db->steps);}
echo "$n guest inbox store checks passed\n";
