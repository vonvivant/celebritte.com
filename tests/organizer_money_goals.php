<?php
declare(strict_types=1);
foreach (['GoalProgress','OrganizerMoneyGoals','PdoOrganizerMoneyGoals'] as $class) require __DIR__.'/../src/Event/'.$class.'.php';
use Celebritte\Event\{OrganizerMoneyGoals as G,PdoOrganizerMoneyGoals as Store};

// Scripted PDO asserts exact scope, parameters and transaction ordering; no SQL engine claim.
final class GoalStatement extends PDOStatement {
    public function __construct(private mixed $value,private array $params=[],private int $affected=0) {}
    public function execute(?array $params=null): bool { if ($params!==$this->params) throw new RuntimeException('Wrong parameters'); return true; }
    public function fetch(int $mode=PDO::FETCH_DEFAULT,int $cursorOrientation=PDO::FETCH_ORI_NEXT,int $cursorOffset=0): mixed { return $this->value; }
    public function fetchColumn(int $column=0): mixed { return $this->value; }
    public function rowCount(): int { return $this->affected; }
}
final class GoalPdo extends PDO {
    public bool $active=false; public array $log=[];
    public function __construct(public array $queue,private bool $commitOk=true,private bool $autocommit=true) {}
    public function getAttribute(int $attribute): mixed { return match($attribute){PDO::ATTR_DRIVER_NAME=>'mysql',PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,default=>false}; }
    public function inTransaction(): bool { return $this->active; }
    public function query(string $query,?int $fetchMode=null,mixed ...$fetchModeArgs): PDOStatement|false { $this->log[]=$query;return new GoalStatement($this->autocommit?1:0); }
    public function beginTransaction(): bool { $this->active=true;$this->log[]='begin';return true; }
    public function commit(): bool { $this->log[]='commit';if (!$this->commitOk) return false;$this->active=false;return true; }
    public function rollBack(): bool { $this->active=false;$this->log[]='rollback';return true; }
    public function prepare(string $query,array $options=[]): PDOStatement|false {
        $this->log[]=$query;if (!$this->active || !$this->queue) throw new RuntimeException('Unexpected query');
        [$fragments,$value,$params,$affected]=array_shift($this->queue);
        foreach ($fragments as $fragment) if (!str_contains($query,$fragment)) throw new RuntimeException('Wrong SQL');
        return new GoalStatement($value,$params,$affected);
    }
}
$n=0;
function ck(bool $ok): void { global $n; if (!$ok) throw new RuntimeException('Assertion '.($n+1)); ++$n; }
function reject(callable $f): void { try {$f();throw new LogicException('Expected rejection');} catch (InvalidArgumentException) {ck(true);} }
$f=['currency'=>'ARS','fundTarget'=>100000,'fundDeclared'=>25000,'cardUnit'=>2000,'cardQuantity'=>100,'cardDeclared'=>210000,'cardBasis'=>'family'];
$v=['ARS',100000,25000,2000,100,210000,'family'];
ck(G::values($f)===$v);ck(G::projection(null,0)===['version'=>'0','fields'=>null,'fundraising'=>null,'cards'=>null]);
$p=G::projection($f,1);ck($p['fields']===$f && $p['version']==='1');ck($p['fundraising']['basisPoints']===2500 && $p['fundraising']['remaining']===75000);ck($p['cards']['target']===200000 && $p['cards']['surplus']===10000 && $p['cards']['basis']==='family');
foreach (['ARS'=>2,'BRL'=>2,'CLP'=>0,'COP'=>2,'MXN'=>2,'PEN'=>2,'PYG'=>0,'USD'=>2,'UYU'=>2] as $c=>$exp) {ck(G::exponent($c)===$exp);ck(G::values(array_replace($f,['currency'=>$c]))[0]===$c);}
foreach (['currency'=>'ZZZ','fundTarget'=>0,'fundDeclared'=>-1,'cardUnit'=>1000000000000,'cardQuantity'=>1000001,'cardDeclared'=>1000000000001,'cardBasis'=>'guest'] as $k=>$bad) reject(fn()=>G::values(array_replace($f,[$k=>$bad])));
reject(fn()=>G::values($f+['payment'=>true]));reject(fn()=>G::values(array_replace($f,['fundDeclared'=>'1'])));reject(fn()=>G::projection($f,0));reject(fn()=>G::projection(null,1));reject(fn()=>G::projection($f,10001));reject(fn()=>G::exponent('ZZZ'));
ck(G::projection(array_replace($f,['fundTarget'=>null,'cardQuantity'=>0]),2)['cards']['target']===null);
$w=str_repeat('a',32);$e=str_repeat('b',32);$u=hex2bin(str_repeat('c',32));$d=random_bytes(32);$scope=[hex2bin($w),hex2bin($e)];
$owner=[['JOIN sessions','s.revoked_at IS NULL',"m.role='OWNER'",'FOR UPDATE'],$u,[...$scope,$d],0];$denied=$owner;$denied[1]=false;
$none=[['SELECT version,currency','FOR UPDATE'],false,$scope,0];$old=$none;$old[1]=['version'=>'1','currency'=>'ARS'];$limit=$old;$limit[1]['version']='10000';
$insert=[['INSERT INTO organizer_money_goal_revisions','actor_id','UTC_TIMESTAMP(6)'],false,[...$scope,1,$u,...$v],1];$next=$insert;$next[2][2]=2;
foreach ([['create',0,$f,[$owner,$none,$insert],'CREATED'],['update',1,$f,[$owner,$old,$next],'UPDATED'],['create',0,$f,[$owner,$old],'CONFLICT'],['update',2,$f,[$owner,$old],'CONFLICT'],['update',1,array_replace($f,['currency'=>'USD']),[$owner,$old],'CONFLICT'],['update',10000,$f,[$owner,$limit],'LIMIT'],['create',0,$f,[$denied],'DENIED']] as [$op,$version,$fields,$queue,$expected]) {
    $db=new GoalPdo($queue);ck((new Store($db))->edit($d,$w,$e,$e,$op,$version,$fields)===$expected);ck(!$db->active && $db->queue===[] && end($db->log)==='commit');
}
$zero=$next;$zero[3]=0;
foreach ([[[$owner,$old,$zero],true],[[$owner,$old,$next],false]] as [$queue,$commit]) {
    $db=new GoalPdo($queue,$commit);try {(new Store($db))->edit($d,$w,$e,$e,'update',1,$f);throw new LogicException('Expected failure');} catch (RuntimeException $ex) {ck($ex->getMessage()==='Goal revision not confirmed; reload before retry' && end($db->log)==='rollback');}
}
foreach ([[$w,'create',0],[$e,'delete',1],[$e,'update',0],[$e,'create',1]] as [$id,$op,$version]) {$db=new GoalPdo([]);reject(fn()=>(new Store($db))->edit($d,$w,$e,$id,$op,$version,$f));ck($db->log===[]);}
$row=array_replace($f,['fundTarget'=>'100000','fundDeclared'=>'25000','cardUnit'=>'2000','cardQuantity'=>'100','cardDeclared'=>'210000'])+['version'=>'1'];
foreach ([[false,G::projection(null,0)],[$row,$p]] as [$stored,$expected]) {$db=new GoalPdo([[['ORDER BY version DESC LIMIT 1'],$stored,$scope,0]]);$db->active=true;ck((new Store($db))->snapshot($w,$e)===$expected && $db->active && $db->queue===[]);}
$db=new GoalPdo([]);try {(new Store($db))->snapshot($w,$e);throw new RuntimeException('Expected failure');} catch (LogicException) {ck($db->log===[]);}
$db=new GoalPdo([],true,false);try {(new Store($db))->edit($d,$w,$e,$e,'create',0,$f);throw new LogicException('Expected failure');} catch (RuntimeException) {ck($db->log===['SELECT @@autocommit']);}
echo "$n organizer money goal checks passed\n";
