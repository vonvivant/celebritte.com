<?php
declare(strict_types=1);
require __DIR__.'/../src/Event/EventSchedule.php';
require __DIR__.'/../src/Sharing/OrganizerCalendar.php';
use Celebritte\Sharing\OrganizerCalendar;
$n=0;
function check(bool $ok): void { global $n; if (!$ok) throw new RuntimeException('Assertion failed at '.($n+1)); ++$n; }
$w=str_repeat('a',32);$e=str_repeat('b',32);$id=str_repeat('c',32);$other=str_repeat('d',32);$now=1797033600;
$row=['id'=>$id,'title'=>'Recepción, música; brindis \\ '.str_repeat('é',100),'start'=>'2027-01-01T18:00:00Z','end'=>'2027-01-01T19:00:00Z','visibility'=>'private','internal'=>'secret'];
$second=array_replace($row,['id'=>$other,'title'=>'Bienvenida','start'=>'2027-01-01T17:00:00Z','end'=>'2027-01-01T18:00:00Z','visibility'=>'guests']);
$ics=OrganizerCalendar::render($w,$e,[$row,$second],$now);
$unfolded=str_replace("\r\n ",'',$ics);
check(str_starts_with($ics,"BEGIN:VCALENDAR\r\nVERSION:2.0\r\n") && str_ends_with($ics,"END:VCALENDAR\r\n"));
check(substr_count($ics,'BEGIN:VEVENT')===2 && substr_count($ics,'CLASS:PRIVATE')===2);
check(str_contains($unfolded,'SUMMARY:Recepción\\, música\\; brindis \\\\ '.str_repeat('é',100)));
check(strpos($unfolded,'SUMMARY:Bienvenida')<strpos($unfolded,'SUMMARY:Recepción'));
check(str_contains($ics,'DTSTART:20270101T180000Z')&&str_contains($ics,'DTEND:20270101T190000Z'));
check(str_contains($ics,'DTSTAMP:'.gmdate('Ymd\THis\Z',$now)));
check(!str_contains($ics,'secret')&&!str_contains($ics,'URL:')&&!str_contains($ics,'ATTENDEE')&&!str_contains($ics,'ORGANIZER:'));
check(!str_contains($unfolded,$w)&&!str_contains($unfolded,$e)&&!str_contains($unfolded,$id));
foreach (explode("\r\n",$ics) as $line) check(strlen($line)<=75 && preg_match('//u',$line)===1);
preg_match_all('/^UID:(.+)$/m',str_replace("\r",'', $unfolded),$matches);
check(count(array_unique($matches[1]))===2);
$modified=OrganizerCalendar::render($w,$e,[$row+['version'=>'9007199254740993'],$second],$now+60);
check(str_contains(str_replace("\r\n ",'',$modified),$matches[1][0]));
check(!str_contains(str_replace("\r\n ",'',OrganizerCalendar::render($other,$e,[$row,$second],$now)),$matches[1][0]));
foreach ([[$w,$e,[],$now],['bad',$e,[$row],$now],[$w,$e,[$row],0],[$w,$e,[$row],253402300800],[$w,$e,[$row,$row],$now],[$w,$e,['x'=>$row],$now]] as $args) {
    try {OrganizerCalendar::render(...$args);throw new LogicException('Expected rejection');}catch(InvalidArgumentException){check(true);}
}
foreach (['id'=>'unknown','title'=>"bad\r\nATTENDEE:evil",'start'=>'2027-02-30T18:00:00Z','end'=>$row['start'],'visibility'=>'public'] as $key=>$value) {
    try {OrganizerCalendar::render($w,$e,[array_replace($row,[$key=>$value])],$now);throw new LogicException('Expected rejection');}catch(InvalidArgumentException){check(true);}
}
$many=[];for($i=0;$i<500;$i++)$many[]=array_replace($row,['id'=>sprintf('%032x',$i),'title'=>str_repeat('é',200)]);
$large=OrganizerCalendar::render($w,$e,$many,$now);
check(substr_count($large,'BEGIN:VEVENT')===500 && strlen($large)<OrganizerCalendar::MAX_BYTES);
$many[]=array_replace($row,['id'=>sprintf('%032x',500)]);
try {OrganizerCalendar::render($w,$e,$many,$now);throw new LogicException('Expected rejection');}catch(InvalidArgumentException){check(true);}
echo "$n organizer calendar checks passed\n";
