<?php
declare(strict_types=1);
foreach (['NotificationIntent','OutboxPolicy','OrganizerOutboxWorker','PdoOrganizerOutbox'] as $class) require __DIR__.'/../src/Event/'.$class.'.php';
use Celebritte\Event\{NotificationIntent,PdoOrganizerOutbox};

// Scripted PDO tests: assert query scope, fencing, commit and errors, not engine semantics.
final class OutboxStatement extends PDOStatement
{
    public function __construct(private mixed $value,private Closure $verify,private int $affected=0) {}
    public function execute(?array $params=null): bool { ($this->verify)($params); return true; }
    public function fetch(int $mode=PDO::FETCH_DEFAULT,int $cursorOrientation=PDO::FETCH_ORI_NEXT,int $cursorOffset=0): mixed { return $this->value; }
    public function fetchColumn(int $column=0): mixed { return $this->value; }
    public function rowCount(): int { return $this->affected; }
}
final class OutboxPdo extends PDO
{
    public bool $active=false;
    public array $log=[];
    public function __construct(public array $queue,public bool $commitOk=true,public bool $autocommit=true) {}
    public function getAttribute(int $attribute): mixed { return match($attribute) { PDO::ATTR_DRIVER_NAME=>'mysql',PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,default=>false }; }
    public function inTransaction(): bool { return $this->active; }
    public function query(string $query,?int $fetchMode=null,mixed ...$fetchModeArgs): PDOStatement|false { $this->log[]=$query; return new OutboxStatement($this->autocommit?1:0,static fn($p)=>null); }
    public function beginTransaction(): bool { $this->active=true; $this->log[]='begin'; return true; }
    public function commit(): bool { $this->log[]='commit'; if (!$this->commitOk) return false; $this->active=false; return true; }
    public function rollBack(): bool { $this->active=false; $this->log[]='rollback'; return true; }
    public function prepare(string $query,array $options=[]): PDOStatement|false {
        $this->log[]=$query;
        if (!$this->queue) throw new RuntimeException('Unexpected query');
        [$fragments,$value,$params,$affected,$transaction]=array_shift($this->queue);
        if ($this->active!==$transaction) throw new RuntimeException('Incorrect transaction state');
        foreach ($fragments as $fragment) if (!str_contains($query,$fragment)) throw new RuntimeException('Unexpected SQL');
        return new OutboxStatement($value,static function($actual) use ($params) { if ($actual!==$params) throw new RuntimeException('Wrong parameters'); },$affected);
    }
}
$n=0;
function check(bool $ok): void { global $n; if (!$ok) throw new RuntimeException('Assertion failed'); ++$n; }
$intent=NotificationIntent::build(str_repeat('a',32),str_repeat('b',32),str_repeat('c',32),str_repeat('d',32),'rsvp.confirmed','es');
$key=$intent['key']; $lease=[hex2bin($key),3,2];
$row=$intent+['attempts'=>'1','generation'=>'2'];
$select=[['FROM organizer_outbox','attempts<6','FOR UPDATE'],$row,[],0,true];
$update=[["state='LEASED'",'attempts=attempts+1','lease_generation=lease_generation+1','INTERVAL 120 SECOND'],false,[hex2bin($key),1,2],1,true];
$db=new OutboxPdo([$select,$update]);
check((new PdoOrganizerOutbox($db))->claim()===$intent+['attempt'=>2,'generation'=>3]);
check(!$db->active && end($db->log)==='commit' && $db->queue===[]);
$empty=$select; $empty[1]=false; $db=new OutboxPdo([$empty]);
check((new PdoOrganizerOutbox($db))->claim()===null && end($db->log)==='commit');
foreach (['key'=>str_repeat('0',64),'generation'=>'bad','attempts'=>6,'workspaceId'=>'bad','locale'=>'xx'] as $field=>$value) {
    $bad=$select; $bad[1][$field]=$value; $db=new OutboxPdo([$bad]);
    try { (new PdoOrganizerOutbox($db))->claim(); throw new LogicException('Expected rejection'); }
    catch (RuntimeException $ex) { check($ex->getMessage()==='Outbox claim not confirmed' && end($db->log)==='rollback'); }
}
$failed=$update; $failed[3]=0; $db=new OutboxPdo([$select,$failed]);
try { (new PdoOrganizerOutbox($db))->claim(); throw new LogicException('Expected rejection'); }
catch (RuntimeException $ex) { check(end($db->log)==='rollback'); }
$db=new OutboxPdo([$select,$update],false);
try { (new PdoOrganizerOutbox($db))->claim(); throw new LogicException('Expected rejection'); }
catch (RuntimeException $ex) { check(end($db->log)==='rollback'); }
$eligible=[['JOIN events','e.owner_user_id=o.recipient_id',"m.state='ACTIVE'","u.email_verified_at IS NOT NULL",'lease_generation=?','lease_until>UTC_TIMESTAMP(6)'],1,$lease,0,false];
$db=new OutboxPdo([$eligible]); check((new PdoOrganizerOutbox($db))->eligible($key,3,2));
$eligible[1]=false; $db=new OutboxPdo([$eligible]); check(!(new PdoOrganizerOutbox($db))->eligible($key,3,2));
foreach (['accepted'=>['SENT',null],'uncertain'=>['AMBIGUOUS',null],'permanent_failure'=>['FAILED',null],'transient_failure'=>['PENDING',300],'suppressed'=>['SUPPRESSED',null]] as $result=>$expected) {
    $complete=[['UPDATE organizer_outbox','lease_generation=?','attempts=?',"state='LEASED'",'lease_until>UTC_TIMESTAMP(6)','lease_until=NULL'],false,[...$expected,...$lease],1,false];
    $db=new OutboxPdo([$complete]); check((new PdoOrganizerOutbox($db))->complete($key,3,2,$result));
    $complete[3]=0; $db=new OutboxPdo([$complete]); check(!(new PdoOrganizerOutbox($db))->complete($key,3,2,$result));
}
$db=new OutboxPdo([[['UPDATE organizer_outbox',"state='AMBIGUOUS'",'lease_until<=UTC_TIMESTAMP(6)','LIMIT 100'],false,[],5,false]]);
check((new PdoOrganizerOutbox($db))->quarantineExpired()===5);
foreach ([['bad',3,2],[$key,0,2],[$key,3,7]] as $args) {
    $db=new OutboxPdo([]);
    try { (new PdoOrganizerOutbox($db))->eligible(...$args); throw new LogicException('Expected rejection'); }
    catch (InvalidArgumentException $ex) { check($db->log===[]); }
}
$db=new OutboxPdo([]); $db->active=true;
try { (new PdoOrganizerOutbox($db))->claim(); throw new RuntimeException('Expected rejection'); }
catch (LogicException $ex) { check($db->log===[]); }
$db=new OutboxPdo([],true,false);
try { (new PdoOrganizerOutbox($db))->claim(); throw new LogicException('Expected rejection'); }
catch (RuntimeException $ex) { check($db->log===['SELECT @@autocommit']); }
echo "$n scripted outbox checks passed\n";
