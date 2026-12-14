<?php
declare(strict_types=1);
foreach (['Event/RememberPlanner','Event/EventTiming','Sharing/PublishedEventCalendar'] as $file) require __DIR__.'/../src/'.$file.'.php';
use Celebritte\Sharing\PublishedEventCalendar as C;
$n=0;function ck(bool $ok):void{global $n;if(!$ok)throw new RuntimeException('Assertion '.($n+1));++$n;}
function reject(callable $f):void{try{$f();throw new LogicException('Expected rejection');}catch(InvalidArgumentException){ck(true);}}
$w=str_repeat('a',32);$e=str_repeat('b',32);$t=['start'=>'2027-06-15T21:30:00Z','end'=>'2027-06-16T01:00:00Z','zone'=>'America/Argentina/Buenos_Aires','sequence'=>7,'updatedAt'=>1797150000];
$title="Fiesta; ".str_repeat('ñ',80).", familia\\amigos\r\nATTENDEE:literal";
$p=C::projection($title,$t);ck(array_keys($p)===['title','start','end','zone']&&!str_contains($p['title'],"\n")&&$p['zone']===$t['zone']);
$ics=C::render($w,$e,$title,$t,true);$plain=str_replace("\r\n ",'',$ics);
ck(str_contains($ics,"DTSTART:20270615T213000Z\r\n")&&str_contains($ics,"DTEND:20270616T010000Z\r\n"));
ck(str_contains($ics,"CLASS:PRIVATE\r\n")&&str_contains($ics,"SEQUENCE:7\r\n")&&!str_contains($ics,"\r\nATTENDEE:")&&!str_contains($ics,$w)&&!str_contains($ics,$e)&&!str_contains($ics,'URL:'));
ck(str_contains($plain,'SUMMARY:Fiesta\\; '.str_repeat('ñ',80).'\\, familia\\\\amigos  ATTENDEE:literal'));
foreach(explode("\r\n",$ics) as $line)ck(strlen($line)<=75&&preg_match('//u',$line)===1);
preg_match('/UID:([^\r]+)\r\n/',$plain,$m);$uid=$m[1];
$changed=C::render($w,$e,'Otro',array_replace($t,['sequence'=>8]),false);ck(str_contains(str_replace("\r\n ",'',$changed),'UID:'.$uid."\r\n")&&str_contains($changed,"CLASS:PUBLIC\r\n")&&str_contains($changed,"SEQUENCE:8\r\n"));
ck(C::projection(" \r\n ",$t)['title']==='Celebritte');
foreach([['sequence'=>0],['sequence'=>'7'],['updatedAt'=>0],['zone'=>'bad'],['start'=>'2027-02-30T12:00:00Z'],['end'=>$t['start']]] as $bad)reject(fn()=>C::projection('Title',array_replace($t,$bad)));
reject(fn()=>C::render('bad',$e,'Title',$t,false));reject(fn()=>C::projection("\xff",$t));
echo "$n published event calendar checks passed\n";
