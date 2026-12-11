<?php
declare(strict_types=1);
foreach (['OrganizerSettings','PdoOrganizerSettingsWriter'] as $class) require __DIR__.'/../src/Event/'.$class.'.php';
use Celebritte\Event\{OrganizerSettings,PdoOrganizerSettingsWriter};

// Verify exact SQL scope and transaction behavior with scripted PDO; not a MariaDB engine.
final class SettingsStatement extends PDOStatement
{
    public function __construct(private mixed $value,private array $params=[],private int $affected=0) {}
    public function execute(?array $params=null): bool { if ($params!==$this->params) throw new RuntimeException('Wrong SQL parameters'); return true; }
    public function fetchColumn(int $column=0): mixed { return $this->value; }
    public function rowCount(): int { return $this->affected; }
}
final class SettingsPdo extends PDO
{
    public bool $active=false;
    public array $log=[];
    public function __construct(public array $queue,private bool $commitOk=true,private bool $autocommit=true) {}
    public function getAttribute(int $attribute): mixed { return match($attribute){PDO::ATTR_DRIVER_NAME=>'mysql',PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,default=>false}; }
    public function inTransaction(): bool { return $this->active; }
    public function query(string $query,?int $fetchMode=null,mixed ...$fetchModeArgs): PDOStatement|false { $this->log[]=$query; return new SettingsStatement($this->autocommit?1:0); }
    public function beginTransaction(): bool { $this->active=true; $this->log[]='begin'; return true; }
    public function commit(): bool { $this->log[]='commit'; if (!$this->commitOk) return false; $this->active=false; return true; }
    public function rollBack(): bool { $this->active=false; $this->log[]='rollback'; return true; }
    public function prepare(string $query,array $options=[]): PDOStatement|false {
        $this->log[]=$query;
        if (!$this->active || !$this->queue) throw new RuntimeException('Unexpected query');
        [$fragment,$value,$params,$affected]=array_shift($this->queue);
        if (!str_contains($query,$fragment)) throw new RuntimeException('Unexpected SQL');
        return new SettingsStatement($value,$params,$affected);
    }
}
$n=0;
function check(bool $ok): void { global $n; if (!$ok) throw new RuntimeException('Assertion failed at '.($n+1)); ++$n; }
$defaults=['guestTarget'=>null,'shareWishes'=>false]; $fields=['guestTarget'=>500,'shareWishes'=>true];
check(OrganizerSettings::values($fields)===[500,1]);
check(OrganizerSettings::projection($defaults,0)===$defaults+['version'=>'0']);
check(OrganizerSettings::projection($fields,9007199254740993)===$fields+['version'=>'9007199254740993']);
foreach ([['guestTarget'=>0,'shareWishes'=>false],['guestTarget'=>1000001,'shareWishes'=>false],['guestTarget'=>'1','shareWishes'=>false],['guestTarget'=>null,'shareWishes'=>1],['guestTarget'=>null],$fields+['owner'=>'bad']] as $bad) {
    try { OrganizerSettings::values($bad); throw new LogicException('Expected validation'); } catch (InvalidArgumentException) { check(true); }
}
foreach ([[$fields,0],[$defaults,-1],[$defaults,1000000000000000000]] as [$f,$v]) {
    try { OrganizerSettings::projection($f,$v); throw new LogicException('Expected validation'); } catch (InvalidArgumentException) { check(true); }
}
$d=hash('sha256','synthetic-session',true); $w=str_repeat('b',32); $e=str_repeat('c',32); $scope=[hex2bin($w),hex2bin($e)];
$args=[$d,$w,$e,$e];
$owner=['JOIN sessions s',1,[...$scope,$d],0]; $denied=$owner; $denied[1]=false;
$absent=['SELECT version FROM organizer_settings',false,$scope,0]; $old=$absent; $old[1]='9007199254740993';
$insert=['INSERT INTO organizer_settings',false,[...$scope,500,1],1];
$update=['UPDATE organizer_settings',false,[null,0,...$scope,9007199254740993],1];
foreach ([['create',0,$fields,[$owner,$absent,$insert],'CREATED'],['update',9007199254740993,$defaults,[$owner,$old,$update],'UPDATED'],['create',0,$fields,[$owner,$old],'CONFLICT'],['update',1,$fields,[$owner,$old],'CONFLICT'],['update',1,$fields,[$owner,$absent],'CONFLICT'],['create',0,$fields,[$denied],'DENIED']] as [$op,$v,$f,$q,$result]) {
    $db=new SettingsPdo($q); check((new PdoOrganizerSettingsWriter($db))->edit(...[...$args,$op,$v,$f])===$result);
    check($db->queue===[] && end($db->log)==='commit' && !$db->active);
    check(str_contains($db->log[2],'s.revoked_at IS NULL') && str_contains($db->log[2],'FOR UPDATE') && str_contains($db->log[2],"m.role='OWNER'"));
}
foreach ([[$d,$w,$e,$w,'create',0,$fields],["bad",$w,$e,$e,'create',0,$fields],[...$args,'delete',1,[]],[...$args,'create',1,$fields],[...$args,'update',0,$fields],[...$args,'update',OrganizerSettings::MAX_VERSION,$fields],[...$args,'create',0,['guestTarget'=>0,'shareWishes'=>false]]] as $bad) {
    $db=new SettingsPdo([]);
    try { (new PdoOrganizerSettingsWriter($db))->edit(...$bad); throw new LogicException('Expected rejection'); } catch (InvalidArgumentException) { check($db->log===[]); }
}
$zero=$update; $zero[3]=0; $invalid=$old; $invalid[1]='0';
foreach ([[[$owner,$old,$zero],true],[[$owner,$old,$update],false],[[$owner,$invalid],true]] as [$q,$commit]) {
    $db=new SettingsPdo($q,$commit);
    try { (new PdoOrganizerSettingsWriter($db))->edit(...[...$args,'update',9007199254740993,$defaults]); throw new LogicException('Expected failure'); }
    catch (RuntimeException $ex) { check($ex->getMessage()==='Settings mutation not confirmed; reload before retry' && end($db->log)==='rollback'); }
}
$db=new SettingsPdo([],true,false);
try { (new PdoOrganizerSettingsWriter($db))->edit(...[...$args,'create',0,$fields]); throw new LogicException('Expected failure'); } catch (RuntimeException $ex) { check($db->log===['SELECT @@autocommit']); }
echo "$n organizer settings checks passed\n";
