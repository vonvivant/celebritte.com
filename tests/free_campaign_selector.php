<?php
declare(strict_types=1);
require __DIR__.'/../src/Billing/PdoFreeCampaignSelector.php';
use Celebritte\Billing\PdoFreeCampaignSelector;
set_error_handler(static function(int $severity,string $message):never{throw new ErrorException($message,0,$severity);});
final class CampaignStatement extends PDOStatement {
 public function __construct(private array $step){}
 public function execute(?array $params=null):bool{if($params!==$this->step[1])throw new LogicException('Wrong parameters');return true;}
 public function fetchColumn(int $column=0):mixed{return $this->step[2];}
 public function fetchAll(int $mode=PDO::FETCH_DEFAULT,mixed ...$args):array{return $this->step[2];}
}
final class CampaignPdo extends PDO {
 public bool $transaction=true;
 public function __construct(public array $steps){}
 public function getAttribute(int $attribute):mixed{return match($attribute){PDO::ATTR_DRIVER_NAME=>'mysql',PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,default=>false};}
 public function inTransaction():bool{return $this->transaction;}
 public function prepare(string $query,array $options=[]):PDOStatement|false{$step=array_shift($this->steps);if(!$step||!str_contains($query,$step[0]))throw new LogicException('Unexpected query');return new CampaignStatement($step);}
 public function query(string $query,?int $fetchMode=null,mixed ...$fetchModeArgs):PDOStatement|false{return $this->prepare($query);}
}
$n=0;function ck(bool $ok):void{global $n;if(!$ok)throw new RuntimeException('Assertion '.($n+1));++$n;}
function reject(callable $f):void{try{$f();}catch(InvalidArgumentException|RuntimeException){ck(true);return;}ck(false);}
$price=str_repeat('p',16);$workspace=str_repeat('w',16);$id=str_repeat('i',16);$now=1800000000;
$row=['id'=>$id,'valid_from'=>$now-1,'valid_until'=>$now+10,'max_grants'=>'10','max_per_workspace'=>'2','used_slots'=>'3'];
$flag=fn($value)=>['billing_free_switch WHERE id=1 FOR UPDATE',[],$value];
$clock=fn($value)=>['SELECT UNIX_TIMESTAMP()',[],$value];
$campaign=fn($rows)=>['LIMIT 2 FOR UPDATE',[$price,$now,$now],$rows];
$used=fn($value)=>['LIMIT 1 OFFSET 1 FOR UPDATE',[$id,$workspace],$value];
$call=function(array $steps)use($price,$workspace,$now):array{$db=new CampaignPdo($steps);$selector=new PdoFreeCampaignSelector($db);$r=$selector->select($price,$workspace,$now);if($db->steps)throw new LogicException('Unused queries');return $r;};
ck($call([$flag('0')])===['result'=>'DISABLED']);ck($call([$flag('1'),$clock($now),$campaign([])])===['result'=>'POLICY_UNAVAILABLE']);
ck($call([$flag('1'),$clock($now),$campaign([array_replace($row,['used_slots'=>'10'])])])===['result'=>'LIMIT']);
ck($call([$flag('1'),$clock($now),$campaign([$row]),$used(str_repeat('o',16))])===['result'=>'LIMIT']);
$out=$call([$flag(1),$clock($now),$campaign([$row]),$used(false),$clock($now+1)]);ck($out['result']==='OK'&&$out['policy']===$id&&$out['rule']['used_slots']===3&&$out['now']===$now+1);
ck($call([$flag(1),$clock($now),$campaign([$row]),$used(false),$clock($now+10)])===['result'=>'POLICY_UNAVAILABLE']);
reject(fn()=>$call([$flag(false)]));reject(fn()=>$call([$flag(1),$clock($now-1)]));reject(fn()=>$call([$flag(1),$clock($now),$campaign([$row,$row])]));
foreach(['max_grants'=>0,'max_per_workspace'=>11,'used_slots'=>11,'valid_until'=>$now,'valid_from'=>$now+1,'id'=>'bad'] as $k=>$v)reject(fn()=>$call([$flag(1),$clock($now),$campaign([array_replace($row,[$k=>$v])])]));
$db=new CampaignPdo([]);$s=new PdoFreeCampaignSelector($db);ck($s->connectionIs($db));$db->transaction=false;try{$s->select($price,$workspace,$now);ck(false);}catch(LogicException){ck(true);}$db->transaction=true;reject(fn()=>$s->select('bad',$workspace,$now));
echo "$n free campaign selector PDO-double checks passed\n";
