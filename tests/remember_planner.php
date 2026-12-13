<?php
declare(strict_types=1);
require __DIR__.'/../src/Event/RememberPlanner.php';
use Celebritte\Event\RememberPlanner as R;
set_error_handler(static function(int $severity,string $message):never{throw new ErrorException($message,0,$severity);});
$n=0;function ck(bool $ok):void{global $n;if(!$ok)throw new RuntimeException('Assertion '.($n+1));++$n;}
function reject(callable $f):void{try{$f();}catch(InvalidArgumentException){ck(true);return;}ck(false);}
$ba='America/Argentina/Buenos_Aires';$ny='America/New_York';$anchor='2027-06-15T21:30:00Z';
foreach([-365,-180,-120,-100,-90,-60,-45,-30,-21,-15,-14,-7,-3,-1,0,1,7,30] as $offset){
    $p=R::relative($anchor,$ba,$offset,'days');ck($p['utc']===gmdate('Y-m-d\TH:i:s\Z',strtotime($anchor)+$offset*86400)&&$p['status']==='planned');
}
ck(R::relative($anchor,$ba,-6,'hours')['utc']==='2027-06-15T15:30:00Z');
$start='2027-03-14T16:00:00Z';
ck(R::relative($start,$ny,-1,'days')['utc']==='2027-03-13T17:00:00Z');
ck(R::relative($start,$ny,-24,'hours')['utc']==='2027-03-13T16:00:00Z');
ck(R::relative('2027-11-07T06:30:00Z',$ny,0,'days')['utc']==='2027-11-07T06:30:00Z');
ck(R::relative('2027-11-07T06:30:00Z',$ny,0,'hours')['utc']==='2027-11-07T06:30:00Z');
ck(R::relative('2027-03-15T06:30:00Z',$ny,-1,'days')['status']==='nonexistent');
$once=fn(string $local,string $zone,string $fold='reject',?array $quiet=null)=>R::recurring($local,$zone,'once',1,1,$fold,$quiet)[0];
ck($once('2027-03-14T02:30:00',$ny)['status']==='nonexistent');
ck($once('2027-11-07T01:30:00',$ny)['status']==='ambiguous');
ck($once('2027-11-07T01:30:00',$ny,'earlier')['utc']==='2027-11-07T05:30:00Z');
ck($once('2027-11-07T01:30:00',$ny,'later')['utc']==='2027-11-07T06:30:00Z');
ck($once('2027-04-04T01:45:00','Australia/Lord_Howe','earlier')['utc']==='2027-04-03T14:45:00Z');
ck($once('2027-04-04T01:45:00','Australia/Lord_Howe','later')['utc']==='2027-04-03T15:15:00Z');
ck($once('2011-12-30T12:00:00','Pacific/Apia')['status']==='nonexistent');
ck($once('2027-01-01T12:00:00','Asia/Kathmandu')['utc']==='2027-01-01T06:15:00Z');
$daily=R::recurring('2027-03-13T02:30:00',$ny,'daily',1,3);ck(array_column($daily,'status')===['planned','nonexistent','planned']&&$daily[2]['utc']==='2027-03-15T06:30:00Z');
$weekly=R::recurring('2027-03-07T12:00:00',$ny,'weekly',1,3);ck(array_column($weekly,'utc')===['2027-03-07T17:00:00Z','2027-03-14T16:00:00Z','2027-03-21T16:00:00Z']);
$monthly=R::recurring('2027-01-31T12:00:00','UTC','monthly',1,4);ck(array_column($monthly,'status')===['planned','invalid-month-day','planned','invalid-month-day']&&$monthly[2]['utc']==='2027-03-31T12:00:00Z');
$yearly=R::recurring('2028-02-29T12:00:00','UTC','yearly',1,5);ck(array_column($yearly,'status')===['planned','invalid-month-day','invalid-month-day','invalid-month-day','planned']&&$yearly[4]['utc']==='2032-02-29T12:00:00Z');
$custom=R::recurring('2027-01-01T12:00:00','UTC','daily',3,4);ck(array_column($custom,'local')===['2027-01-01T12:00:00','2027-01-04T12:00:00','2027-01-07T12:00:00','2027-01-10T12:00:00']);
$quiet=['start'=>'22:00','end'=>'08:00'];
foreach(['00:00','07:59','08:00','12:00','21:59','22:00','23:59'] as $time){
    $p=$once('2027-01-01T'.$time.':00','UTC','reject',$quiet);
    $blocked=$time<'08:00'||$time>='22:00';ck($p['status']===($blocked?'quiet-hours':'planned')&&($p['utc']===null)===$blocked);
}
ck($once('2027-01-01T12:00:00','UTC','reject',['start'=>'12:00','end'=>'13:00'])['status']==='quiet-hours');
ck($once('2027-01-01T13:00:00','UTC','reject',['start'=>'12:00','end'=>'13:00'])['status']==='planned');
ck(R::relative('2027-01-01T04:00:00Z',$ba,0,'hours','reject',$quiet)['status']==='quiet-hours');
$many=R::recurring('2027-01-01T12:00:00','UTC','daily',1,R::MAX_OCCURRENCES);ck(count($many)===366&&$many[365]['ordinal']===365);
foreach(['2027-02-29T00:00:00','2027-01-01T24:00:00','2027-01-01T00:00','2027-01-01T00:00:00Z','1999-12-31T00:00:00','2101-01-01T00:00:00',"2027-01-01T00:00:00\n"] as $bad)reject(fn()=>$once($bad,'UTC'));
foreach(['+03:00','EST','Not/AZone',''] as $bad)reject(fn()=>$once('2027-01-01T12:00:00',$bad));
foreach([['start'=>'08:00','end'=>'08:00'],['start'=>'24:00','end'=>'08:00'],['start'=>'08:00'],['start'=>'08:00','end'=>'09:00','extra'=>true]] as $bad)reject(fn()=>$once('2027-01-01T12:00:00','UTC','reject',$bad));
foreach([['once',1,2],['daily',0,1],['daily',1,367],['weekly',53,1],['monthly',13,1],['yearly',11,1],['bad',1,1]] as [$freq,$interval,$count])reject(fn()=>R::recurring('2027-01-01T12:00:00','UTC',$freq,$interval,$count));
reject(fn()=>$once('2027-01-01T12:00:00','UTC','bad'));
reject(fn()=>R::relative($anchor,$ba,367,'days'));reject(fn()=>R::relative($anchor,$ba,-8785,'hours'));reject(fn()=>R::relative($anchor,$ba,0,'months'));
reject(fn()=>R::relative('2027-01-01T12:00:00+00:00',$ba,0,'days'));
reject(fn()=>R::recurring('2100-12-31T12:00:00','UTC','daily',1,2));
echo "$n Remember recurrence, IANA, relative date and quiet-hour checks passed\n";
