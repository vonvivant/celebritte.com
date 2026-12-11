<?php
declare(strict_types=1);
require __DIR__.'/../src/Event/GuestInbox.php';
use Celebritte\Event\GuestInbox;
$n=0;
function check(bool $ok): void { global $n; if (!$ok) throw new RuntimeException('Assertion failed'); ++$n; }
function row(string $id,string $kind='wish',string $moderation='approved'): array {
    return ['id'=>$id,'kind'=>$kind,'moderation'=>$moderation,'body'=>"Hola\nMundo",'read'=>false,'archived'=>false,'createdAt'=>1,'sender'=>'private'];
}
$a=row('a'); $b=row('b','message'); $c=row('c','wish','pending'); $d=array_replace(row('d'),['archived'=>true]);
$e=array_replace(row('e'),['moderation'=>'rejected','read'=>true,'createdAt'=>2]);
$r=GuestInbox::inspect([$a,$b,$c,$d,$e]);
check($r['unread']===3);
check($r['items'][0]['id']==='e');
check(count($r['items'])===5);
check(!isset($r['items'][0]['sender']));
check(GuestInbox::inspect([$a,$b,$c,$d,$e],true)===['items'=>[]]);
check(GuestInbox::inspect([$a,$b,$c,$d,$e],true,true)===['items'=>[['body'=>"Hola\nMundo",'createdAt'=>1]]]);
check(GuestInbox::inspect([])===['items'=>[],'unread'=>0]);
foreach ([[$a,$a],[array_replace($a,['kind'=>'public'])],[array_replace($a,['moderation'=>'unknown'])],
    [array_replace($a,['body'=>''])],[array_replace($a,['body'=>"a\0b"])],[array_replace($a,['body'=>str_repeat('x',4001)])],
    [array_replace($a,['read'=>0])],[array_replace($a,['archived'=>null])],[array_replace($a,['createdAt'=>-1])],
    [array_replace($a,['id'=>''])],array_fill(0,1001,$a)] as $bad) {
    try { GuestInbox::inspect($bad); throw new RuntimeException('Expected rejection'); }
    catch (InvalidArgumentException $e) { check(true); }
}
echo "$n inbox checks passed\n";
