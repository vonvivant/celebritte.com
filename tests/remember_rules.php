<?php
declare(strict_types=1);
foreach (['OwnerEvents','RememberPlanner','RememberRule','PdoRememberRules'] as $class) require __DIR__.'/../src/Event/'.$class.'.php';
use Celebritte\Event\{RememberRule as R,PdoRememberRules as Store};
set_error_handler(static function(int $severity,string $message):never{throw new ErrorException($message,0,$severity);});
$n=0;function ck(bool $ok):void{global $n;if(!$ok)throw new RuntimeException('Assertion '.($n+1));++$n;}
function reject(callable $f):void{try{$f();throw new LogicException('Expected rejection');}catch(InvalidArgumentException|JsonException){ck(true);}}
$f=array_replace(array_fill_keys(array_keys(R::FIELDS),''),['label'=>'Cuenta regresiva','mode'=>'absolute','zone'=>'UTC','fold'=>'reject','local'=>'2027-01-01T10:00:00','frequency'=>'daily','interval'=>'1','count'=>'2']);
$rel=array_replace($f,['mode'=>'relative','zone'=>'America/Argentina/Buenos_Aires','local'=>'','frequency'=>'','interval'=>'','count'=>'','anchorId'=>'event','offset'=>'-90','unit'=>'days']);
$json=R::encode($f);ck(R::decode($json)===$f);ck(R::encode(array_reverse($f,true))===$json);
ck(array_column(R::occurrences($f),'utc')===['2027-01-01T10:00:00Z','2027-01-02T10:00:00Z']);
ck(R::occurrences($rel)===null);ck(R::occurrences($rel,'2027-06-15T21:30:00Z')[0]['utc']==='2027-03-17T21:30:00Z');
ck(R::occurrences($rel,'2027-06-16T21:30:00Z')[0]['utc']==='2027-03-18T21:30:00Z');
foreach (['label'=>' ','mode'=>'bad','zone'=>'-03:00','fold'=>'bad','quietStart'=>'12:00','local'=>'2027-02-29T10:00:00','frequency'=>'bad','interval'=>'0','count'=>'367','anchorId'=>'event','offset'=>'1','unit'=>'days'] as $k=>$v)reject(fn()=>R::values(array_replace($f,[$k=>$v])));
foreach ([['anchorId'=>'../'],['offset'=>'-0'],['unit'=>'weeks'],['local'=>'2027-01-01T10:00:00'],['offset'=>'-367']] as $bad)reject(fn()=>R::values(array_replace($rel,$bad)));
reject(fn()=>R::values($f+['recipient'=>'external']));reject(fn()=>R::values(array_replace($f,['label'=>str_repeat('a',161)])));reject(fn()=>R::decode(' '.$json));reject(fn()=>R::decode('{'));
$id=str_repeat('d',32);$row=['id'=>$id,'version'=>'1','fields'=>$f];ck(R::projection([$row])===[$row]);reject(fn()=>R::projection([$row,$row]));reject(fn()=>R::projection([array_replace($row,['version'=>'0'])]));reject(fn()=>R::projection([array_replace($row,['version'=>'1001'])]));
final class RuleStatement extends PDOStatement{
    public function __construct(private mixed $value,private array $params=[],private int $affected=0){}
    public function execute(?array $params=null):bool{if($params!==$this->params)throw new RuntimeException('Wrong parameters');return true;}
    public function fetch(int $mode=PDO::FETCH_DEFAULT,int $cursorOrientation=PDO::FETCH_ORI_NEXT,int $cursorOffset=0):mixed{return $this->value;}
    public function fetchAll(int $mode=PDO::FETCH_DEFAULT,mixed ...$args):array{return $this->value;}
    public function fetchColumn(int $column=0):mixed{return $this->value;}
    public function rowCount():int{return $this->affected;}
}
final class RulePdo extends PDO{
    public bool $active=false;public array $log=[];
    public function __construct(public array $queue,private bool $commitOk=true){}
    public function getAttribute(int $a):mixed{return match($a){PDO::ATTR_DRIVER_NAME=>'mysql',PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,default=>false};}
    public function inTransaction():bool{return $this->active;}
    public function query(string $query,?int $fetchMode=null,mixed ...$args):PDOStatement|false{if($query!=='SELECT @@autocommit')throw new RuntimeException('Unexpected query');return new RuleStatement(1);}
    public function beginTransaction():bool{$this->active=true;$this->log[]='begin';return true;}
    public function commit():bool{$this->log[]='commit';if(!$this->commitOk)return false;$this->active=false;return true;}
    public function rollBack():bool{$this->active=false;$this->log[]='rollback';return true;}
    public function prepare(string $query,array $options=[]):PDOStatement|false{
        if(!$this->active||!$this->queue)throw new RuntimeException('Unexpected statement');[$fragments,$value,$params,$affected]=array_shift($this->queue);
        foreach($fragments as $fragment)if(!str_contains($query,$fragment))throw new RuntimeException('Wrong SQL');
        return new RuleStatement($value,$params,$affected);
    }
}
$w=str_repeat('a',32);$e=str_repeat('b',32);$actor=hex2bin(str_repeat('c',32));$digest=random_bytes(32);$scope=[hex2bin($w),hex2bin($e)];$key=[...$scope,hex2bin($id)];
$owner=[['JOIN sessions','FOR UPDATE'],$actor,[...$scope,$digest],0];$denied=$owner;$denied[1]=false;
$none=[['SELECT version,rule_json','FOR UPDATE'],false,$key,0];$old=$none;$old[1]=['version'=>'1','rule_json'=>$json];$dead=$old;$dead[1]['rule_json']=null;
$count=[['COUNT(DISTINCT rule_id)'],'0',$scope,0];$full=$count;$full[1]='100';
$ins=[['INSERT INTO organizer_remember_rule_revisions'],false,[...$key,1,$actor,$json],1];$next=$ins;$next[2][3]=2;$del=$next;$del[2][5]=null;
$anchor=[['organizer_event_timing_revisions','FOR UPDATE'],['start'=>'2027-06-15T21:30:00Z','zone'=>$rel['zone']],$scope,0];$noAnchor=$anchor;$noAnchor[1]=false;
$relIns=$ins;$relIns[2][5]=R::encode($rel);
$last=$old;$last[1]['version']='999';$lastDel=$del;$lastDel[2][3]=1000;
foreach([
    ['create',0,$f,[$owner,$none,$count,$ins],'CREATED'],
    ['update',1,$f,[$owner,$old,$next],'UPDATED'],
    ['delete',1,[],[$owner,$old,$del],'DELETED'],
    ['create',0,$f,[$owner,$dead],'CONFLICT'],
    ['update',1,$f,[$owner,$dead],'DENIED'],
    ['update',2,$f,[$owner,$old],'CONFLICT'],
    ['create',0,$f,[$owner,$none,$full],'LIMIT'],
    ['create',0,$f,[$denied],'DENIED'],
    ['create',0,$rel,[$owner,$none,$count,$anchor,$relIns],'CREATED'],
    ['create',0,$rel,[$owner,$none,$count,$noAnchor],'CONFLICT'],
    ['update',999,$f,[$owner,$last],'LIMIT'],
    ['delete',999,[],[$owner,$last,$lastDel],'DELETED'],
] as [$op,$version,$fields,$queue,$expected]){
    $db=new RulePdo($queue);ck((new Store($db,true))->edit($digest,$w,$e,$id,$op,$version,$fields)===$expected);ck(!$db->active&&$db->queue===[]&&end($db->log)==='commit');
}
$db=new RulePdo([$owner,$none,$count]);ck((new Store($db,false))->edit($digest,$w,$e,$id,'create',0,$rel)==='CONFLICT'&&!$db->queue);
$db=new RulePdo([$owner,$old,$next],false);try{(new Store($db))->edit($digest,$w,$e,$id,'update',1,$f);throw new LogicException('Expected failure');}catch(RuntimeException $ex){ck(end($db->log)==='rollback'&&$ex->getMessage()==='Rule mutation not confirmed; reload before retry');}
$rows=[['id'=>$id,'version'=>'1','rule_json'=>$json],['id'=>str_repeat('e',32),'version'=>'2','rule_json'=>null]];
$db=new RulePdo([[['MAX(version)','LIMIT 101'],$rows,[...$scope,...$scope],0]]);$db->active=true;ck((new Store($db))->snapshot($w,$e)===[$row]&&$db->active&&!$db->queue);
// Stored before the UTC boundary fix: valid civil date, invalid resolved UTC ledger year.
$legacy=array_replace($f,['zone'=>'Asia/Tokyo','local'=>'2000-01-01T00:00:00','frequency'=>'once','count'=>'1']);
$legacyJson=json_encode($legacy,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
reject(fn()=>R::encode($legacy));reject(fn()=>R::decode($legacyJson));reject(fn()=>R::occurrences($legacy));
ck(R::decodeForRepair($legacyJson)===$legacy);
ck(R::decodeForRepair($json)===$f);
reject(fn()=>R::decodeForRepair(' '.$legacyJson));
reject(fn()=>R::decodeForRepair(json_encode(array_replace($legacy,['label'=>' ']),JSON_THROW_ON_ERROR)));
reject(fn()=>R::decodeForRepair(json_encode(array_replace($legacy,['frequency'=>'bad']),JSON_THROW_ON_ERROR)));
$legacyRow=array_replace($row,['fields'=>$legacy]);
ck(R::projection([$legacyRow])===[$legacyRow]);
$legacyRows=$rows;$legacyRows[0]['rule_json']=$legacyJson;
$db=new RulePdo([[['MAX(version)','LIMIT 101'],$legacyRows,[...$scope,...$scope],0]]);$db->active=true;
ck((new Store($db))->snapshot($w,$e)===[$legacyRow]&&$db->active&&!$db->queue);
$legacyOld=$old;$legacyOld[1]['rule_json']=$legacyJson;
foreach([['update',$f,$next,'UPDATED'],['delete',[],$del,'DELETED']] as [$op,$fields,$write,$expected]){
    $db=new RulePdo([$owner,$legacyOld,$write]);
    ck((new Store($db))->edit($digest,$w,$e,$id,$op,1,$fields)===$expected&&!$db->active&&!$db->queue);
}
$db=new RulePdo([$owner,$legacyOld]);
ck((new Store($db))->edit($digest,$w,$e,$id,'delete',2,[])==='CONFLICT'&&!$db->queue);
reject(fn()=>(new Store(new RulePdo([])))->edit($digest,$w,$e,$id,'create',0,$legacy));
echo "$n Remember rules and scripted PDO checks passed\n";
