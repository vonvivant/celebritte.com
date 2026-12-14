<?php
declare(strict_types=1);
require __DIR__.'/../src/Event/OrganizerAccess.php';
require __DIR__.'/../src/Event/OrganizerSettings.php';
require __DIR__.'/../src/Event/OrganizerOutboxWorker.php';
require __DIR__.'/../src/Event/PdoOrganizerNotificationConsent.php';
require __DIR__.'/../src/Event/GoalProgress.php';
require __DIR__.'/../src/Event/OrganizerMoneyGoals.php';
require __DIR__.'/../src/Event/PdoOrganizerMoneyGoals.php';
require __DIR__.'/../src/Event/PdoOrganizerReadStore.php';
use Celebritte\Event\PdoOrganizerReadStore;

// Scripted PDO doubles exercise transaction sequencing and parameters, not MariaDB semantics.
final class ScriptedStatement extends PDOStatement
{
    public function __construct(private array $rows, private array $expected=[]) {}
    public function execute(?array $params=null): bool {
        if ($params!==$this->expected) throw new RuntimeException('Unexpected parameters');
        return true;
    }
    public function fetchAll(int $mode=PDO::FETCH_DEFAULT,mixed ...$args): array { return $this->rows; }
    public function fetch(int $mode=PDO::FETCH_DEFAULT,int $cursorOrientation=PDO::FETCH_ORI_NEXT,int $cursorOffset=0): mixed { return $this->rows[0]??false; }
    public function fetchColumn(int $column=0): mixed { return $this->rows[0][$column]??false; }
}
final class ScriptedPdo extends PDO
{
    public bool $active=false;
    public array $log=[];
    public function __construct(public array $queue, public bool $autocommit=true) {}
    public function getAttribute(int $attribute): mixed {
        return match($attribute) { PDO::ATTR_DRIVER_NAME=>'mysql',PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,default=>false };
    }
    public function inTransaction(): bool { return $this->active; }
    public function query(string $query,?int $fetchMode=null,mixed ...$fetchModeArgs): PDOStatement|false {
        $this->log[]=$query; return new ScriptedStatement([[$this->autocommit?1:0]]);
    }
    public function exec(string $statement): int|false { $this->log[]=$statement; return 0; }
    public function beginTransaction(): bool { $this->active=true; $this->log[]='begin'; return true; }
    public function commit(): bool { $this->active=false; $this->log[]='commit'; return true; }
    public function rollBack(): bool { $this->active=false; $this->log[]='rollback'; return true; }
    public function prepare(string $query,array $options=[]): PDOStatement|false {
        $this->log[]=$query;
        if (!$this->active || !$this->queue) throw new RuntimeException('Unexpected query');
        [$fragment,$rows,$params]=array_shift($this->queue);
        if (!str_contains($query,$fragment)) throw new RuntimeException('Unexpected SQL');
        return new ScriptedStatement($rows,$params);
    }
}
$n=0;
function check(bool $ok): void { global $n; if (!$ok) throw new RuntimeException('Assertion failed'); ++$n; }
$a=str_repeat('a',32); $digest=hash('sha256','synthetic-session',true); $w=str_repeat('b',32); $e=str_repeat('c',32);
$p=[hex2bin($w),hex2bin($e)]; $scope=['workspaceId'=>$w,'eventId'=>$e,'id'=>$e];
$owner=['FROM events e',[['ownerId'=>$a,'lifecycle'=>'DRAFT']],[...$p,$digest]];
$queue=[$owner,['FROM organizer_settings',[['guestTarget'=>'5','shareWishes'=>'1','version'=>'9007199254740993']],$p],
    ['FROM organizer_invitations',[$scope+['capacity'=>'3','confirmed'=>2,'status'=>'confirmed','version'=>'1']],$p],
    ['FROM organizer_schedule',[],$p],['FROM organizer_wishlist',[],$p],
    ['FROM organizer_inbox',[$scope+['kind'=>'wish','body'=>'Hola','moderation'=>'pending','read'=>'0','archived'=>1,'createdAt'=>'1','version'=>'2']],$p]];
$db=new ScriptedPdo($queue); $result=(new PdoOrganizerReadStore($db))->load($digest,$w,$e);
check($result['access']->allows($w,$e));
check($result['snapshot']['guestTarget']===5);
check($result['snapshot']['settings']===['guestTarget'=>5,'shareWishes'=>true,'version'=>9007199254740993]);
check($result['snapshot']['invitations'][0]['capacity']===3);
check($result['snapshot']['invitations'][0]['version']===1);
check($result['snapshot']['inbox'][0]['read']===false && $result['snapshot']['inbox'][0]['archived']===true);
check($result['snapshot']['inbox'][0]['createdAt']===1);
check($result['snapshot']['inbox'][0]['version']===2);
check($db->queue===[] && end($db->log)==='commit' && !$db->active);
check($db->log[1]==='SET TRANSACTION ISOLATION LEVEL REPEATABLE READ, READ ONLY');
check(str_contains($db->log[3],'JOIN sessions s ON s.user_id=u.id') && str_contains($db->log[3],'s.token_digest=?') && str_contains($db->log[3],'s.revoked_at IS NULL') && str_contains($db->log[3],'s.expires_at>UTC_TIMESTAMP(6)'));
check(!array_key_exists('notifications',$result['snapshot']));
$notificationQuery=['FROM organizer_notification_consent',[['enabled'=>'1','version'=>'9007199254740993']],[...$p,hex2bin($a)]];
$db=new ScriptedPdo([...$queue,$notificationQuery]);
check((new PdoOrganizerReadStore($db,true))->load($digest,$w,$e)['snapshot']['notifications']===['enabled'=>true,'version'=>'9007199254740993'] && $db->queue===[] && end($db->log)==='commit');
$notificationQuery[1]=[];$db=new ScriptedPdo([...$queue,$notificationQuery]);
check((new PdoOrganizerReadStore($db,true))->load($digest,$w,$e)['snapshot']['notifications']===['enabled'=>false,'version'=>'0']);
$moneyQuery=['FROM organizer_money_goal_revisions',[['currency'=>'ARS','fundTarget'=>'100','fundDeclared'=>'30','cardUnit'=>'20','cardQuantity'=>'3','cardDeclared'=>'0','cardBasis'=>'card','version'=>'1']],$p];
$db=new ScriptedPdo([...$queue,$moneyQuery]);
check((new PdoOrganizerReadStore($db,false,true))->load($digest,$w,$e)['snapshot']['moneyGoals']['fundraising']['actual']===30 && $db->queue===[] && end($db->log)==='commit');
$noSettings=array_replace($queue,[1=>['FROM organizer_settings',[],$p]]);
$db=new ScriptedPdo($noSettings);
check((new PdoOrganizerReadStore($db))->load($digest,$w,$e)['snapshot']['settings']===['guestTarget'=>null,'shareWishes'=>false,'version'=>0]);
$db=new ScriptedPdo([['FROM events e',[],[...$p,$digest]]]);
check((new PdoOrganizerReadStore($db))->load($digest,$w,$e)===null);
check(count($db->log)===5 && end($db->log)==='commit');
$db=new ScriptedPdo([]);
check((new PdoOrganizerReadStore($db))->load('invalid',$w,$e)===null && $db->log===[]);
foreach ([array_replace($queue,[1=>['FROM organizer_settings',[['guestTarget'=>5,'shareWishes'=>2,'version'=>1]],$p]]),
    array_replace($queue,[1=>['FROM organizer_settings',[['guestTarget'=>5,'shareWishes'=>0,'version'=>0]],$p]]),
    array_replace($queue,[1=>['FROM organizer_settings',[['guestTarget'=>0,'shareWishes'=>0,'version'=>1]],$p]]),
    array_replace($queue,[2=>['FROM organizer_invitations',array_fill(0,5001,$scope),$p]]),
    array_replace($queue,[2=>['FROM organizer_invitations',[array_replace($scope,['eventId'=>$a])+['capacity'=>3,'confirmed'=>2,'version'=>1]],$p]]),
    array_replace($queue,[5=>['FROM organizer_inbox',[$scope+['read'=>2,'archived'=>0,'createdAt'=>1,'version'=>1]],$p]])] as $bad) {
    $db=new ScriptedPdo($bad);
    try { (new PdoOrganizerReadStore($db))->load($digest,$w,$e); throw new LogicException('Expected rejection'); }
    catch (RuntimeException $ex) { check($ex->getMessage()==='Organizer snapshot unavailable' && end($db->log)==='rollback'); }
}
$db=new ScriptedPdo([],false);
try { (new PdoOrganizerReadStore($db))->load($digest,$w,$e); throw new LogicException('Expected rejection'); }
catch (RuntimeException $ex) { check($db->log===['SELECT @@autocommit']); }
$db=new ScriptedPdo([]); $db->active=true;
try { (new PdoOrganizerReadStore($db))->load($digest,$w,$e); throw new RuntimeException('Expected rejection'); }
catch (LogicException $ex) { check($db->log===[]); }
foreach (['0','1'] as $flag) {
    $db=new ScriptedPdo([...$queue,['LEFT JOIN organizer_mail_suppression',[['blocked'=>$flag]],[hex2bin($a)]]]);
    $r=(new PdoOrganizerReadStore($db,false,false,false,false,false,false,true))->load($digest,$w,$e);
    check($r['snapshot']['mailSuppressed']===($flag==='1')&&$db->queue===[]&&end($db->log)==='commit');
}
$db=new ScriptedPdo([...$queue,['LEFT JOIN organizer_mail_suppression',[['blocked'=>2]],[hex2bin($a)]]]);
try{(new PdoOrganizerReadStore($db,false,false,false,false,false,false,true))->load($digest,$w,$e);throw new LogicException('Expected failure');}catch(RuntimeException $ex){check($ex->getMessage()==='Organizer snapshot unavailable'&&end($db->log)==='rollback');}
echo "$n scripted organizer read checks passed\n";
