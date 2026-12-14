<?php
declare(strict_types=1);
foreach (['Event/OwnerEvents','Event/RememberPlanner','Event/EventTiming','Sharing/OrganizerCalendar'] as $file) require __DIR__.'/../src/'.$file.'.php';
use Celebritte\Sharing\OrganizerCalendar as C;
$n=0;function check(bool $ok):void{global $n;if(!$ok)throw new RuntimeException('Assertion '.($n+1));++$n;}
function reject(callable $f):void{try{$f();throw new LogicException('Expected failure');}catch(InvalidArgumentException){check(true);}}
$w=str_repeat('a',32);$e=str_repeat('b',32);$f=['start'=>'2027-06-15T21:30:00Z','end'=>'2027-06-16T01:00:00Z','zone'=>'America/Argentina/Buenos_Aires'];
$t=['version'=>'1','fields'=>$f];$now=1797150000;
$title='Fiesta de José; '.str_repeat('ñ',60).', familia\\amigos';
$body=C::renderEvent($w,$e,$title,$t,$now);
check(str_starts_with($body,"BEGIN:VCALENDAR\r\n")&&str_ends_with($body,"END:VCALENDAR\r\n"));
check(substr_count($body,"BEGIN:VEVENT\r\n")===1);
check(str_contains($body,"DTSTART:20270615T213000Z\r\n")&&str_contains($body,"DTEND:20270616T010000Z\r\n"));
check(str_contains($body,"SEQUENCE:1\r\n")&&str_contains($body,"CLASS:PRIVATE\r\n"));
check(!str_contains($body,$w)&&!str_contains($body,$e)&&!str_contains($body,'URL:')&&!str_contains($body,'ATTENDEE'));
foreach (explode("\r\n",$body) as $line) check(strlen($line)<=75&&preg_match('//u',$line)===1);
$unfold=str_replace("\r\n ",'',$body);
check(str_contains($unfold,'SUMMARY:Fiesta de José\; '.str_repeat('ñ',60).'\, familia\\\\amigos'));
preg_match('/UID:([^\r]+)\r\n/',$unfold,$m);$uid=$m[1];
$changed=C::renderEvent($w,$e,'Renombrado',['version'=>'2','fields'=>array_replace($f,['end'=>'2027-06-16T02:00:00Z'])],$now);
check(str_contains(str_replace("\r\n ",'',$changed),'UID:'.$uid."\r\n")&&str_contains($changed,"SEQUENCE:2\r\n"));
check(!str_contains(str_replace("\r\n ",'',C::renderEvent(str_repeat('c',32),$e,$title,$t,$now)),'UID:'.$uid."\r\n"));
reject(fn()=>C::renderEvent($w,$e,"X\r\nATTENDEE:foo",$t,$now));
reject(fn()=>C::renderEvent($w,$e,'',['version'=>'1','fields'=>$f],$now));
reject(fn()=>C::renderEvent($w,$e,'X',['version'=>'2','fields'=>null],$now));
reject(fn()=>C::renderEvent($w,$e,'X',$t,0));reject(fn()=>C::renderEvent('bad',$e,'X',$t,$now));
echo "$n private main event calendar checks passed\n";
