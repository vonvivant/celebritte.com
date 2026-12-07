<?php
declare(strict_types=1);
require __DIR__.'/../src/Event/GoalProgress.php';
use Celebritte\Event\GoalProgress as G;
$n=0;
function checkGoal(bool $ok): void { global $n; ++$n; if (!$ok) { throw new RuntimeException('FAIL goal assertion '.$n); } }
function rejectsGoal(callable $fn): void { try { $fn(); } catch (InvalidArgumentException) { checkGoal(true); return; } checkGoal(false); }
foreach ([1,3,150,1000000] as $target) foreach ([0,1,3,112,150,1000000] as $actual) {
    $g=G::guests($target,$actual);
    checkGoal($g['target']===$target && $g['actual']===$actual);
    checkGoal($g['remaining']===max(0,$target-$actual) && $g['surplus']===max(0,$actual-$target));
    checkGoal($g['basisPoints']===intdiv(min($target,$actual)*10000,$target));
}
checkGoal(G::guests(null,12)===['target'=>null,'actual'=>12,'remaining'=>null,'surplus'=>null,'basisPoints'=>null]);
checkGoal(G::fundraising('ARS',100000000,45000000)===['currency'=>'ARS','target'=>100000000,'actual'=>45000000,'remaining'=>55000000,'surplus'=>0,'basisPoints'=>4500]);
checkGoal(G::fundraising('USD',100,200)['surplus']===100);
checkGoal(G::fundraising('USD',null,200)['basisPoints']===null);
checkGoal(G::weddingCards('ARS',5000000,150,300000000)===['currency'=>'ARS','unitAmount'=>5000000,'quantity'=>150,'target'=>750000000,'actual'=>300000000,'remaining'=>450000000,'surplus'=>0,'basisPoints'=>4000]);
checkGoal(G::weddingCards('ARS',0,150,0)['target']===null);
checkGoal(G::weddingCards('ARS',100,0,500)['remaining']===null);
checkGoal(G::weddingCards('ARS',1000000000000,1,1000000000000)['basisPoints']===10000);
foreach ([fn()=>G::guests(0,1),fn()=>G::guests(-1,1),fn()=>G::guests(1000001,1),fn()=>G::guests(1,-1),fn()=>G::guests(null,1000001),fn()=>G::fundraising('ars',1,1),fn()=>G::fundraising('ARS',0,1),fn()=>G::fundraising('ARS',1000000000001,0),fn()=>G::fundraising('ARS',1,-1),fn()=>G::weddingCards('ARS',1000000000000,2,0),fn()=>G::weddingCards('ARS',-1,2,0),fn()=>G::weddingCards('ARS',1,1000001,0),fn()=>G::weddingCards('ARS',1,1,1000000000001)] as $bad) { rejectsGoal($bad); }
echo "OK: $n goal progress assertions\n";
