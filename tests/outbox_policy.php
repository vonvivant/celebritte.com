<?php
declare(strict_types=1);
require __DIR__.'/../src/Event/OutboxPolicy.php';
use Celebritte\Event\OutboxPolicy;
$n=0;
function check(bool $ok): void { global $n; if (!$ok) throw new RuntimeException('Assertion failed'); ++$n; }
foreach ([60,300,1800,7200,21600] as $i=>$delay) {
    check(OutboxPolicy::outcome($i+1,100,'transient_failure')===['state'=>'PENDING','availableAt'=>100+$delay]);
}
check(OutboxPolicy::outcome(6,100,'transient_failure')===['state'=>'FAILED','availableAt'=>null]);
check(OutboxPolicy::outcome(1,100,'accepted')===['state'=>'SENT','availableAt'=>null]);
check(OutboxPolicy::outcome(1,100,'uncertain')===['state'=>'AMBIGUOUS','availableAt'=>null]);
check(OutboxPolicy::outcome(1,100,'permanent_failure')===['state'=>'FAILED','availableAt'=>null]);
check(OutboxPolicy::outcome(1,253402300799,'transient_failure')['state']==='FAILED');
check(!OutboxPolicy::expiredLease(101,100));
check(OutboxPolicy::expiredLease(100,100));
foreach ([[0,0,'accepted'],[7,0,'accepted'],[1,-1,'accepted'],[1,253402300800,'accepted'],[1,0,'unknown']] as $args) {
    try { OutboxPolicy::outcome(...$args); throw new RuntimeException('Expected rejection'); }
    catch (InvalidArgumentException $e) { check(true); }
}
try { OutboxPolicy::expiredLease(-1,0); throw new RuntimeException('Expected rejection'); }
catch (InvalidArgumentException $e) { check(true); }
echo "$n outbox policy checks passed\n";
