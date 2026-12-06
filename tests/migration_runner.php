<?php
declare(strict_types=1);
require __DIR__ . '/../src/Infrastructure/MigrationPlan.php';
require __DIR__ . '/../src/Infrastructure/MigrationRunner.php';
require __DIR__ . '/../src/Infrastructure/PdoMigrationBackend.php';
use Celebritte\Infrastructure\{MigrationBackend, MigrationRunner};

/** Fake backend: validates orchestration, not SQL syntax or MariaDB behavior. */
final class FakeMigrationBackend implements MigrationBackend
{
    public array $rows = [], $calls = [], $tables = [];
    public bool $locked = false, $denyLock = false, $failBegin = false, $failFinish = false, $failVerify = false;
    public int $failAt = 0, $executions = 0;
    public function acquire(): void { $this->calls[]='acquire'; if ($this->denyLock) { throw new RuntimeException('busy'); } $this->locked=true; }
    public function release(): void { $this->calls[]='release'; $this->locked=false; }
    public function ledger(): array { $this->calls[]='ledger'; return $this->rows; }
    public function begin(string $name,string $sha256): void {
        $this->calls[]='begin'; if ($this->failBegin) { throw new RuntimeException('begin failed'); }
        $this->rows=[['name'=>$name,'sha256'=>$sha256,'state'=>'APPLYING']];
    }
    public function execute(string $statement): void {
        if (!$this->locked || $this->rows[0]['state']!=='APPLYING') { throw new LogicException('unsafe execution'); }
        $this->calls[]='execute'; ++$this->executions;
        if ($this->executions===$this->failAt) { throw new RuntimeException('simulated failure'); }
        preg_match('/^CREATE TABLE ([a-z_]+) /', $statement, $m); $this->tables[]=$m[1];
    }
    public function verifyTables(array $tables): void {
        $this->calls[]='verify'; if ($this->failVerify || $tables!==$this->tables) { throw new RuntimeException('schema mismatch'); }
    }
    public function finish(string $name,string $sha256,string $state): void {
        $this->calls[]=$state; if ($this->failFinish) { throw new RuntimeException('connection lost'); }
        if ($this->rows[0]!==['name'=>$name,'sha256'=>$sha256,'state'=>'APPLYING']) { throw new RuntimeException('unexpected transition'); }
        $this->rows[0]['state']=$state;
    }
}
$n=0;
function testMigration(bool $ok): void { global $n; ++$n; if (!$ok) { throw new RuntimeException('FAIL migration assertion '.$n); } }
function failMigration(callable $fn): void { try { $fn(); } catch (RuntimeException) { testMigration(true); return; } testMigration(false); }
$sql=file_get_contents(__DIR__.'/../database/migrations/001_identity_tenancy.sql');
$b=new FakeMigrationBackend(); $r=new MigrationRunner($b);
testMigration($r->run($sql)); testMigration($b->executions===9); testMigration($b->rows[0]['state']==='APPLIED');
testMigration($b->rows[0]['sha256']===hash('sha256',$sql)); testMigration(!$b->locked);
testMigration($b->calls===array_merge(['acquire','ledger','begin'],array_fill(0,9,'execute'),['verify','APPLIED','release']));
testMigration(!$r->run($sql)); testMigration($b->executions===9); testMigration(!$b->locked);
$b->tables=[]; failMigration(fn()=>$r->run($sql)); testMigration($b->executions===9); testMigration(!$b->locked);
$b=new FakeMigrationBackend(); $r=new MigrationRunner($b); failMigration(fn()=>$r->run($sql."\n")); testMigration($b->calls===[]);
$b->denyLock=true; failMigration(fn()=>$r->run($sql)); testMigration($b->calls===['acquire']); testMigration($b->executions===0);
$b=new FakeMigrationBackend(); $r=new MigrationRunner($b); $b->failBegin=true;
failMigration(fn()=>$r->run($sql)); testMigration($b->executions===0); testMigration(!$b->locked);
for ($i=1;$i<=9;++$i) {
    $b=new FakeMigrationBackend(); $b->failAt=$i; $r=new MigrationRunner($b);
    failMigration(fn()=>$r->run($sql)); testMigration($b->executions===$i); testMigration($b->rows[0]['state']==='FAILED'); testMigration(!$b->locked);
    failMigration(fn()=>$r->run($sql)); testMigration($b->executions===$i); testMigration(!$b->locked);
}
foreach (['failFinish','failVerify'] as $failure) {
    $b=new FakeMigrationBackend(); $b->$failure=true; $r=new MigrationRunner($b);
    failMigration(fn()=>$r->run($sql)); testMigration($b->executions===9);
    testMigration($b->rows[0]['state']===($failure==='failFinish'?'APPLYING':'FAILED')); testMigration(!$b->locked);
    failMigration(fn()=>$r->run($sql)); testMigration($b->executions===9);
}
$b=new FakeMigrationBackend(); $b->rows=[['name'=>'001_identity_tenancy.sql','sha256'=>str_repeat('0',64),'state'=>'APPLIED']];
failMigration(fn()=>(new MigrationRunner($b))->run($sql)); testMigration($b->executions===0); testMigration(!$b->locked);
echo "OK: $n migration runner assertions (fake backend)\n";
