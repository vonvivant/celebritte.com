<?php
declare(strict_types=1);
require __DIR__.'/../src/Event/OrganizerAccess.php';
use Celebritte\Event\OrganizerAccess;
$n=0;
function check(bool $ok): void { global $n; if (!$ok) throw new RuntimeException('Assertion failed'); ++$n; }
$a=str_repeat('a',32); $w=str_repeat('b',32); $e=str_repeat('c',32); $other=str_repeat('d',32);
$args=[$a,$w,$a,$w,$e,true,true,true,true,'DRAFT'];
$policy=new OrganizerAccess(...$args);
check($policy->allows($w,$e));
check(!$policy->allows($other,$e));
check(!$policy->allows($w,$other));
check(!$policy->allows('bad',$e));
foreach ([0,1,2,3,4] as $i) { $x=$args; $x[$i]=$other; check(!(new OrganizerAccess(...$x))->allows($w,$e)); }
foreach ([5,6,7,8] as $i) { $x=$args; $x[$i]=false; check(!(new OrganizerAccess(...$x))->allows($w,$e)); }
foreach (['PUBLISHED','UNPUBLISHED'] as $state) { $x=$args; $x[9]=$state; check((new OrganizerAccess(...$x))->allows($w,$e)); }
foreach (['ARCHIVED','SUSPENDED','unknown'] as $state) { $x=$args; $x[9]=$state; check(!(new OrganizerAccess(...$x))->allows($w,$e)); }
echo "$n organizer access checks passed\n";
