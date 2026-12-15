<?php
declare(strict_types=1);
require __DIR__.'/../src/Event/RememberPlanner.php';
use Celebritte\Event\RememberPlanner as R;
set_error_handler(static function(int $severity,string $message):never{throw new ErrorException($message,0,$severity);});
$n=0;
function ck(bool $ok):void{global $n;if(!$ok)throw new RuntimeException('Assertion '.($n+1));++$n;}
function reject(callable $f):void{try{$f();}catch(InvalidArgumentException){ck(true);return;}ck(false);}
$once=fn(string $local,string $zone,?array $quiet=null)=>R::recurring($local,$zone,'once',1,1,'reject',$quiet)[0];
// Civil times within the supported years can still resolve outside the UTC ledger range.
reject(fn()=>$once('2000-01-01T00:00:00','Asia/Tokyo'));
reject(fn()=>$once('2100-12-31T23:59:59','America/New_York'));
reject(fn()=>$once('2000-01-01T00:00:00','Asia/Tokyo',['start'=>'00:00','end'=>'01:00']));
reject(fn()=>R::relative('2000-01-01T00:00:00Z','Asia/Tokyo',-1,'hours'));
reject(fn()=>R::relative('2100-12-31T23:00:00Z','America/New_York',1,'hours'));
reject(fn()=>R::relative('2000-01-01T23:30:00Z','Asia/Tokyo',-1,'days'));
reject(fn()=>R::recurring('2100-12-30T23:59:59','America/New_York','daily',1,2));
ck($once('2000-01-01T09:00:00','Asia/Tokyo')['utc']==='2000-01-01T00:00:00Z');
ck($once('2100-12-31T18:59:59','America/New_York')['utc']==='2100-12-31T23:59:59Z');
ck($once('2000-01-01T00:00:00','UTC')['utc']==='2000-01-01T00:00:00Z');
ck($once('2100-12-31T23:59:59','UTC')['utc']==='2100-12-31T23:59:59Z');
ck(R::relative('2000-01-01T00:00:00Z','Asia/Tokyo',0,'hours')['utc']==='2000-01-01T00:00:00Z');
ck(R::relative('2100-12-31T23:59:59Z','America/New_York',0,'days')['utc']==='2100-12-31T23:59:59Z');
ck(R::legacyUtcBoundary('2000-01-01T00:00:00','Asia/Tokyo','once',1,1,'reject',null));
ck(!R::legacyUtcBoundary('2000-01-01T09:00:00','Asia/Tokyo','once',1,1,'reject',null));
// Repair must validate every civil occurrence, not merely stop at the first UTC boundary.
reject(fn()=>R::legacyUtcBoundary('2100-12-31T23:59:59','America/New_York','daily',1,2,'reject',null));
try{$once('2000-01-01T00:00:00','Asia/Tokyo');ck(false);}catch(\Celebritte\Event\RememberUtcRangeException){ck(true);}
echo "$n reminder UTC boundary checks passed\n";
