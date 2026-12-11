<?php
declare(strict_types=1);
require __DIR__ . '/../src/Event/RsvpSummary.php';
use Celebritte\Event\RsvpSummary;
function check(bool $ok): void { if (!$ok) throw new RuntimeException('Assertion failed'); }
function row(string $id, int $capacity, int $confirmed, string $status): array { return compact('id','capacity','confirmed','status'); }
check(RsvpSummary::summarize([]) === ['invitations'=>0,'invited'=>0,'confirmed'=>0,'declined'=>0,'pending'=>0]);
$a = row('a',3,2,'confirmed'); $b = row('b',2,0,'pending'); $c = row('c',1,0,'declined');
check(RsvpSummary::summarize([$a,$b,$c]) === ['invitations'=>3,'invited'=>6,'confirmed'=>2,'declined'=>2,'pending'=>2]);
check(RsvpSummary::summarize([row('a',1000000,1000000,'confirmed')])['confirmed'] === 1000000);
foreach ([[$a,$a],[row('a',0,0,'pending')],[row('a',1,2,'confirmed')],[row('a',1,0,'confirmed')],[row('a',1,1,'pending')],[row('a',1,1,'declined')],[row('a',1,-1,'confirmed')],[row('a',1,0,'unknown')],[row('',1,0,'pending')],[row('a',1000000,0,'pending'),$b],[['id'=>'a','capacity'=>'1','confirmed'=>0,'status'=>'pending']],[null]] as $bad) {
    try { RsvpSummary::summarize($bad); throw new RuntimeException('Expected rejection'); } catch (InvalidArgumentException $e) { }
}
echo "15 RSVP summary checks passed\n";
