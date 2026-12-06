<?php
declare(strict_types=1);
foreach (['Credentials','PasswordReset','PdoPasswordResetStore'] as $file) {
    require __DIR__.'/../src/Identity/'.$file.'.php';
}
use Celebritte\Identity\{Credentials,PasswordReset,PasswordResetStore,PdoPasswordResetStore};
$n=0;
function checkReset(bool $ok): void { global $n; ++$n; if (!$ok) { throw new RuntimeException('FAIL reset assertion '.$n); } }
function rejectsReset(callable $fn,string $type): void { try { $fn(); } catch (Throwable $e) { checkReset($e instanceof $type); return; } checkReset(false); }
final class FakeResetStore implements PasswordResetStore {
    public bool $allow=true; public array $issued=[], $consumed=[];
    public function issue(string $userId,string $digest): bool { $this->issued[]=[$userId,$digest]; return $this->allow; }
    public function consume(string $digest,string $newHash): bool { $this->consumed[]=[$digest,$newHash]; return $this->allow; }
}
/** Statement spy verifies ordering and error handling, not MariaDB semantics. */
final class ResetPdoSpy extends PDO {
    public bool $active=false,$failCommit=false,$failBegin=false,$autocommit=true;
    public int $commits=0,$rollbacks=0,$failAt=0; public array $calls=[], $results=[];
    public function __construct() {}
    public function getAttribute(int $attribute): mixed { return match($attribute) { PDO::ATTR_DRIVER_NAME=>'mysql',PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,default=>false }; }
    public function inTransaction(): bool { return $this->active; }
    public function beginTransaction(): bool { if ($this->failBegin) { return false; } $this->active=true; return true; }
    public function commit(): bool { ++$this->commits; if ($this->failCommit) { return false; } $this->active=false; return true; }
    public function rollBack(): bool { ++$this->rollbacks; $this->active=false; return true; }
    public function prepare(string $query,array $options=[]): PDOStatement|false { return new ResetStatementSpy($this,$query); }
    public function query(string $query,?int $fetchMode=null,mixed ...$fetchModeArgs): PDOStatement|false {
        if ($query!=='SELECT @@autocommit') { throw new LogicException('unexpected query'); }
        return new ResetStatementSpy($this,$query,(int)$this->autocommit);
    }
}
final class ResetStatementSpy extends PDOStatement {
    public function __construct(private ResetPdoSpy $db,private string $sql,private mixed $result=null) {}
    public function execute(?array $params=null): bool {
        if (!$this->db->active) { throw new LogicException('outside transaction'); }
        $this->db->calls[]=[$this->sql,$params];
        if (count($this->db->calls)===$this->db->failAt) { throw new PDOException('synthetic private detail'); }
        if (!$this->db->results) { throw new LogicException('missing fixture'); }
        $this->result=array_shift($this->db->results); return true;
    }
    public function fetchColumn(int $column=0): mixed { return $this->result; }
    public function rowCount(): int { return (int)$this->result; }
}
$id=str_repeat('a',32); $user=hex2bin($id); $digest=str_repeat('b',32); $password='synthetic new password';
$store=new FakeResetStore(); $service=new PasswordReset($store);
$t=$service->issue($id); checkReset(is_string($t) && strlen($t)===64);
checkReset($store->issued===[[$id,Credentials::tokenDigest($t)]]);
checkReset($service->consume($t,$password)); [$d,$hash]=$store->consumed[0];
checkReset($d===Credentials::tokenDigest($t) && Credentials::verifyPassword($password,$hash));
foreach (['','abc',str_repeat('A',64),str_repeat('a',65),$t."\n"] as $bad) { checkReset(!$service->consume($bad,$password)); }
checkReset(count($store->consumed)===1); rejectsReset(fn()=>$service->consume($t,'short'),InvalidArgumentException::class);
checkReset(count($store->consumed)===1); rejectsReset(fn()=>$service->issue('bad'),InvalidArgumentException::class); checkReset(count($store->issued)===1);
$store->allow=false; checkReset($service->issue($id)===null); checkReset(!$service->consume($t,$password));
checkReset(count($store->issued)===2 && $store->issued[0][1]!==$store->issued[1][1]);
$db=new ResetPdoSpy(); $db->results=[$user,1,1]; $adapter=new PdoPasswordResetStore($db);
checkReset($adapter->issue($id,$digest)); checkReset($db->commits===1 && !$db->active && $db->rollbacks===0);
checkReset(count($db->calls)===3); checkReset(str_contains($db->calls[0][0],"state='ACTIVE' AND email_verified_at IS NOT NULL AND password_hash IS NOT NULL FOR UPDATE"));
checkReset($db->calls[0][1]===[$user]); checkReset(str_contains($db->calls[1][0],"purpose='RESET_PASSWORD' AND consumed_at IS NULL AND revoked_at IS NULL"));
checkReset($db->calls[1][1]===[$user]); checkReset(str_contains($db->calls[2][0],"'RESET_PASSWORD',UTC_TIMESTAMP(6),UTC_TIMESTAMP(6)+INTERVAL 30 MINUTE")); checkReset($db->calls[2][1]===[$digest,$user]);
$db=new ResetPdoSpy(); $db->results=[$user,$user,1,1,5,2]; checkReset((new PdoPasswordResetStore($db))->consume($digest,$hash));
checkReset(count($db->calls)===6 && $db->commits===1 && !$db->active);
checkReset(str_contains($db->calls[0][0],"purpose='RESET_PASSWORD'") && $db->calls[0][1]===[$digest]);
checkReset(str_contains($db->calls[1][0],'FOR UPDATE')); checkReset(str_contains($db->calls[2][0],"purpose='RESET_PASSWORD' AND consumed_at IS NULL AND revoked_at IS NULL AND expires_at>UTC_TIMESTAMP(6)"));
checkReset($db->calls[2][1]===[$digest,$user]); checkReset(str_contains($db->calls[3][0],'UPDATE users SET password_hash=?') && $db->calls[3][1]===[$hash,$user]);
checkReset($db->calls[4]===['UPDATE sessions SET revoked_at=UTC_TIMESTAMP(6) WHERE user_id=? AND revoked_at IS NULL',[$user]]);
checkReset(str_contains($db->calls[5][0],"purpose='RESET_PASSWORD'") && $db->calls[5][1]===[$user]);
foreach ([[false],[$user,false],[$user,$user,0]] as $fixture) { $db=new ResetPdoSpy(); $db->results=$fixture; checkReset(!(new PdoPasswordResetStore($db))->consume($digest,$hash)); checkReset(count($db->calls)===count($fixture) && $db->commits===1 && $db->rollbacks===0); }
foreach (['issue'=>[$user,1,1],'consume'=>[$user,$user,1,1,5,2]] as $method=>$fixture) {
    for ($i=1;$i<=count($fixture);++$i) { $db=new ResetPdoSpy(); $db->results=$fixture; $db->failAt=$i; $adapter=new PdoPasswordResetStore($db); $args=$method==='issue'?[$id,$digest]:[$digest,$hash];
        try { $adapter->$method(...$args); checkReset(false); } catch (RuntimeException $e) { checkReset($e->getMessage()==='Password reset not confirmed' && $e->getPrevious()===null); }
        checkReset(count($db->calls)===$i && $db->rollbacks===1 && $db->commits===0 && !$db->active);
    }
}
$db=new ResetPdoSpy(); $db->results=[$user,$user,1,0]; rejectsReset(fn()=>(new PdoPasswordResetStore($db))->consume($digest,$hash),RuntimeException::class); checkReset($db->rollbacks===1 && $db->commits===0);
$db=new ResetPdoSpy(); $db->results=[$user,$user,1,1,5,2]; $db->failCommit=true; rejectsReset(fn()=>(new PdoPasswordResetStore($db))->consume($digest,$hash),RuntimeException::class); checkReset($db->commits===1 && $db->rollbacks===1);
foreach (['failBegin','autocommit'] as $flag) { $db=new ResetPdoSpy(); $db->$flag=$flag==='failBegin'; rejectsReset(fn()=>(new PdoPasswordResetStore($db))->consume($digest,$hash),RuntimeException::class); checkReset($db->calls===[] && $db->rollbacks===0); }
$db=new ResetPdoSpy(); $db->active=true; rejectsReset(fn()=>(new PdoPasswordResetStore($db))->issue($id,$digest),LogicException::class); checkReset($db->active && $db->rollbacks===0 && $db->calls===[]);
$db=new ResetPdoSpy(); $adapter=new PdoPasswordResetStore($db); rejectsReset(fn()=>$adapter->consume('bad',$hash),InvalidArgumentException::class); rejectsReset(fn()=>$adapter->consume($digest,'bad'),InvalidArgumentException::class); rejectsReset(fn()=>$adapter->issue($id,'bad'),InvalidArgumentException::class); checkReset($db->calls===[]);
echo "OK: $n password reset assertions (fake PDO; no database)\n";
