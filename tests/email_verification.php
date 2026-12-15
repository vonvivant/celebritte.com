<?php
declare(strict_types=1);
foreach (['Credentials','EmailVerification','PdoEmailVerificationStore'] as $file) {
    require __DIR__.'/../src/Identity/'.$file.'.php';
}
use Celebritte\Identity\{Credentials,EmailVerification,EmailVerificationStore,PdoEmailVerificationStore};
$n=0;
function checkVerification(bool $ok): void { global $n; ++$n; if (!$ok) { throw new RuntimeException('FAIL verification assertion '.$n); } }
function rejectsVerification(callable $fn,string $type): void { try { $fn(); } catch (Throwable $e) { checkVerification($e instanceof $type); return; } checkVerification(false); }
final class FakeVerificationStore implements EmailVerificationStore {
    public bool $accept=true; public array $issued=[], $consumed=[];
    public function issue(string $userId,string $digest): bool { $this->issued[]=[$userId,$digest]; return $this->accept; }
    public function consume(string $digest): bool { $this->consumed[]=$digest; return $this->accept; }
}
/** Scripted statement results exercise call ordering, predicates and transaction control, not SQL. */
final class VerificationPdoSpy extends PDO {
    public bool $active=false,$failCommit=false,$failBegin=false;
    public int $commits=0,$rollbacks=0,$failAt=0,$autocommit=1; public array $calls=[], $results=[];
    public function __construct() {}
    public function getAttribute(int $attribute): mixed { return match($attribute) { PDO::ATTR_DRIVER_NAME=>'mysql',PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,default=>false }; }
    public function inTransaction(): bool { return $this->active; }
    public function beginTransaction(): bool { if ($this->failBegin) { return false; } $this->active=true; return true; }
    public function commit(): bool { ++$this->commits; if ($this->failCommit) { return false; } $this->active=false; return true; }
    public function rollBack(): bool { ++$this->rollbacks; $this->active=false; return true; }
    public function query(string $query,?int $fetchMode=null,mixed ...$args):PDOStatement|false {
        if($query!=='SELECT @@autocommit'||$this->active)throw new RuntimeException('Unexpected query');
        return new class($this->autocommit) extends PDOStatement{public function __construct(private int $value){}public function fetchColumn(int $column=0):mixed{return $this->value;}};
    }
    public function prepare(string $query,array $options=[]): PDOStatement|false { return new VerificationStatementSpy($this,$query); }
}
final class VerificationStatementSpy extends PDOStatement {
    private mixed $result;
    public function __construct(private VerificationPdoSpy $db,private string $sql) {}
    public function execute(?array $params=null): bool {
        if (!$this->db->active) { throw new LogicException('outside transaction'); }
        $this->db->calls[]=[$this->sql,$params];
        if (count($this->db->calls)===$this->db->failAt) { throw new PDOException('synthetic sensitive detail'); }
        if (!$this->db->results) { throw new LogicException('missing test fixture'); }
        $this->result=array_shift($this->db->results); return true;
    }
    public function fetchColumn(int $column=0): mixed { return $this->result; }
    public function rowCount(): int { return (int)$this->result; }
}
$id=str_repeat('a',32); $user=hex2bin($id); $digest=str_repeat('b',32);
$store=new FakeVerificationStore(); $service=new EmailVerification($store);
$t=$service->issue($id); checkVerification(is_string($t) && strlen($t)===64);
checkVerification($store->issued===[[$id,Credentials::tokenDigest($t)]]);
checkVerification($service->consume($t)); checkVerification($store->consumed===[Credentials::tokenDigest($t)]);
foreach (['','abc',str_repeat('A',64),str_repeat('a',65),$t."\n"] as $bad) { checkVerification(!$service->consume($bad)); }
checkVerification(count($store->consumed)===1); rejectsVerification(fn()=>$service->issue('bad'),InvalidArgumentException::class);
$store->accept=false; checkVerification($service->issue($id)===null); checkVerification(!$service->consume($t));
checkVerification(count($store->issued)===2 && $store->issued[0][1]!==$store->issued[1][1]);
$db=new VerificationPdoSpy(); $db->results=[$user,1,1]; $adapter=new PdoEmailVerificationStore($db);
checkVerification($adapter->issue($id,$digest)); checkVerification($db->commits===1 && !$db->active && $db->rollbacks===0);
checkVerification(count($db->calls)===3); checkVerification(str_contains($db->calls[0][0],"state='ACTIVE' AND email_verified_at IS NULL FOR UPDATE"));
checkVerification($db->calls[0][1]===[$user]); checkVerification(str_contains($db->calls[1][0],"purpose='VERIFY_EMAIL' AND consumed_at IS NULL AND revoked_at IS NULL"));
checkVerification($db->calls[1][1]===[$user]); checkVerification(str_contains($db->calls[2][0],"'VERIFY_EMAIL',UTC_TIMESTAMP(6),UTC_TIMESTAMP(6)+INTERVAL 24 HOUR")); checkVerification($db->calls[2][1]===[$digest,$user]);
$db=new VerificationPdoSpy(); $db->results=[false]; checkVerification(!(new PdoEmailVerificationStore($db))->issue($id,$digest)); checkVerification(count($db->calls)===1 && $db->commits===1);
$db=new VerificationPdoSpy(); $db->results=[$user,$user,1,1,1]; checkVerification((new PdoEmailVerificationStore($db))->consume($digest));
checkVerification(count($db->calls)===5 && $db->commits===1 && !$db->active);
checkVerification(str_contains($db->calls[0][0],"purpose='VERIFY_EMAIL'") && $db->calls[0][1]===[$digest]);
checkVerification(str_contains($db->calls[1][0],'FOR UPDATE')); checkVerification(str_contains($db->calls[2][0],"purpose='VERIFY_EMAIL' AND consumed_at IS NULL AND revoked_at IS NULL AND expires_at>UTC_TIMESTAMP(6)"));
checkVerification($db->calls[2][1]===[$digest,$user]); checkVerification(str_contains($db->calls[3][0],"state='ACTIVE' AND email_verified_at IS NULL"));
checkVerification(str_contains($db->calls[4][0],"purpose='VERIFY_EMAIL' AND consumed_at IS NULL AND revoked_at IS NULL"));
foreach ([[false],[$user,false],[$user,$user,0]] as $fixture) { $db=new VerificationPdoSpy(); $db->results=$fixture; checkVerification(!(new PdoEmailVerificationStore($db))->consume($digest)); checkVerification(count($db->calls)===count($fixture) && $db->commits===1 && $db->rollbacks===0); }
foreach (['issue'=>[$user,1,1],'consume'=>[$user,$user,1,1,1]] as $method=>$fixture) {
    for ($i=1;$i<=count($fixture);++$i) { $db=new VerificationPdoSpy(); $db->results=$fixture; $db->failAt=$i; $adapter=new PdoEmailVerificationStore($db); $args=$method==='issue'?[$id,$digest]:[$digest];
        try { $adapter->$method(...$args); checkVerification(false); } catch (RuntimeException $e) { checkVerification($e->getMessage()==='Verification operation not confirmed' && $e->getPrevious()===null); }
        checkVerification(count($db->calls)===$i && $db->rollbacks===1 && $db->commits===0 && !$db->active);
    }
}
foreach ([['issue',[$user,1,0]],['consume',[$user,$user,1,0]]] as [$method,$fixture]) { $db=new VerificationPdoSpy(); $db->results=$fixture; $adapter=new PdoEmailVerificationStore($db); $args=$method==='issue'?[$id,$digest]:[$digest]; rejectsVerification(fn()=>$adapter->$method(...$args),RuntimeException::class); checkVerification($db->rollbacks===1 && $db->commits===0); }
$db=new VerificationPdoSpy(); $db->results=[$user,1,1]; $db->failCommit=true; rejectsVerification(fn()=>(new PdoEmailVerificationStore($db))->issue($id,$digest),RuntimeException::class); checkVerification($db->commits===1 && $db->rollbacks===1);
$db=new VerificationPdoSpy(); $db->failBegin=true; rejectsVerification(fn()=>(new PdoEmailVerificationStore($db))->consume($digest),RuntimeException::class); checkVerification($db->calls===[] && $db->rollbacks===0);
$db=new VerificationPdoSpy(); $db->active=true; rejectsVerification(fn()=>(new PdoEmailVerificationStore($db))->issue($id,$digest),LogicException::class); checkVerification($db->active && $db->rollbacks===0 && $db->calls===[]);
$db=new VerificationPdoSpy(); $adapter=new PdoEmailVerificationStore($db); checkVerification(!$adapter->consume('bad')); rejectsVerification(fn()=>$adapter->issue($id,'bad'),InvalidArgumentException::class); checkVerification($db->calls===[]);
// A lost commit acknowledgement during consumption must never return a successful verification.
$db=new VerificationPdoSpy(); $db->results=[$user,$user,1,1,1]; $db->failCommit=true;
$adapter=new PdoEmailVerificationStore($db);
try { $adapter->consume($digest); checkVerification(false); }
catch (RuntimeException $e) { checkVerification($e->getMessage()==='Verification operation not confirmed' && $e->getPrevious()===null); }
checkVerification(count($db->calls)===5 && $db->commits===1);
checkVerification($db->rollbacks===1 && !$db->active);
// Invalid identifier cannot reach the store or trigger a token issuance.
$before=count($store->issued); rejectsVerification(fn()=>$service->issue(str_repeat('A',32)),InvalidArgumentException::class);
checkVerification(count($store->issued)===$before);
foreach(['issue','consume'] as $op){
    $db=new VerificationPdoSpy();$db->autocommit=0;$adapter=new PdoEmailVerificationStore($db);
    rejectsVerification(fn()=>$adapter->$op(...($op==='issue'?[$id,$digest]:[$digest])),RuntimeException::class);
    checkVerification(!$db->active&&$db->calls===[]&&$db->commits===0&&$db->rollbacks===0);
}
echo "OK: $n email verification assertions (fake PDO; no database)\n";
