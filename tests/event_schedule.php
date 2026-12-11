<?php
declare(strict_types=1);
require __DIR__.'/../src/Event/EventSchedule.php';
use Celebritte\Event\EventSchedule;
function check(bool $ok): void { if (!$ok) throw new RuntimeException('Assertion failed'); }
function item(string $id,string $start,string $end,string $visibility='private'): array {
    return ['id'=>$id,'title'=>'Activity','start'=>$start,'end'=>$end,'visibility'=>$visibility,'internal'=>'secret'];
}
$a=item('a','2026-12-10T23:00:00Z','2026-12-11T01:00:00Z');
$b=item('b','2026-12-11T00:00:00Z','2026-12-11T02:00:00Z','guests');
$c=item('c','2026-12-11T02:00:00Z','2026-12-11T03:00:00Z','guests');
$r=EventSchedule::inspect([$c,$b,$a]);
check(array_column($r['items'],'id')===['a','b','c']);
check($r['conflicts']===[['a','b']]);
check(!array_key_exists('internal',$r['items'][0]));
$g=EventSchedule::inspect([$a,$b,$c],true);
check(array_column($g['items'],'id')===['b','c']);
check($g['conflicts']===[]);
check(EventSchedule::inspect([])===['items'=>[],'conflicts'=>[]]);
foreach ([[$a,$a],[item('x','2026-02-30T01:00:00Z','2026-03-01T02:00:00Z')],[item('x','2026-12-11T02:00:00Z','2026-12-11T02:00:00Z')],[item('x','2026-12-11T03:00:00Z','2026-12-11T02:00:00Z')],[item('x','2026-12-11T02:00:00+00:00','2026-12-11T03:00:00Z')],[array_replace($a,['visibility'=>'public'])],[array_replace($a,['title'=>''])],array_fill(0,501,$a)] as $bad) {
    try { EventSchedule::inspect($bad); throw new RuntimeException('Expected rejection'); } catch (InvalidArgumentException $e) {}
}
echo "14 schedule checks passed\n";
