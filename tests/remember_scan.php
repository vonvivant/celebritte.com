<?php
declare(strict_types=1);
foreach (['Billing/PaymentReconciliation','Event/OwnerEvents','Event/PdoRememberScan'] as $file) require __DIR__.'/../src/'.$file.'.php';
use Celebritte\Event\PdoRememberScan as Scan;
set_error_handler(static function(int $severity,string $message):never{throw new ErrorException($message,0,$severity);});
final class ScanStatement extends PDOStatement
{
    public function __construct(private mixed $value,private array $params=[],private int $affected=0){}
    public function execute(?array $params=null):bool{if($params!==$this->params)throw new RuntimeException('Wrong params');return true;}
    public function fetch(int $mode=PDO::FETCH_DEFAULT,int $cursorOrientation=PDO::FETCH_ORI_NEXT,int $cursorOffset=0):mixed{return $this->value;}
    public function fetchAll(int $mode=PDO::FETCH_DEFAULT,mixed ...$args):array{return $this->value;}
    public function fetchColumn(int $column=0):mixed{return $this->value;}
    public function rowCount():int{return $this->affected;}
}
final class ScanPdo extends PDO
{
    public array $log=[];
    public function __construct(public array $queue){}
    public function getAttribute(int $a):mixed{return match($a){PDO::ATTR_DRIVER_NAME=>'mysql',PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,default=>false};}
    public function inTransaction():bool{return false;}
    public function query(string $query,?int $fetchMode=null,mixed ...$args):PDOStatement|false{if($query!=='SELECT @@autocommit')throw new RuntimeException('Unexpected query');return new ScanStatement(1);}
    public function prepare(string $query,array $options=[]):PDOStatement|false{
        if(!$this->queue)throw new RuntimeException('Unexpected statement');[$fragments,$value,$params,$affected]=array_shift($this->queue);
        foreach($fragments as $fragment)if(!str_contains($query,$fragment))throw new RuntimeException('Wrong SQL: '.$fragment);
        $this->log[]=$query;return new ScanStatement($value,$params,$affected);
    }
}
$n=0;function ck(bool $ok):void{global $n;if(!$ok)throw new RuntimeException('Assertion '.($n+1));++$n;}
$merchant='sandbox-merchant';$scope=[$merchant,'sandbox'];$lock='celebr-remember-'.substr(hash('sha256',$merchant."\0sandbox"),0,40);
$acquire=[['GET_LOCK(?,0)'],1,[$lock],0];$release=[['RELEASE_LOCK(?)'],1,[$lock],0];
$w=str_repeat('a',32);$e=str_repeat('b',32);$next=str_repeat('c',32);
$first=['workspaceId'=>$w,'eventId'=>$e,'plan'=>1];$second=['workspaceId'=>$w,'eventId'=>$next,'plan'=>'0'];
$read=[['FROM organizer_remember_scan'],false,$scope,0];$init=[['INSERT INTO organizer_remember_scan'],false,$scope,1];
$empty=$read;$empty[1]=['workspaceId'=>null,'eventId'=>null,'version'=>'1'];
$page=[['organizer_remember_consent','d.merchant=? AND d.environment=?',"d.state IN ('PENDING','LEASED')",'ORDER BY c.workspace_id,c.event_id LIMIT 2'],[$first,$second],$scope,0];
$advance=[['UPDATE organizer_remember_scan','version=version+1','AND version=?'],false,[hex2bin($w),hex2bin($e),...$scope,1],1];
$factory=fn(ScanPdo $db)=>new Scan($db,$merchant,'sandbox');
$log=[];$process=static function(string $w,string $e,bool $plan)use(&$log):bool{$log[]=[$w,$e,$plan];return true;};
$db=new ScanPdo([$acquire,$read,$init,$page,$advance,$release]);
ck($factory($db)->run($process,1)===['visited'=>1,'wrapped'=>false,'paused'=>false]);
ck($log===[[$w,$e,true]]&&$db->queue===[]);
$stored=$read;$stored[1]=['workspaceId'=>$w,'eventId'=>$e,'version'=>'2'];
$following=$page;$following[0][]='c.workspace_id>?';$following[1]=[$second];$following[2]=[...$scope,hex2bin($w),hex2bin($w),hex2bin($e)];
$advanceNext=$advance;$advanceNext[2]=[hex2bin($w),hex2bin($next),...$scope,2];$wrap=$advance;$wrap[2]=[null,null,...$scope,3];
$db=new ScanPdo([$acquire,$stored,$following,$advanceNext,$wrap,$release]);
ck($factory($db)->run($process,1)===['visited'=>1,'wrapped'=>true,'paused'=>false]);
ck(end($log)===[$w,$next,false]&&$db->queue===[]);
$db=new ScanPdo([$acquire,$empty,$page,$advance,$release]);
ck($factory($db)->run(fn()=>false,1)===['visited'=>1,'wrapped'=>false,'paused'=>true]&&$db->queue===[]);
$none=$page;$none[1]=[];$reset=$advance;$reset[2]=[null,null,...$scope,1];
$db=new ScanPdo([$acquire,$empty,$none,$reset,$release]);ck($factory($db)->run($process,1)===['visited'=>0,'wrapped'=>true,'paused'=>false]&&$db->queue===[]);
$busy=$acquire;$busy[1]=0;$db=new ScanPdo([$busy]);try{$factory($db)->run($process,1);throw new LogicException('Expected failure');}catch(RuntimeException $ex){ck($ex->getMessage()==='Remember sweep already running or lock unavailable'&&$db->queue===[]);}
$bad=$page;$bad[1]=[$second,$first];$db=new ScanPdo([$acquire,$empty,$bad,$release]);$before=count($log);try{$factory($db)->run($process,1);throw new LogicException('Expected failure');}catch(RuntimeException $ex){ck($ex->getMessage()==='Invalid scan ordering'&&count($log)===$before&&$db->queue===[]);}
$lost=$advance;$lost[3]=0;$db=new ScanPdo([$acquire,$empty,$page,$lost,$release]);try{$factory($db)->run($process,1);throw new LogicException('Expected failure');}catch(RuntimeException $ex){ck($ex->getMessage()==='Sweep cursor not confirmed'&&$db->queue===[]);}
$db=new ScanPdo([$acquire,$empty,$page,$release]);try{$factory($db)->run(static fn()=>throw new RuntimeException('Uncertain event'),1);throw new LogicException('Expected failure');}catch(RuntimeException $ex){ck($ex->getMessage()==='Uncertain event'&&$db->queue===[]);}
foreach([0,21] as $limit){$db=new ScanPdo([]);try{$factory($db)->run($process,$limit);throw new LogicException('Expected failure');}catch(InvalidArgumentException){ck($db->log===[]);}}
echo "$n persistent Remember scan checks passed\n";
