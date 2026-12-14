<?php
declare(strict_types=1);
foreach (['OwnerEvents','OrganizerOutboxWorker','PdoOrganizerMailSuppression','SuppressedOrganizerRecipient'] as $file) require __DIR__.'/../src/Event/'.$file.'.php';
use Celebritte\Event\{PdoOrganizerMailSuppression as S,SuppressedOrganizerRecipient as R,OrganizerRecipientResolver};
set_error_handler(static function(int $n,string $m):never{throw new ErrorException($m,0,$n);});
final class SuppressionStatement extends PDOStatement {
    public function __construct(private mixed $v,private array $params=[],private int $changed=0){}
    public function execute(?array $params=null):bool{if($params!==$this->params)throw new RuntimeException('Bad params');return true;}
    public function fetch(int $mode=PDO::FETCH_DEFAULT,int $cursorOrientation=PDO::FETCH_ORI_NEXT,int $cursorOffset=0):mixed{return $this->v;}
    public function fetchColumn(int $column=0):mixed{return $this->v;}
    public function rowCount():int{return $this->changed;}
}
final class SuppressionPdo extends PDO {
    public bool $active=false;public array $log=[];
    public function __construct(public array $queue,private bool $commitOk=true){}
    public function getAttribute(int $a):mixed{return match($a){PDO::ATTR_DRIVER_NAME=>'mysql',PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,default=>false};}
    public function inTransaction():bool{return $this->active;}
    public function query(string $query,?int $fetchMode=null,mixed ...$args):PDOStatement|false{if($query!=='SELECT @@autocommit'||$this->active)throw new RuntimeException('Bad query');return new SuppressionStatement(1);}
    public function beginTransaction():bool{$this->active=true;$this->log[]='begin';return true;}
    public function commit():bool{$this->log[]='commit';if(!$this->commitOk)return false;$this->active=false;return true;}
    public function rollBack():bool{$this->active=false;$this->log[]='rollback';return true;}
    public function prepare(string $query,array $options=[]):PDOStatement|false{
        if(!$this->queue)throw new RuntimeException('Unexpected statement');
        [$fragments,$v,$params,$affected,$active]=array_shift($this->queue);
        if($active!==$this->active)throw new RuntimeException('Bad transaction');
        foreach($fragments as $fragment)if(!str_contains($query,$fragment))throw new RuntimeException('Bad SQL');
        return new SuppressionStatement($v,$params,$affected);
    }
}
final class SuppressionResolver implements OrganizerRecipientResolver {
    public function __construct(private ?string $address){}
    public function resolve(array $lease):?string{return $this->address;}
}
$n=0;function ck(bool $ok):void{global $n;if(!$ok)throw new RuntimeException('Assertion '.($n+1));++$n;}
function rejects(callable $f):void{try{$f();throw new LogicException('Expected rejection');}catch(InvalidArgumentException){ck(true);}}
$a='Owner+test@example.invalid';$digest=S::digest($a);$key=hex2bin($digest);
ck($digest===hash('sha256',strtolower($a))&&S::digest(strtolower($a))===$digest);
ck(S::digest('owner@example.invalid')!==$digest);
foreach(["a@example.invalid\r\nBcc:other@example.invalid",' a@example.invalid','not-an-email','"quoted"@example.invalid','a\\b@example.invalid',''] as $bad)rejects(fn()=>S::digest($bad));
$none=[['SELECT reason,blocked,version'],false,[$key],0,false];
$block=['reason'=>'operator','blocked'=>'1','version'=>'1'];$blocked=$none;$blocked[1]=$block;
$released=$blocked;$released[1]=['reason'=>'operator','blocked'=>'0','version'=>'2'];
$complaint=$blocked;$complaint[1]=['reason'=>'complaint','blocked'=>1,'version'=>'3'];
foreach([[$none,true],[$blocked,false],[$released,true],[$complaint,false]] as [$row,$allow]){
    $db=new SuppressionPdo([$row]);ck((new S($db))->permits($a)===$allow&&$db->queue===[]);
    $db=new SuppressionPdo([$row]);$resolver=new R(new SuppressionResolver($a),new S($db));ck($resolver->resolve([])===($allow?$a:null)&&$db->queue===[]);
}
$db=new SuppressionPdo([]);ck((new R(new SuppressionResolver(null),new S($db)))->resolve([])===null&&$db->log===[]);
$locked=$none;$locked[0][]='FOR UPDATE';$locked[4]=true;
$old=$locked;$old[1]=$block;$hard=$locked;$hard[1]=$complaint[1];
$ins=[['INSERT INTO organizer_mail_suppression','UTC_TIMESTAMP(6)'],false,[$key,'operator'],1,true];
$upgrade=[['UPDATE organizer_mail_suppression','version=version+1'],false,['complaint',$key,1],1,true];
$release=[["blocked=0","reason='operator'"],false,[$key,1],1,true];
foreach([
    [[$locked,$ins],fn(S $s)=>$s->block($digest,'operator'),'BLOCKED'],
    [[$old],fn(S $s)=>$s->block($digest,'operator'),'UNCHANGED'],
    [[$old,$upgrade],fn(S $s)=>$s->block($digest,'complaint'),'BLOCKED'],
    [[$hard],fn(S $s)=>$s->block($digest,'operator'),'UNCHANGED'],
    [[$old,$release],fn(S $s)=>$s->release($digest,1),'RELEASED'],
    [[$old],fn(S $s)=>$s->release($digest,2),'CONFLICT'],
    [[$hard],fn(S $s)=>$s->release($digest,3),'DENIED'],
    [[$locked],fn(S $s)=>$s->release($digest,1),'CONFLICT'],
] as [$queue,$op,$expected]){$db=new SuppressionPdo($queue);ck($op(new S($db))===$expected&&$db->queue===[]&&!$db->active&&end($db->log)==='commit');}
$db=new SuppressionPdo([$locked,$ins],false);try{(new S($db))->block($digest,'operator');throw new LogicException('Expected failure');}catch(RuntimeException $e){ck(end($db->log)==='rollback');}
$db=new SuppressionPdo([]);rejects(fn()=>(new S($db))->block($digest,'unknown'));rejects(fn()=>(new S($db))->release($digest,0));rejects(fn()=>(new S($db))->status('bad'));ck($db->log===[]);
$bad=$blocked;$bad[1]['blocked']=2;$db=new SuppressionPdo([$bad]);try{(new S($db))->permits($a);throw new LogicException('Expected failure');}catch(RuntimeException){ck(true);}
$bad=$complaint;$bad[1]['blocked']=0;$db=new SuppressionPdo([$bad]);try{(new S($db))->permits($a);throw new LogicException('Expected failure');}catch(RuntimeException){ck(true);}
require_once __DIR__.'/../src/Event/PdoInvitationRecipientPolicy.php';
foreach ([[$none,true],[$released,true],[$blocked,false],[$complaint,false]] as [$row,$allow]){
    $db=new SuppressionPdo([$row]);$gate=new \Celebritte\Event\PdoInvitationRecipientPolicy(new S($db));
    ck($gate->permits($a)===$allow&&$db->queue===[]);
}
foreach (['hard_bounce','unsubscribe'] as $reason){
    $row=$blocked;$row[1]['reason']=$reason;$db=new SuppressionPdo([$row]);
    ck(!(new \Celebritte\Event\PdoInvitationRecipientPolicy(new S($db)))->permits($a)&&$db->queue===[]);
}
$db=new SuppressionPdo([]);$db->active=true;
try{(new \Celebritte\Event\PdoInvitationRecipientPolicy(new S($db)))->permits($a);throw new RuntimeException('Expected stale read rejection');}catch(LogicException){ck(true);}
echo "$n optional and invitation mail suppression checks passed\n";
