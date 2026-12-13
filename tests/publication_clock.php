<?php
declare(strict_types=1);
require __DIR__.'/../src/Publication/Policy.php';
require __DIR__.'/../src/Publication/PdoPublicationSnapshot.php';
use Celebritte\Publication\{EventState,GuestGrant,Lifecycle,Visibility,PdoPublicationSnapshot};
final class ClockStatement extends PDOStatement {
    public function __construct(private mixed $value){}
    public function fetchColumn(int $column=0):mixed{return $this->value;}
}
final class ClockPdo extends PDO {
    public bool $transaction=true;
    public mixed $time=1000;
    public function __construct(){}
    public function inTransaction():bool{return $this->transaction;}
    public function query(string $query,?int $fetchMode=null,mixed ...$fetchModeArgs):PDOStatement|false{
        if($query!=='SELECT UNIX_TIMESTAMP()')throw new LogicException('Unexpected query');
        return new ClockStatement($this->time);
    }
}
// Isolate the final read-clock contract from SQL entitlement lookup; never use in production.
$pdo=new ClockPdo();$r=new ReflectionClass(PdoPublicationSnapshot::class);$reader=$r->newInstanceWithoutConstructor();$r->getProperty('pdo')->setValue($reader,$pdo);
$n=0;function check(bool $ok):void{global $n;if(!$ok)throw new RuntimeException('check '.($n+1));++$n;}
function fails(callable $f):bool{try{$f();return false;}catch(RuntimeException|LogicException){return true;}}
$id=str_repeat('a',32);$public=new EventState($id,Lifecycle::Published,Visibility::Public,true,true,true,true,2);
$private=new EventState($id,Lifecycle::Published,Visibility::InviteOnly,true,true,false,false,2);
$s=['event'=>$public,'asOf'=>1000,'activeUntil'=>1100];$g=new GuestGrant($id,Visibility::InviteOnly,new DateTimeImmutable('@1050'),false,2);
check($reader->stillReadable($s));$pdo->time=1099;check($reader->stillReadable($s));$pdo->time=1100;check(!$reader->stillReadable($s));
$pdo->time='1000';check($reader->stillReadable($s));$s['event']=$private;check(!$reader->stillReadable($s));check($reader->stillReadable($s,$g));
$pdo->time=1049;check($reader->stillReadable($s,$g));$pdo->time=1050;check(!$reader->stillReadable($s,$g));
$pdo->time=1000;check(!$reader->stillReadable($s,new GuestGrant($id,Visibility::InviteOnly,new DateTimeImmutable('@1050'),true,2)));check(!$reader->stillReadable($s,new GuestGrant($id,Visibility::InviteOnly,new DateTimeImmutable('@1050'),false,1)));
check(!$reader->stillReadable(array_replace($s,['activeUntil'=>null]),$g));
$pdo->time=999;check(fails(fn()=>$reader->stillReadable($s,$g)));
foreach([null,false,0,-1,'01000','1.2',253402300800] as $bad){$pdo->time=$bad;check(fails(fn()=>$reader->clock()));}
$pdo->transaction=false;$pdo->time=1000;check(fails(fn()=>$reader->clock()));
echo "$n publication final clock checks passed\n";
