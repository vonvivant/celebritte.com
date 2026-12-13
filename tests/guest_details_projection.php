<?php
declare(strict_types=1);
foreach (['EventSchedule','Wishlist','PdoGuestDetails'] as $name) require __DIR__.'/../src/Event/'. $name .'.php';
use Celebritte\Event\PdoGuestDetails;
set_error_handler(static function(int $severity,string $message):never {throw new ErrorException($message,0,$severity);});
$n=0;
function ck(bool $ok):void{global $n;if(!$ok)throw new RuntimeException('Assertion '.($n+1));++$n;}
function rejects(callable $f):void{try{$f();}catch(InvalidArgumentException){ck(true);return;}ck(false);}
$a=['id'=>'a','title'=>'<script>literal</script>','start'=>'2027-01-01T12:00:00Z','end'=>'2027-01-01T13:00:00Z','visibility'=>'guests','version'=>1];
$b=array_replace($a,['id'=>'b','title'=>'Primero','start'=>'2027-01-01T10:00:00Z','end'=>'2027-01-01T11:00:00Z']);
$p=array_replace($a,['id'=>'p','title'=>'PRIVATE','visibility'=>'private']);
$g=['id'=>'g','title'=>'Regalo','description'=>'<b>Texto</b>','quantity'=>2,'priority'=>2,'status'=>'desired','visibility'=>'guests','link'=>'https://example.org/gift','actor'=>'SECRET'];
$h=array_replace($g,['id'=>'h','priority'=>5,'title'=>'Prioritario','status'=>'received','link'=>null]);
$q=array_replace($g,['id'=>'q','visibility'=>'private','title'=>'PRIVATE']);
$o=PdoGuestDetails::project([$a,$p,$b],[$g,$q,$h]);
ck(count($o['schedule'])===2&&count($o['wishlist'])===2);
ck(array_column($o['schedule'],'title')===['Primero','<script>literal</script>']);
ck(array_column($o['wishlist'],'title')===['Prioritario','Regalo']);
ck(array_keys($o['schedule'][0])===['title','start','end']);
ck(array_keys($o['wishlist'][0])===['title','description','quantity','status','link']);
ck($o['wishlist'][1]['description']==='<b>Texto</b>');
ck($o['wishlist'][1]['link']==='https://example.org/gift');
ck($o['wishlist'][0]['link']===null);
ck(PdoGuestDetails::project([$p],[$q])===['schedule'=>[],'wishlist'=>[]]);
ck(PdoGuestDetails::project([],[])===['schedule'=>[],'wishlist'=>[]]);
foreach(['javascript:alert(1)','http://example.org','https://user:pass@example.org'] as $url)rejects(fn()=>PdoGuestDetails::project([], [array_replace($g,['link'=>$url])]));
rejects(fn()=>PdoGuestDetails::project([array_replace($a,['end'=>$a['start']])],[]));
rejects(fn()=>PdoGuestDetails::project([$a,$a],[]));
rejects(fn()=>PdoGuestDetails::project([],[$g,$g]));
rejects(fn()=>PdoGuestDetails::project(array_fill(0,501,$a),[]));
rejects(fn()=>PdoGuestDetails::project([],array_fill(0,501,$g)));
rejects(fn()=>PdoGuestDetails::project([], [array_replace($g,['quantity'=>10001])]));
echo "$n guest details projection checks passed\n";
