<?php
declare(strict_types=1);
foreach (['OwnerEvents','PdoOwnerEvents'] as $class) require __DIR__.'/../src/Event/'.$class.'.php';
use Celebritte\Event\{OwnerEvents as E,PdoOwnerEvents as Store};
final class EventStatement extends PDOStatement {
    public function __construct(private mixed $value,private array $params=[],private int $affected=0) {}
    public function execute(?array $params=null): bool {
        if (($this->params[0]??null)==='GENERATED') {if (!is_string($params[0]) || strlen($params[0])!==16) throw new RuntimeException('Invalid generated ID');$this->params[0]=$params[0];}
        if ($params!==$this->params) throw new RuntimeException('Wrong parameters');return true;
    }
    public function fetchColumn(int $column=0): mixed {return $this->value;}
    public function fetchAll(int $mode=PDO::FETCH_DEFAULT,mixed ...$args): array {return $this->value;}
    public function rowCount(): int {return $this->affected;}
}
final class EventPdo extends PDO {
    public bool $active=false;public array $log=[];
    public function __construct(public array $queue,private bool $commitOk=true,private bool $autocommit=true) {}
    public function getAttribute(int $attribute): mixed {return match($attribute){PDO::ATTR_DRIVER_NAME=>'mysql',PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,default=>false};}
    public function inTransaction(): bool {return $this->active;}
    public function query(string $query,?int $fetchMode=null,mixed ...$args): PDOStatement|false {$this->log[]=$query;return new EventStatement($this->autocommit?1:0);}
    public function exec(string $statement): int|false {$this->log[]=$statement;return 0;}
    public function beginTransaction(): bool {$this->active=true;$this->log[]='begin';return true;}
    public function commit(): bool {$this->log[]='commit';if (!$this->commitOk)return false;$this->active=false;return true;}
    public function rollBack(): bool {$this->active=false;$this->log[]='rollback';return true;}
    public function prepare(string $query,array $options=[]): PDOStatement|false {
        $this->log[]=$query;if (!$this->active || !$this->queue)throw new RuntimeException('Unexpected query');
        [$fragments,$value,$params,$affected]=array_shift($this->queue);
        foreach ($fragments as $fragment)if (!str_contains($query,$fragment))throw new RuntimeException('SQL mismatch');
        return new EventStatement($value,$params,$affected);
    }
}
$n=0;function ck(bool $ok):void {global $n;if (!$ok)throw new RuntimeException('Assertion '.($n+1));++$n;}
function reject(callable $f):void {try {$f();throw new LogicException('Expected rejection');}catch (InvalidArgumentException){ck(true);}}
$f=['slug'=>'mi-fiesta','title'=>'Fiesta de José'];ck(E::values($f)===['mi-fiesta','Fiesta de José']);
foreach (['A','-a','a-','a--b','a/b','%20',str_repeat('a',81)] as $slug)reject(fn()=>E::values(array_replace($f,['slug'=>$slug])));
foreach (['',"\t",'   ',"x\0y",str_repeat('é',201),"\xff",'x'."\u{202E}".'y'] as $title)reject(fn()=>E::values(array_replace($f,['title'=>$title])));
reject(fn()=>E::values($f+['lifecycle'=>'PUBLISHED']));ck(E::values(['slug'=>'a','title'=>str_repeat('é',200)])[0]==='a');
$w=str_repeat('a',32);$e=str_repeat('b',32);$u=hex2bin(str_repeat('c',32));$wb=hex2bin($w);$eb=hex2bin($e);$d=random_bytes(32);
$owner=[['JOIN sessions','s.revoked_at IS NULL',"m.role='OWNER'",'FOR UPDATE'],$u,[$wb,$d],0];$denied=$owner;$denied[1]=false;
$count=[['COUNT(*) FROM events WHERE workspace_id=?'],'2',[$wb],0];$limit=$count;$limit[1]=500;
$slug=[['slug=? LIMIT 1'],false,[$wb,'mi-fiesta'],0];$taken=$slug;$taken[1]=1;
$create=[['INSERT INTO events',"'DRAFT','PRIVATE',0,1"],false,['GENERATED',$wb,$u,'mi-fiesta','Fiesta de José'],1];
foreach ([[[$owner,$count,$slug,$create],'CREATED'],[[$denied],'DENIED'],[[$owner,$limit],'LIMIT'],[[$owner,$count,$taken],'CONFLICT']] as [$queue,$expected]) {
    $db=new EventPdo($queue);$out=(new Store($db))->createEvent($d,$w,...E::values($f));ck($out['result']===$expected);ck($db->queue===[]&&!$db->active&&end($db->log)==='commit');
    if ($expected==='CREATED')ck(preg_match('/^[0-9a-f]{32}$/D',$out['id'])===1&&$out['version']==='1');
}
$old=[["lifecycle='DRAFT'","visibility='PRIVATE'",'owner_user_id=?','FOR UPDATE'],'9007199254740993',[$wb,$eb,$u],0];$missing=$old;$missing[1]=false;
$editSlug=[['id<>?'],false,[$wb,'mi-fiesta',$eb],0];$duplicate=$editSlug;$duplicate[1]=1;
$version=9007199254740993;$update=[['SET slug=?,title=?','policy_version=policy_version+1','policy_version=?'],false,['mi-fiesta','Fiesta de José',$wb,$eb,$u,$version],1];
$archive=[["SET lifecycle='ARCHIVED'","lifecycle='DRAFT'",'policy_version=?'],false,[$wb,$eb,$u,$version],1];
foreach ([['update',$version,$f,[$owner,$old,$editSlug,$update],'UPDATED'],['archive',$version,[],[$owner,$old,$archive],'ARCHIVED'],['update',1,$f,[$owner,$old],'CONFLICT'],['update',$version,$f,[$owner,$old,$duplicate],'CONFLICT'],['archive',1,[],[$owner,$missing],'DENIED'],['archive',1,[],[$denied],'DENIED']] as [$op,$v,$fields,$queue,$expected]) {
    $db=new EventPdo($queue);ck((new Store($db))->editDraft($d,$w,$e,$op,$v,$fields)===$expected);ck($db->queue===[]&&!$db->active&&end($db->log)==='commit');
}
$archived=$old;$archived[0]=["lifecycle='ARCHIVED'","visibility='PRIVATE'",'owner_user_id=?','FOR UPDATE'];
$archivedMissing=$archived;$archivedMissing[1]=false;
$restore=[["SET lifecycle='DRAFT'","lifecycle='ARCHIVED'",'index_opt_in=0','policy_version=?'],false,[$wb,$eb,$u,$version],1];
foreach ([[$version,[$owner,$archived,$restore],'RESTORED'],[1,[$owner,$archived],'CONFLICT'],[1,[$denied],'DENIED'],[1,[$owner,$archivedMissing],'DENIED']] as [$v,$queue,$expected]) {
    $db=new EventPdo($queue);ck((new Store($db))->editDraft($d,$w,$e,'restore',$v,[])===$expected);ck($db->queue===[]&&!$db->active&&end($db->log)==='commit');
}
$db=new EventPdo([]);reject(fn()=>(new Store($db))->editDraft($d,$w,$e,'restore',1,$f));ck($db->log===[]);
$readOwner=$owner;$readOwner[0]=['JOIN sessions','s.revoked_at IS NULL'];$row=['id'=>$e,'slug'=>'mi-fiesta','title'=>'Fiesta de José','lifecycle'=>'DRAFT','visibility'=>'PRIVATE','version'=>(string)$version];$list=[['WHERE workspace_id=? AND owner_user_id=?','LIMIT 501'],[$row],[$wb,$u],0];
$db=new EventPdo([$readOwner,$list]);ck((new Store($db))->listEvents($d,$w)===[$row]);ck($db->log[1]==='SET TRANSACTION ISOLATION LEVEL REPEATABLE READ, READ ONLY'&&$db->queue===[]);
$readDenied=$readOwner;$readDenied[1]=false;$db=new EventPdo([$readDenied]);ck((new Store($db))->listEvents($d,$w)===null);
foreach ([[$owner,$old,$editSlug,$update],[$owner,$old,$archive]] as $queue) {$db=new EventPdo($queue,false);try {(new Store($db))->editDraft($d,$w,$e,count($queue)===4?'update':'archive',$version,count($queue)===4?$f:[]);throw new LogicException('Expected failure');}catch(RuntimeException $ex){ck($ex->getMessage()==='Event operation not confirmed; reload before retry'&&end($db->log)==='rollback');}}
$db=new EventPdo([]);reject(fn()=>(new Store($db))->createEvent($d,'bad','mi-fiesta','Fiesta'));reject(fn()=>(new Store($db))->editDraft($d,$w,$e,'publish',1,[]));reject(fn()=>(new Store($db))->editDraft($d,$w,$e,'archive',E::MAX_VERSION,[]));ck($db->log===[]);
$db=new EventPdo([],true,false);try {(new Store($db))->listEvents($d,$w);throw new LogicException('Expected failure');}catch(RuntimeException){ck($db->log===['SELECT @@autocommit']);}
echo "$n owner event checks passed\n";
