<?php
declare(strict_types=1);
foreach (['EventSchedule','Wishlist','OrganizerSettings','PdoOrganizerSettingsWriter','PdoOrganizerContentWriter'] as $class) require __DIR__.'/../src/Event/'.$class.'.php';
use Celebritte\Event\PdoOrganizerContentWriter;

// Reuse the scripted transaction harness; no database engine is simulated.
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
$d=hash('sha256','synthetic-session',true); $w=str_repeat('b',32); $e=str_repeat('c',32); $i=str_repeat('d',32);
$scope=[hex2bin($w),hex2bin($e)]; $keys=[...$scope,hex2bin($i)];
$fields=['title'=>'Recepción','start'=>'2027-01-01T18:00:00Z','end'=>'2027-01-01T19:00:00Z','visibility'=>'private'];
$v=['Recepción','2027-01-01 18:00:00','2027-01-01 19:00:00','private'];
$owner=['JOIN sessions s',1,expectParams([...$scope,$d]),0];
$absent=['SELECT version FROM organizer_schedule',false,expectParams($keys),0];
$old=$absent; $old[1]='1';
$count=['SELECT COUNT(*) FROM organizer_schedule',0,expectParams($scope),0];
$insert=['INSERT INTO organizer_schedule',false,expectParams([...$keys,...$v]),1];
$update=['UPDATE organizer_schedule',false,expectParams([...$v,...$keys,1]),1];
$delete=['DELETE FROM organizer_schedule',false,expectParams([...$keys,1]),1];
$args=[$d,$w,$e,$i,'schedule'];
$settingsDb=new MutationPdo([$owner,['SELECT version FROM organizer_settings',false,expectParams($scope),0],['INSERT INTO organizer_settings',false,expectParams([...$scope,5,0]),1]]);
check((new PdoOrganizerContentWriter($settingsDb))->edit($d,$w,$e,$e,'settings','create',0,['guestTarget'=>5,'shareWishes'=>false])==='CREATED');
foreach ([['create',0,$fields,[$owner,$absent,$count,$insert],'CREATED'],['update',1,$fields,[$owner,$old,$update],'UPDATED'],['delete',1,[],[$owner,$old,$delete],'DELETED'],['create',0,$fields,[$owner,$old],'CONFLICT'],['update',2,$fields,[$owner,$old],'CONFLICT'],['delete',1,[],[$owner,$absent],'DENIED']] as [$op,$ver,$f,$queue,$expected]) {
    $db=new MutationPdo($queue); check((new PdoOrganizerContentWriter($db))->edit(...[...$args,$op,$ver,$f])===$expected);
    check($db->queue===[] && end($db->log)==='commit' && !$db->active);
    check(str_contains($db->log[2],'FOR UPDATE') && str_contains($db->log[2],'s.revoked_at IS NULL') && str_contains($db->log[2],'s.expires_at>UTC_TIMESTAMP(6)'));
}
$denied=$owner; $denied[1]=false; $db=new MutationPdo([$denied]);
check((new PdoOrganizerContentWriter($db))->edit(...[...$args,'create',0,$fields])==='DENIED' && count($db->log)===4);
$full=$count; $full[1]=500; $db=new MutationPdo([$owner,$absent,$full]);
check((new PdoOrganizerContentWriter($db))->edit(...[...$args,'create',0,$fields])==='LIMIT');
$gift=['title'=>'Libro','description'=>'','quantity'=>2,'priority'=>3,'status'=>'desired','visibility'=>'guests','link'=>'https://example.com/'];
$gvalues=['Libro','',2,3,'desired','guests','https://example.com/'];
$db=new MutationPdo([$owner,['SELECT version FROM organizer_wishlist','1',expectParams($keys),0],['UPDATE organizer_wishlist',false,expectParams([...$gvalues,...$keys,1]),1]]);
check((new PdoOrganizerContentWriter($db))->edit($d,$w,$e,$i,'wishlist','update',1,$gift)==='UPDATED');
$moderation=['moderation'=>'approved','read'=>true,'archived'=>false];
$db=new MutationPdo([$owner,['SELECT version FROM organizer_inbox','1',expectParams($keys),0],['UPDATE organizer_inbox',false,expectParams(['approved',1,0,...$keys,1]),1]]);
check((new PdoOrganizerContentWriter($db))->edit($d,$w,$e,$i,'inbox','update',1,$moderation)==='UPDATED');
foreach ([['schedule','create',1,$fields],['schedule','update',0,$fields],['schedule','delete',1,$fields],['schedule','create',0,array_replace($fields,['end'=>$fields['start']])],['schedule','create',0,array_replace($fields,['start'=>'0999-01-01T00:00:00Z'])],['schedule','create',0,$fields+['owner'=>'bad']],['wishlist','update',1,array_replace($gift,['link'=>'javascript:alert(1)'])],['wishlist','update',1,array_replace($gift,['quantity'=>'2'])],['inbox','update',1,array_replace($moderation,['read'=>1])],['inbox','delete',1,[]],['bad','delete',1,[]]] as [$kind,$op,$ver,$f]) {
    $db=new MutationPdo([]);
    try { (new PdoOrganizerContentWriter($db))->edit($d,$w,$e,$i,$kind,$op,$ver,$f); throw new LogicException('Expected rejection'); }
    catch (InvalidArgumentException $ex) { check($db->log===[]); }
}
$failed=$update; $failed[3]=0;
foreach ([[[$owner,$old,$failed],true],[[$owner,$old,$update],false]] as [$queue,$commit]) {
    $db=new MutationPdo($queue,$commit);
    try { (new PdoOrganizerContentWriter($db))->edit(...[...$args,'update',1,$fields]); throw new LogicException('Expected rejection'); }
    catch (RuntimeException $ex) { check($ex->getMessage()==='Content mutation not confirmed; reload before retry' && end($db->log)==='rollback'); }
}
$inv=['SELECT version,capacity,confirmed,status FROM organizer_invitations',false,expectParams($keys),0];
$invOld=$inv; $invOld[1]=['version'=>1,'capacity'=>3,'confirmed'=>0,'status'=>'pending'];
$final=$invOld; $final[1]['confirmed']=2; $final[1]['status']='confirmed';
$icount=['SELECT COUNT(*) FROM organizer_invitations',10,expectParams($scope),0];
$total=['SELECT COALESCE(SUM(capacity),0)',999995,expectParams($scope),0];
$insert=['INSERT INTO organizer_invitations',false,expectParams([...$keys,5]),1];
$update=['UPDATE organizer_invitations',false,expectParams([5,...$keys,1]),1];
$delete=['DELETE FROM organizer_invitations',false,expectParams([...$keys,1]),1];
foreach ([['create',0,['capacity'=>5],[$owner,$inv,$icount,$total,$insert],'CREATED'],['create',0,['capacity'=>6],[$owner,$inv,$icount,$total],'LIMIT'],['update',1,['capacity'=>5],[$owner,$invOld,$total,$update],'UPDATED'],['update',1,['capacity'=>1],[$owner,$final],'LIMIT'],['delete',1,[],[$owner,$final],'CONFLICT'],['delete',1,[],[$owner,$invOld,$delete],'DELETED'],['update',2,['capacity'=>5],[$owner,$invOld],'CONFLICT']] as [$op,$ver,$f,$queue,$expected]) {
    $db=new MutationPdo($queue); check((new PdoOrganizerContentWriter($db))->edit($d,$w,$e,$i,'invitation',$op,$ver,$f)===$expected && $db->queue===[]);
}
foreach ([0,1000001,'1'] as $bad) {
    try { PdoOrganizerContentWriter::values('invitation',$i,'create',['capacity'=>$bad]); throw new LogicException('Expected rejection'); }
    catch (InvalidArgumentException $ex) { check(true); }
}
echo "$n organizer content writer checks passed\n";
