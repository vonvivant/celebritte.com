<?php
declare(strict_types=1);
foreach (['Credentials','ProfileSlug','Registration','PdoRegistrationStore','OwnerDraftAccess'] as $file) {
    require __DIR__ . '/../src/Identity/' . $file . '.php';
}
use Celebritte\Identity\{Credentials, EmailKey, OwnerDraftAccess, PdoRegistrationStore, Registration, RegistrationStore};

$n=0;
function checkRegistration(bool $ok): void { global $n; ++$n; if (!$ok) { throw new RuntimeException('FAIL registration assertion '.$n); } }
function rejectRegistration(callable $fn, string $type): void {
    try { $fn(); } catch (Throwable $e) { checkRegistration($e instanceof $type); return; }
    checkRegistration(false);
}
final class RecordingStore implements RegistrationStore {
    public array $rows=[];
    public bool $fail=false;
    public function create(string $userId,string $workspaceId,string $emailKey,string $passwordHash,string $slug,string $locale): void {
        if ($this->fail) { throw new RuntimeException('Synthetic store failure'); }
        $this->rows[]=func_get_args();
    }
}
// Transaction spy exercises adapter control flow; it is not a SQL engine.
final class FakeAccountPdo extends PDO {
    public bool $active=false, $failCommit=false, $failBegin=false;
    public int $attempts=0, $failAt=0, $commits=0, $rollbacks=0, $autocommit=1;
    public array $writes=[];
    public function __construct() {}
    public function getAttribute(int $attribute): mixed {
        return match ($attribute) { PDO::ATTR_DRIVER_NAME=>'mysql', PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, default=>false };
    }
    public function inTransaction(): bool { return $this->active; }
    public function beginTransaction(): bool { if ($this->failBegin) { return false; } $this->active=true; return true; }
    public function query(string $query,?int $fetchMode=null,mixed ...$args):PDOStatement|false {
        if($query!=='SELECT @@autocommit'||$this->active)throw new RuntimeException('Unexpected query');
        return new class($this->autocommit) extends PDOStatement{public function __construct(private int $value){}public function fetchColumn(int $column=0):mixed{return $this->value;}};
    }
    public function prepare(string $query, array $options=[]): PDOStatement|false { return new FakeAccountStatement($this,$query); }
    public function commit(): bool { ++$this->commits; if ($this->failCommit) { return false; } $this->active=false; return true; }
    public function rollBack(): bool { ++$this->rollbacks; $this->active=false; return true; }
}
final class FakeAccountStatement extends PDOStatement {
    public function __construct(private FakeAccountPdo $db,private string $sql) {}
    public function execute(?array $params=null): bool {
        if (!$this->db->active) { throw new LogicException('Write outside transaction'); }
        if (++$this->db->attempts===$this->db->failAt) { throw new PDOException('Synthetic private detail'); }
        $this->db->writes[]=[$this->sql,$params]; return true;
    }
    public function rowCount(): int { return 1; }
}
foreach (['ANA@Example.COM'=>'ana@example.com','a+b@example.com'=>'a+b@example.com','a.b@example.com'=>'a.b@example.com','a@xn--bcher-kva.de'=>'a@xn--bcher-kva.de'] as $input=>$key) {
    checkRegistration(EmailKey::normalize($input)===$key);
}
foreach (['','bad',' a@example.com','a@example.com ',"a\n@example.com",'mañana@example.com','a@bücher.de','"a"@example.com','a..b@example.com','a@example','a@-example.com',str_repeat('a',255).'@example.com'] as $bad) {
    rejectRegistration(fn()=>EmailKey::normalize($bad),InvalidArgumentException::class);
}
$store=new RecordingStore(); $service=new Registration($store); $pass='synthetic long password';
$result=$service->register('ANA@Example.com',$pass,'ana','es'); $row=$store->rows[0];
checkRegistration(array_keys($result)===['userId','workspaceId','slug']);
checkRegistration(preg_match('/\A[0-9a-f]{32}\z/',$result['userId'])===1);
checkRegistration(preg_match('/\A[0-9a-f]{32}\z/',$result['workspaceId'])===1);
checkRegistration($result['userId']!==$result['workspaceId']);
checkRegistration($row[0]===$result['userId'] && $row[1]===$result['workspaceId']);
checkRegistration($row[2]==='ana@example.com' && $row[4]==='ana' && $row[5]==='es');
checkRegistration($row[3]!==$pass && Credentials::verifyPassword($pass,$row[3]));
foreach ([['bad',$pass,'ana','es'],['ana@example.com',$pass,'admin','es'],['ana@example.com',$pass,'mail-preferences-lab','es'],['ana@example.com',$pass,'ana','fr'],['ana@example.com','short','ana','es']] as $bad) {
    rejectRegistration(fn()=>$service->register(...$bad),InvalidArgumentException::class);
    checkRegistration(count($store->rows)===1);
}
$store->fail=true; rejectRegistration(fn()=>$service->register('ana@example.com',$pass,'ana','pt'),RuntimeException::class);
checkRegistration(count($store->rows)===1);
$db=new FakeAccountPdo(); $adapter=new PdoRegistrationStore($db); $adapter->create(...$row);
checkRegistration($db->commits===1 && $db->rollbacks===0 && !$db->active);
checkRegistration(count($db->writes)===4);
foreach (['users','workspaces','memberships','profiles'] as $i=>$table) { checkRegistration(str_starts_with($db->writes[$i][0],'INSERT INTO '.$table.' ')); }
checkRegistration($db->writes[0][1]===[hex2bin($row[0]),$row[2],$row[3],$row[5]]);
checkRegistration(!str_contains($db->writes[0][0],'email_verified_at')&&!str_contains($db->writes[0][0],'state'));
checkRegistration($db->writes[1][1]===[hex2bin($row[1])]);
checkRegistration($db->writes[2][1]===[hex2bin($row[1]),hex2bin($row[0])]);
checkRegistration(str_contains($db->writes[2][0],"'OWNER','ACTIVE'"));
checkRegistration($db->writes[3][1]===[hex2bin($row[0]),hex2bin($row[1]),$row[4]]);
checkRegistration(!str_contains($db->writes[3][0],'public_opt_in'));
for ($i=1;$i<=4;++$i) {
    $db=new FakeAccountPdo(); $db->failAt=$i; $adapter=new PdoRegistrationStore($db);
    try { $adapter->create(...$row); checkRegistration(false); }
    catch (RuntimeException $e) { checkRegistration($e->getMessage()==='Account provisioning not confirmed' && $e->getPrevious()===null); }
    checkRegistration($db->attempts===$i && $db->commits===0 && $db->rollbacks===1 && !$db->active);
}
$db=new FakeAccountPdo(); $db->failCommit=true; rejectRegistration(fn()=>(new PdoRegistrationStore($db))->create(...$row),RuntimeException::class);
checkRegistration($db->commits===1 && $db->rollbacks===1);
$db=new FakeAccountPdo(); $db->failBegin=true; rejectRegistration(fn()=>(new PdoRegistrationStore($db))->create(...$row),RuntimeException::class);
checkRegistration($db->attempts===0 && $db->commits===0 && $db->rollbacks===0);
$db=new FakeAccountPdo(); $db->active=true; rejectRegistration(fn()=>(new PdoRegistrationStore($db))->create(...$row),LogicException::class);
checkRegistration($db->active && $db->attempts===0 && $db->rollbacks===0);
$db=new FakeAccountPdo(); $adapter=new PdoRegistrationStore($db); $bad=$row; $bad[3]='invalid-hash'; rejectRegistration(fn()=>$adapter->create(...$bad),InvalidArgumentException::class);
checkRegistration($db->attempts===0 && !$db->active);
$db=new FakeAccountPdo();$db->autocommit=0;rejectRegistration(fn()=>(new PdoRegistrationStore($db))->create(...$row),RuntimeException::class);
checkRegistration(!$db->active&&$db->attempts===0&&$db->commits===0&&$db->rollbacks===0);
$a=str_repeat('a',32); $b=str_repeat('b',32); $w=str_repeat('c',32); $x=str_repeat('d',32);
// Every combination of owner/workspace equality and five independent gates.
for ($bits=0;$bits<128;++$bits) {
    $f=fn(int $bit):bool=>($bits & (1<<$bit))!==0;
    $policy=new OwnerDraftAccess($a,$w,$f(0)?$a:$b,$f(1)?$w:$x,$f(2),$f(3),$f(4),$f(5),$f(6));
    checkRegistration($policy->allows()===($bits===127));
}
checkRegistration(!(new OwnerDraftAccess('bad',$w,'bad',$w,true,true,true,true,true))->allows());
echo "OK: $n registration and owner draft assertions (fake PDO; no database)\n";
