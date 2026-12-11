<?php
declare(strict_types=1);
require __DIR__.'/../src/Event/NotificationIntent.php';
require __DIR__.'/../src/Event/PdoOrganizerRsvpWriter.php';
use Celebritte\Event\PdoOrganizerRsvpWriter;

// Scripted PDO doubles; verify ordering, parameter scope and failure handling, not database locking.
final class MutationStatement extends PDOStatement
{
    public function __construct(private mixed $value,private Closure $validate,private int $affected=0) {}
    public function execute(?array $params=null): bool { ($this->validate)($params); return true; }
    public function fetch(int $mode=PDO::FETCH_DEFAULT,int $cursorOrientation=PDO::FETCH_ORI_NEXT,int $cursorOffset=0): mixed { return $this->value; }
    public function fetchColumn(int $column=0): mixed { return $this->value; }
    public function rowCount(): int { return $this->affected; }
}
final class MutationPdo extends PDO
{
    public bool $active=false;
    public array $log=[];
    public function __construct(public array $queue,public bool $commitOk=true) {}
    public function getAttribute(int $attribute): mixed { return match($attribute) { PDO::ATTR_DRIVER_NAME=>'mysql',PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,default=>false }; }
    public function inTransaction(): bool { return $this->active; }
    public function query(string $query,?int $fetchMode=null,mixed ...$fetchModeArgs): PDOStatement|false { $this->log[]=$query; return new MutationStatement(1,static fn($p)=>null); }
    public function beginTransaction(): bool { $this->active=true; $this->log[]='begin'; return true; }
    public function commit(): bool { $this->log[]='commit'; if (!$this->commitOk) return false; $this->active=false; return true; }
    public function rollBack(): bool { $this->active=false; $this->log[]='rollback'; return true; }
    public function prepare(string $query,array $options=[]): PDOStatement|false {
        $this->log[]=$query;
        if (!$this->active || !$this->queue) throw new RuntimeException('Unexpected query');
        [$fragment,$value,$validate,$affected]=array_shift($this->queue);
        if (!str_contains($query,$fragment)) throw new RuntimeException('Unexpected SQL');
        return new MutationStatement($value,$validate,$affected);
    }
}
$n=0;
function check(bool $ok): void { global $n; if (!$ok) throw new RuntimeException('Assertion failed'); ++$n; }
function expectParams(array $expected): Closure { return static function($p) use ($expected) { if ($p!==$expected) throw new RuntimeException('Wrong parameters'); }; }
$a=str_repeat('a',32); $digest=hash('sha256','synthetic-session',true); $w=str_repeat('b',32); $e=str_repeat('c',32); $i=str_repeat('d',32);
$scope=[hex2bin($w),hex2bin($e)]; $keys=[...$scope,hex2bin($i)];
$args=[$digest,$w,$e,$i,1,'confirmed',2];
$owner=['FROM events e',['locale'=>'es','actorId'=>$a],expectParams([...$scope,$digest]),0];
$old=['FROM organizer_invitations',['capacity'=>'3','confirmed'=>0,'status'=>'pending','version'=>'1'],expectParams($keys),0];
$update=['UPDATE organizer_invitations',false,expectParams(['confirmed',2,...$keys,1]),1];
$insert=['INSERT INTO organizer_outbox',false,static function($p) use ($scope,$a,$w,$e) {
    if (count($p)!==7 || strlen($p[0])!==32 || array_slice($p,1,2)!==$scope || strlen($p[3])!==16 || $p[4]!==hex2bin($a) || $p[5]!=='rsvp.confirmed' || $p[6]!=='es') throw new RuntimeException('Wrong intent scope');
    $expected=\Celebritte\Event\NotificationIntent::build($w,$e,bin2hex($p[3]),$a,'rsvp.confirmed','es');
    if ($p[0]!==hex2bin($expected['key'])) throw new RuntimeException('Wrong dedupe key');
},1];
$full=[$owner,$old,$update,$insert];
$db=new MutationPdo($full);
check((new PdoOrganizerRsvpWriter($db))->update(...$args)==='UPDATED');
check($db->queue===[] && end($db->log)==='commit' && !$db->active);
check(str_contains($db->log[2],'FOR UPDATE') && str_contains($db->log[3],'FOR UPDATE'));
check(str_contains($db->log[2],'JOIN sessions s ON s.user_id=u.id') && str_contains($db->log[2],'s.token_digest=?') && str_contains($db->log[2],'s.revoked_at IS NULL') && str_contains($db->log[2],'s.expires_at>UTC_TIMESTAMP(6)'));
$denied=$owner; $denied[1]=false;
$db=new MutationPdo([$denied]); check((new PdoOrganizerRsvpWriter($db))->update(...$args)==='DENIED');
check(count($db->log)===4);
$badOwner=$owner; $badOwner[1]['actorId']='bad'; $db=new MutationPdo([$badOwner]);
try { (new PdoOrganizerRsvpWriter($db))->update(...$args); throw new LogicException('Expected rejection'); }
catch (RuntimeException $ex) { check(end($db->log)==='rollback'); }
$missing=$old; $missing[1]=false;
$db=new MutationPdo([$owner,$missing]); check((new PdoOrganizerRsvpWriter($db))->update(...$args)==='DENIED');
$stale=$old; $stale[1]['version']=2;
$db=new MutationPdo([$owner,$stale]); check((new PdoOrganizerRsvpWriter($db))->update(...$args)==='CONFLICT');
$small=$old; $small[1]['capacity']=1;
$db=new MutationPdo([$owner,$small]); check((new PdoOrganizerRsvpWriter($db))->update(...$args)==='INVALID_CAPACITY');
$same=$old; $same[1]['status']='confirmed'; $same[1]['confirmed']=2;
$db=new MutationPdo([$owner,$same]); check((new PdoOrganizerRsvpWriter($db))->update(...$args)==='UNCHANGED');
check(count($db->log)===5);
foreach ([4,5,6,0] as $idx) {
    $bad=$args; $bad[$idx]=match($idx){4=>0,5=>'unknown',6=>0,0=>'bad'}; $db=new MutationPdo([]);
    try { (new PdoOrganizerRsvpWriter($db))->update(...$bad); throw new LogicException('Expected rejection'); }
    catch (InvalidArgumentException $ex) { check($db->log===[]); }
}
foreach ([2,3] as $idx) {
    $bad=$full; $bad[$idx][3]=0; $db=new MutationPdo($bad);
    try { (new PdoOrganizerRsvpWriter($db))->update(...$args); throw new LogicException('Expected rejection'); }
    catch (RuntimeException $ex) { check($ex->getMessage()==='RSVP mutation not confirmed; reload before retry' && end($db->log)==='rollback'); }
}
$db=new MutationPdo($full,false);
try { (new PdoOrganizerRsvpWriter($db))->update(...$args); throw new LogicException('Expected rejection'); }
catch (RuntimeException $ex) { check(end($db->log)==='rollback' && $db->queue===[]); }
echo "$n scripted RSVP write checks passed\n";
