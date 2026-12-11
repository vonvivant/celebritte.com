<?php
declare(strict_types=1);
require __DIR__.'/../src/Event/NotificationIntent.php';
use Celebritte\Event\NotificationIntent;
$n=0;
function check(bool $ok): void { global $n; if (!$ok) throw new RuntimeException('Assertion failed'); ++$n; }
$args=['w','e','o','r','message.received','es'];
$a=NotificationIntent::build(...$args);
check(strlen($a['key'])===64);
check($a===NotificationIntent::build(...$args));
check(array_keys($a)===['key','workspaceId','eventId','occurrenceId','recipientId','kind','locale']);
foreach ([0,1,2,3] as $i) { $b=$args; $b[$i]='other'; check(NotificationIntent::build(...$b)['key']!==$a['key']); }
$b=$args; $b[4]='wish.received'; check(NotificationIntent::build(...$b)['key']!==$a['key']);
$b=$args; $b[5]='pt'; $p=NotificationIntent::build(...$b); check($p['key']===$a['key'] && $p['locale']==='pt');
foreach ([[0,''],[1,'a:b'],[2,str_repeat('x',129)],[3,'a@example.com'],[4,'billing.paid'],[5,'fr']] as [$i,$v]) {
    $b=$args; $b[$i]=$v;
    try { NotificationIntent::build(...$b); throw new RuntimeException('Expected rejection'); }
    catch (InvalidArgumentException $e) { check(true); }
}
echo "$n notification checks passed\n";
