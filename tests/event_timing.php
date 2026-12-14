<?php
declare(strict_types=1);
foreach (['RememberPlanner','EventTiming','PdoEventTiming'] as $class) require __DIR__.'/../src/Event/'.$class.'.php';
use Celebritte\Event\{EventTiming as T,PdoEventTiming as Store};
set_error_handler(static function(int $severity,string $message):never{throw new ErrorException($message,0,$severity);});
// Scripted PDO asserts exact scope, parameters and transaction ordering; no SQL engine claim.
final class TimingStatement extends PDOStatement {
    public function __construct(private mixed $value,private array $params=[],private int $affected=0) {}
    public function execute(?array $params=null): bool { if ($params!==$this->params) throw new RuntimeException('Wrong parameters'); return true; }
    public function fetch(int $mode=PDO::FETCH_DEFAULT,int $cursorOrientation=PDO::FETCH_ORI_NEXT,int $cursorOffset=0): mixed { return $this->value; }
    public function fetchColumn(int $column=0): mixed { return $this->value; }
    public function rowCount(): int { return $this->affected; }
}
final class TimingPdo extends PDO {
    public bool $active=false; public array $log=[];
    public function __construct(public array $queue,private bool $commitOk=true,private bool $autocommit=true) {}
    public function getAttribute(int $attribute): mixed { return match($attribute){PDO::ATTR_DRIVER_NAME=>'mysql',PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,default=>false}; }
    public function inTransaction(): bool { return $this->active; }
    public function query(string $query,?int $fetchMode=null,mixed ...$fetchModeArgs): PDOStatement|false { $this->log[]=$query;return new TimingStatement($this->autocommit?1:0); }
    public function beginTransaction(): bool { $this->active=true;$this->log[]='begin';return true; }
    public function commit(): bool { $this->log[]='commit';if (!$this->commitOk) return false;$this->active=false;return true; }
    public function rollBack(): bool { $this->active=false;$this->log[]='rollback';return true; }
    public function prepare(string $query,array $options=[]): PDOStatement|false {
        $this->log[]=$query;if (!$this->active || !$this->queue) throw new RuntimeException('Unexpected query');
        [$fragments,$value,$params,$affected]=array_shift($this->queue);
        foreach ($fragments as $fragment) if (!str_contains($query,$fragment)) throw new RuntimeException('Wrong SQL');
        return new TimingStatement($value,$params,$affected);
    }
}
$n=0;
function ck(bool $ok): void { global $n; if (!$ok) throw new RuntimeException('Assertion '.($n+1)); ++$n; }
function reject(callable $f): void { try {$f();throw new LogicException('Expected rejection');} catch (InvalidArgumentException) {ck(true);} }
$f=['start'=>'2027-11-07T05:30:00Z','end'=>'2027-11-07T06:30:00Z','zone'=>'America/New_York'];$clear=['start'=>'','end'=>'','zone'=>''];
$v=array_values($f);$empty=['version'=>'0','fields'=>null];$cleared=['version'=>'2','fields'=>null];
ck(T::values($f)===$v);ck(T::values($clear)===[null,null,null]);ck(T::projection(null,0)===$empty);
$p=T::projection($f,1);ck($p===['version'=>'1','fields'=>$f]);ck(T::normalize($p)===$p);ck(T::normalize($empty)===$empty);ck(T::projection($clear,2)===$cleared);ck(T::normalize($cleared)===$cleared);
foreach (['2027-02-29T00:00:00Z','2027-11-07T05:30:00','2027-11-07T05:30:00+00:00','2027-11-07T05:30:00.1Z','1999-12-31T00:00:00Z','2101-01-01T00:00:00Z','2027-11-07T24:00:00Z',''] as $bad) reject(fn()=>T::values(array_replace($f,['start'=>$bad])));
foreach (['','+01:00','EST','not/a-zone'] as $zone) reject(fn()=>T::values(array_replace($f,['zone'=>$zone])));
reject(fn()=>T::values(array_replace($f,['end'=>$f['start']])));reject(fn()=>T::values(array_replace($f,['end'=>'2027-01-01T00:00:00Z'])));reject(fn()=>T::values($f+['publish'=>true]));
reject(fn()=>T::projection($f,0));reject(fn()=>T::projection(null,1));reject(fn()=>T::projection($f,10001));reject(fn()=>T::normalize(['version'=>'01','fields'=>$f]));reject(fn()=>T::normalize(['version'=>1,'fields'=>$f]));reject(fn()=>T::normalize(['version'=>'0','fields'=>$f]));
$w=str_repeat('a',32);$e=str_repeat('b',32);$u=hex2bin(str_repeat('c',32));$d=random_bytes(32);$scope=[hex2bin($w),hex2bin($e)];
$owner=[['JOIN sessions','s.revoked_at IS NULL',"m.role='OWNER'",'FOR UPDATE'],$u,[...$scope,$d],0];$denied=$owner;$denied[1]=false;
$none=[['SELECT version FROM','FOR UPDATE'],false,$scope,0];$old=$none;$old[1]=['version'=>'1'];$limit=$old;$limit[1]['version']='10000';
$insert=[['INSERT INTO organizer_event_timing_revisions','actor_id','UTC_TIMESTAMP(6)'],false,[...$scope,1,$u,'2027-11-07 05:30:00','2027-11-07 06:30:00',$f['zone']],1];$next=$insert;$next[2][2]=2;
$remove=$next;$remove[2]=[...$scope,2,$u,null,null,null];
$last=$old;$last[1]['version']='9999';$lastRemove=$remove;$lastRemove[2][2]=10000;
foreach ([['create',0,$f,[$owner,$none,$insert],'CREATED'],['update',1,$f,[$owner,$old,$next],'UPDATED'],['update',1,$clear,[$owner,$old,$remove],'UPDATED'],['create',0,$f,[$owner,$old],'CONFLICT'],['update',2,$f,[$owner,$old],'CONFLICT'],['update',10000,$f,[$owner,$limit],'LIMIT'],['update',9999,$f,[$owner,$last],'LIMIT'],['update',9999,$clear,[$owner,$last,$lastRemove],'UPDATED'],['create',0,$f,[$denied],'DENIED']] as [$op,$version,$fields,$queue,$expected]){
    $db=new TimingPdo($queue);ck((new Store($db))->edit($d,$w,$e,$e,$op,$version,$fields)===$expected);ck(!$db->active&&$db->queue===[]&&end($db->log)==='commit');
}
$zero=$next;$zero[3]=0;
foreach ([[[$owner,$old,$zero],true],[[$owner,$old,$next],false]] as [$queue,$commit]){
    $db=new TimingPdo($queue,$commit);try{(new Store($db))->edit($d,$w,$e,$e,'update',1,$f);throw new LogicException('Expected failure');}catch(RuntimeException $ex){ck($ex->getMessage()==='Timing revision not confirmed; reload before retry'&&end($db->log)==='rollback');}
}
foreach ([[$w,'create',0],[$e,'delete',1],[$e,'update',0],[$e,'create',1]] as [$id,$op,$version]){$db=new TimingPdo([]);reject(fn()=>(new Store($db))->edit($d,$w,$e,$id,$op,$version,$f));ck($db->log===[]);}
foreach ([[false,$empty],[$f+['version'=>'1'],$p],[['version'=>'2','start'=>null,'end'=>null,'zone'=>null],$cleared]] as [$stored,$expected]){
    $db=new TimingPdo([[['ORDER BY version DESC LIMIT 1','DATE_FORMAT'],$stored,$scope,0]]);$db->active=true;ck((new Store($db))->snapshot($w,$e)===$expected&&$db->active&&$db->queue===[]);
}
$db=new TimingPdo([[['ORDER BY version DESC LIMIT 1'],['version'=>'2','start'=>null,'end'=>$f['end'],'zone'=>null],$scope,0]]);$db->active=true;reject(fn()=>(new Store($db))->snapshot($w,$e));
$db=new TimingPdo([]);try{(new Store($db))->snapshot($w,$e);throw new RuntimeException('Expected failure');}catch(LogicException){ck($db->log===[]);}
$db=new TimingPdo([],true,false);try{(new Store($db))->edit($d,$w,$e,$e,'create',0,$f);throw new LogicException('Expected failure');}catch(RuntimeException){ck($db->log===['SELECT @@autocommit']);}
echo "$n event timing domain and scripted PDO checks passed\n";
