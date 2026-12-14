<?php
declare(strict_types=1);
foreach (['PdoRememberConsent'] as $class) require __DIR__.'/../src/Event/'.$class.'.php';
use Celebritte\Event\PdoRememberConsent;

/** Scripted PDO: validates scope, SQL predicates, CAS and transaction ordering, not MariaDB semantics. */
final class ConsentStatement extends PDOStatement
{
    public function __construct(private mixed $value,private array $params=[],private int $affected=0) {}
    public function execute(?array $params=null): bool { if ($params!==$this->params) throw new RuntimeException('Parameters mismatch'); return true; }
    public function fetch(int $mode=PDO::FETCH_DEFAULT,int $cursorOrientation=PDO::FETCH_ORI_NEXT,int $cursorOffset=0): mixed { return $this->value; }
    public function fetchColumn(int $column=0): mixed { return $this->value; }
    public function rowCount(): int { return $this->affected; }
}
final class ConsentPdo extends PDO
{
    public bool $active=false;
    public array $log=[];
    public function __construct(public array $queue,private bool $commitOk=true,private bool $autocommit=true) {}
    public function getAttribute(int $attribute): mixed { return match($attribute){PDO::ATTR_DRIVER_NAME=>'mysql',PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,default=>false}; }
    public function inTransaction(): bool { return $this->active; }
    public function query(string $query,?int $fetchMode=null,mixed ...$fetchModeArgs): PDOStatement|false { $this->log[]=$query; return new ConsentStatement($this->autocommit?1:0); }
    public function beginTransaction(): bool { $this->active=true; $this->log[]='begin'; return true; }
    public function commit(): bool { $this->log[]='commit'; if (!$this->commitOk) return false; $this->active=false; return true; }
    public function rollBack(): bool { $this->active=false; $this->log[]='rollback'; return true; }
    public function prepare(string $query,array $options=[]): PDOStatement|false {
        $this->log[]=$query;
        if (!$this->queue) throw new RuntimeException('Unexpected query');
        [$fragments,$value,$params,$affected,$transaction]=array_shift($this->queue);
        if ($this->active!==$transaction) throw new RuntimeException('Wrong transaction state');
        foreach ($fragments as $fragment) if (!str_contains($query,$fragment)) throw new RuntimeException('SQL mismatch');
        return new ConsentStatement($value,$params,$affected);
    }
}
$n=0;
function check(bool $ok): void { global $n; if (!$ok) throw new RuntimeException('Assertion failed at '.($n+1)); ++$n; }
$w=str_repeat('a',32);$e=str_repeat('b',32);$u=str_repeat('c',32);$occ=str_repeat('d',32);$scope=[hex2bin($w),hex2bin($e)];$d=random_bytes(32);
$email='owner@example.invalid';$verified='2026-12-11 12:00:00.000000';$binding=[hex2bin($u),hash('sha256',$email,true),$verified];
$owner=[['JOIN sessions','s.revoked_at IS NULL',"m.role='OWNER'",'FOR UPDATE'],['recipientId'=>$u,'emailKey'=>$email,'verifiedAt'=>$verified],[...$scope,$d],0,true];
$none=[['SELECT version','FOR UPDATE'],false,$scope,0,true];$old=$none;$old[1]='9007199254740993';
$create=[['INSERT INTO organizer_remember_consent','IF(?=1,UTC_TIMESTAMP(6),NULL)'],false,[...$scope,...$binding,1,1],1,true];
$disable=[['UPDATE organizer_remember_consent','version=version+1','WHERE workspace_id=? AND event_id=? AND version=?'],false,[...$binding,0,0,...$scope,9007199254740993],1,true];
$denied=$owner;$denied[1]=false;
foreach ([['create',0,true,[$owner,$none,$create],'CREATED'],['update',9007199254740993,false,[$owner,$old,$disable],'UPDATED'],['create',0,true,[$owner,$old],'CONFLICT'],['update',1,true,[$owner,$old],'CONFLICT'],['update',1,false,[$owner,$none],'CONFLICT'],['create',0,true,[$denied],'DENIED']] as [$op,$v,$enabled,$queue,$result]) {
    $db=new ConsentPdo($queue);check((new PdoRememberConsent($db))->edit($d,$w,$e,$e,$op,$v,['enabled'=>$enabled])===$result);check($db->queue===[] && !$db->active && end($db->log)==='commit');
}
foreach ([[],['enabled'=>1],['enabled'=>'true'],['enabled'=>true,'address'=>'x']] as $fields) {
    try { PdoRememberConsent::values($fields);throw new LogicException('Expected rejection'); } catch (InvalidArgumentException) { check(true); }
}
foreach ([[$w,'delete',1],[$w,'create',0],[$e,'update',0],[$e,'create',1]] as [$id,$op,$v]) {
    $db=new ConsentPdo([]);try {(new PdoRememberConsent($db))->edit($d,$w,$e,$id,$op,$v,['enabled'=>true]);throw new LogicException('Expected rejection');} catch (InvalidArgumentException) {check($db->log===[]);}
}
$zero=$disable;$zero[3]=0;
foreach ([[[$owner,$old,$zero],true],[[$owner,$old,$disable],false]] as [$queue,$commit]) {
    $db=new ConsentPdo($queue,$commit);try {(new PdoRememberConsent($db))->edit($d,$w,$e,$e,'update',9007199254740993,['enabled'=>false]);throw new LogicException('Expected failure');} catch (RuntimeException $ex) {check(end($db->log)==='rollback' && $ex->getMessage()==='Remember choice not confirmed; reload before retry');}
}
$projection=[['c.email_digest=UNHEX(SHA2(u.email_key,256))','c.verified_at=u.email_verified_at','u.id=?'],false,[...$scope,hex2bin($u)],0,true];
foreach ([[false,['enabled'=>false,'version'=>'0']],[['version'=>'9007199254740993','enabled'=>'0'],['enabled'=>false,'version'=>'9007199254740993']],[['version'=>1,'enabled'=>1],['enabled'=>true,'version'=>'1']]] as [$row,$expected]) {
    $q=$projection;$q[1]=$row;$db=new ConsentPdo([$q]);$db->active=true;check((new PdoRememberConsent($db))->snapshot($w,$e,$u)===$expected && $db->active && $db->queue===[]);
}
$last=$old;$last[1]='999999999999999998';$lastDisable=$disable;$lastDisable[2][count($lastDisable[2])-1]=999999999999999998;
$db=new ConsentPdo([$owner,$last]);check((new PdoRememberConsent($db))->edit($d,$w,$e,$e,'update',999999999999999998,['enabled'=>true])==='LIMIT'&&$db->queue===[]);
$db=new ConsentPdo([$owner,$last,$lastDisable]);check((new PdoRememberConsent($db))->edit($d,$w,$e,$e,'update',999999999999999998,['enabled'=>false])==='UPDATED'&&$db->queue===[]);
echo "$n Remember-specific consent checks passed\n";
