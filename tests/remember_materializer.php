<?php
declare(strict_types=1);
foreach (['OwnerEvents','RememberPlanner','RememberRule','PdoRememberRules','RememberOccurrence','PdoRememberMaterializer'] as $class) require __DIR__.'/../src/Event/'.$class.'.php';
use Celebritte\Event\{RememberRule as R,RememberOccurrence as O,PdoRememberMaterializer as Store};
set_error_handler(static function(int $severity,string $message):never{throw new ErrorException($message,0,$severity);});
$n=0;function ck(bool $ok):void{global $n;if(!$ok)throw new RuntimeException('Assertion '.($n+1));++$n;}
function reject(callable $f):void{try{$f();throw new LogicException('Expected rejection');}catch(InvalidArgumentException){ck(true);}}
$w=str_repeat('a',32);$e=str_repeat('b',32);$rule=str_repeat('c',32);$recipient=str_repeat('d',32);$scope=[hex2bin($w),hex2bin($e)];
$f=array_replace(array_fill_keys(array_keys(R::FIELDS),''),['label'=>'Plan','mode'=>'absolute','zone'=>'UTC','fold'=>'reject','local'=>'2027-01-01T10:00:00','frequency'=>'daily','interval'=>'1','count'=>'3']);
$created='2026-12-30 12:00:00.000000';$enabled='2026-12-31 12:00:00.000000';$now='2027-01-01 10:00:00.000000';$id=O::id($w,$e,$rule,0);
$expected=[['id'=>$id,'ordinal'=>0,'plannedAt'=>$now]];
$due=fn(?array $fields=null,?string $c=null,?string $en=null,?string $n=null,int $version=1)=>O::due($w,$e,$rule,$version,$fields??$f,null,$c??$created,$en??$enabled,$n??$now);
ck($due()===$expected);ck($due($f,$created,$enabled,'2027-01-01 09:59:59.999999')===[]);
ck($due($f,$created,$enabled,'2027-01-01 10:14:59.999999')===$expected);ck($due($f,$created,$enabled,'2027-01-01 10:15:00.000000')===[]);
ck($due($f,$created,$now)===[]);ck($due($f,$created,'2027-01-01 09:59:59.999999')===$expected);
ck($due($f,$now,$enabled)===$expected);ck($due($f,'2027-01-01 10:00:00.000001',$enabled,'2027-01-01 10:00:01.000000')===[]);
ck($due(array_replace($f,['quietStart'=>'09:00','quietEnd'=>'11:00']))===[]);
ck($due($f,$created,$enabled,$now,2)===$expected);
ck(O::id($w,$e,$rule,1)!==$id&&O::id($w,$e,str_repeat('f',32),0)!==$id&&O::id(str_repeat('f',32),$e,$rule,0)!==$id);
$next=$due($f,$created,$enabled,'2027-01-02 10:00:00.000000');ck($next===[['id'=>O::id($w,$e,$rule,1),'ordinal'=>1,'plannedAt'=>'2027-01-02 10:00:00.000000']]);
$relative=array_replace($f,['mode'=>'relative','local'=>'','frequency'=>'','interval'=>'','count'=>'','anchorId'=>'event','offset'=>'-1','unit'=>'days']);
ck(O::due($w,$e,$rule,1,$relative,null,$created,$enabled,$now)===null);
ck(O::due($w,$e,$rule,1,$relative,'2027-01-02T10:00:00Z',$created,$enabled,$now)===$expected);
foreach (['2027-02-29 10:00:00.000000','2027-01-01T10:00:00Z','2027-01-01 10:00:00','2027-01-01 10:00:00.000000Z','1999-12-31 00:00:00.000000'] as $bad) reject(fn()=>O::clock($bad));
reject(fn()=>$due($f,$created,$enabled,$now,1000));reject(fn()=>$due($f,'2027-01-02 00:00:00.000000'));reject(fn()=>O::id($w,$e,$rule,366));
final class MaterialStatement extends PDOStatement{
    public function __construct(private mixed $value,private array $params=[],private int $affected=0){}
    public function execute(?array $params=null):bool{if($params!==$this->params)throw new RuntimeException('Wrong parameters');return true;}
    public function fetch(int $mode=PDO::FETCH_DEFAULT,int $cursorOrientation=PDO::FETCH_ORI_NEXT,int $cursorOffset=0):mixed{return $this->value;}
    public function fetchAll(int $mode=PDO::FETCH_DEFAULT,mixed ...$args):array{return $this->value;}
    public function fetchColumn(int $column=0):mixed{return $this->value;}
    public function rowCount():int{return $this->affected;}
}
final class MaterialPdo extends PDO{
    public bool $active=false;public array $log=[];
    public function __construct(public array $queue,private string $now,private bool $commitOk=true){}
    public function getAttribute(int $a):mixed{return match($a){PDO::ATTR_DRIVER_NAME=>'mysql',PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,default=>false};}
    public function inTransaction():bool{return $this->active;}
    public function query(string $query,?int $fetchMode=null,mixed ...$args):PDOStatement|false{
        if($query==='SELECT @@autocommit'&&!$this->active)return new MaterialStatement(1);
        if(str_contains($query,'UTC_TIMESTAMP(6)')&&$this->active)return new MaterialStatement($this->now);
        throw new RuntimeException('Unexpected clock query');
    }
    public function beginTransaction():bool{$this->active=true;$this->log[]='begin';return true;}
    public function commit():bool{$this->log[]='commit';if(!$this->commitOk)return false;$this->active=false;return true;}
    public function rollBack():bool{$this->active=false;$this->log[]='rollback';return true;}
    public function prepare(string $query,array $options=[]):PDOStatement|false{
        if(!$this->active||!$this->queue)throw new RuntimeException('Unexpected statement');[$fragments,$value,$params,$affected]=array_shift($this->queue);
        foreach($fragments as $fragment)if(!str_contains($query,$fragment))throw new RuntimeException('Wrong SQL');
        return new MaterialStatement($value,$params,$affected);
    }
}
$owner=[['JOIN organizer_remember_consent','c.enabled=1','c.email_digest=UNHEX(SHA2(u.email_key,256))','c.verified_at=u.email_verified_at','FOR UPDATE'],['recipientId'=>$recipient,'version'=>'3','enabledAt'=>$enabled],$scope,0];
$denied=$owner;$denied[1]=false;
$rows=[['MAX(version)','LIMIT 101'],[['id'=>$rule,'version'=>'1','rule_json'=>R::encode($f),'createdAt'=>$created]],[...$scope,...$scope],0];
$key=[...$scope,hex2bin($rule),0];$none=[['SELECT LOWER(HEX(occurrence_id))','FOR UPDATE'],false,$key,0];
$old=$none;$old[1]=$id;
$ins=[['INSERT INTO organizer_remember_occurrences'],false,[...$key,hex2bin($id),1,hex2bin($recipient),3,$now,null,$now],1];
$zero=['authorized'=>false,'rules'=>0,'blocked'=>0,'due'=>0,'created'=>0,'existing'=>0];
foreach([
    [[$denied],$zero],
    [[$owner,$rows,$none,$ins],array_replace($zero,['authorized'=>true,'rules'=>1,'due'=>1,'created'=>1])],
    [[$owner,$rows,$old],array_replace($zero,['authorized'=>true,'rules'=>1,'due'=>1,'existing'=>1])],
] as [$queue,$expectedResult]){$db=new MaterialPdo($queue,$now);ck((new Store($db))->materializeEvent($w,$e)===$expectedResult);ck(!$db->active&&$db->queue===[]&&end($db->log)==='commit');}
$relRows=$rows;$relRows[1][0]['rule_json']=R::encode($relative);
$anchor=[['organizer_event_timing_revisions','FOR UPDATE'],['start'=>'2027-01-02T10:00:00Z','zone'=>'UTC'],$scope,0];
$relIns=$ins;$relIns[2][9]='2027-01-02 10:00:00';
$db=new MaterialPdo([$owner,$relRows,$anchor,$none,$relIns],$now);ck((new Store($db,true))->materializeEvent($w,$e)['created']===1&&$db->queue===[]);
$db=new MaterialPdo([$owner,$relRows],$now);ck((new Store($db,false))->materializeEvent($w,$e)['blocked']===1&&$db->queue===[]);
$noAnchor=$anchor;$noAnchor[1]=false;$db=new MaterialPdo([$owner,$relRows,$noAnchor],$now);ck((new Store($db,true))->materializeEvent($w,$e)['blocked']===1&&$db->queue===[]);
$dead=$rows;$dead[1][0]['rule_json']=null;$db=new MaterialPdo([$owner,$dead],$now);ck((new Store($db))->materializeEvent($w,$e)['rules']===0&&$db->queue===[]);
$badOld=$old;$badOld[1]=str_repeat('f',32);$zeroIns=$ins;$zeroIns[3]=0;
foreach([[[$owner,$rows,$badOld],true],[[$owner,$rows,$none,$zeroIns],true],[[$owner,$rows,$none,$ins],false]] as [$queue,$commit]){
    $db=new MaterialPdo($queue,$now,$commit);try{(new Store($db))->materializeEvent($w,$e);throw new LogicException('Expected failure');}catch(RuntimeException $ex){ck($ex->getMessage()==='Remember materialization not confirmed; inspect before retry'&&end($db->log)==='rollback');}
}
// One legacy rule is blocked without preventing a valid rule in the same locked event.
$legacy=array_replace($f,['zone'=>'Asia/Tokyo','local'=>'2000-01-01T00:00:00','frequency'=>'once','count'=>'1']);
$legacyRow=['id'=>str_repeat('0',32),'version'=>'1','rule_json'=>json_encode($legacy,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES),'createdAt'=>$created];
$mixed=$rows;array_unshift($mixed[1],$legacyRow);
$db=new MaterialPdo([$owner,$mixed,$none,$ins],$now);
ck((new Store($db))->materializeEvent($w,$e)===array_replace($zero,['authorized'=>true,'rules'=>2,'blocked'=>1,'due'=>1,'created'=>1])&&!$db->queue);
$corrupt=$mixed;$corrupt[1][0]['rule_json']=' '.$legacyRow['rule_json'];
$db=new MaterialPdo([$owner,$corrupt],$now);
try{(new Store($db))->materializeEvent($w,$e);throw new LogicException('Expected rejection');}
catch(RuntimeException $ex){ck(end($db->log)==='rollback'&&$ex->getMessage()==='Remember materialization not confirmed; inspect before retry');}
echo "$n Remember due-window and materialization checks passed\n";
