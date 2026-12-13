<?php
declare(strict_types=1);
require __DIR__.'/../src/Billing/PriceQuote.php';
use Celebritte\Billing\{PriceQuote as Q,PriceVersion as V,CouponTerms as C};
$n=0;function ck(bool $v):void {global $n;if(!$v)throw new RuntimeException('Assertion '.($n+1));++$n;}
function reject(callable $f):void {try{$f();throw new LogicException('Expected rejection');}catch(InvalidArgumentException){ck(true);}}
$w=str_repeat('a',32);$e=str_repeat('b',32);$id=str_repeat('c',32);$cid=str_repeat('d',32);$now=1800000000;
$v=new V($id,'plan','AR','ARS',10001,2100,90,$now-1,$now+2000,['music'=>['minor'=>125,'max'=>3],'photos'=>['minor'=>400,'max'=>5]]);
$q=Q::calculate($w,$e,$v,['photos'=>2,'music'=>1],$now);$s=$q->snapshot;
ck($s['subtotalMinor']===10926&&$s['taxMinor']===2294&&$s['totalMinor']===13220);ck(array_column($s['addons'],'code')===['music','photos']);ck($s['durationDays']===90&&$s['priceVersionId']===$id&&$s['eventId']===$e);ck($s['expiresAt']===$now+900&&$q->isCurrent($now)&&!$q->isCurrent($now-1)&&!$q->isCurrent($now+900));
$c=new C($cid,$id,'percent',1000,$now+100);$s=Q::calculate($w,$e,$v,['music'=>1,'photos'=>2],$now,$c)->snapshot;ck($s['discountMinor']===1093&&$s['netMinor']===9833&&$s['taxMinor']===2065&&$s['totalMinor']===11898);ck($s['expiresAt']===$now+100&&$s['couponId']===$cid);
$c=new C($cid,$id,'fixed',1,$now+1000);$s=Q::calculate($w,$e,$v,[],$now,$c)->snapshot;ck($s['discountMinor']===1&&$s['totalMinor']===12100);
$full=new C($cid,$id,'percent',10000,$now+100);reject(fn()=>Q::calculate($w,$e,$v,[],$now,$full));$s=Q::calculate($w,$e,$v,[],$now,$full,true)->snapshot;ck($s['totalMinor']===0&&$s['free']&&$s['taxMinor']===0);
$zero=new V($id,'free','AR','ARS',0,0,1,$now-1,$now+1);reject(fn()=>Q::calculate($w,$e,$zero,[],$now));ck(Q::calculate($w,$e,$zero,[],$now,null,true)->snapshot['expiresAt']===$now+1);
foreach([['unknown'=>1],['music'=>0],['music'=>4],['music'=>'1'],['music'=>1.0],[0=>1]] as $bad)reject(fn()=>Q::calculate($w,$e,$v,$bad,$now));
reject(fn()=>Q::calculate($w,$e,$v,[],$now+2000));reject(fn()=>Q::calculate($w,$e,$v,[],$now-2));reject(fn()=>Q::calculate('bad',$e,$v,[],$now));
foreach([new C($cid,$w,'percent',1000,$now+1),new C($cid,$id,'percent',1000,$now),new C($cid,$id,'fixed',10002,$now+1)] as $bad)reject(fn()=>Q::calculate($w,$e,$v,[],$now,$bad));
$huge=new V($id,'plan','AR','ARS',V::MAX_MINOR,0,1,$now-1,$now+1,['music'=>['minor'=>V::MAX_MINOR,'max'=>100]]);ck(Q::calculate($w,$e,$huge,[],$now)->snapshot['totalMinor']===V::MAX_MINOR);reject(fn()=>Q::calculate($w,$e,$huge,['music'=>100],$now));
$taxed=new V($id,'plan','AR','ARS',V::MAX_MINOR,1,1,$now-1,$now+1);reject(fn()=>Q::calculate($w,$e,$taxed,[],$now));
foreach([[-1,0,1], [1,10001,1],[1,0,0],[V::MAX_MINOR+1,0,1]] as [$base,$tax,$days])reject(fn()=>new V($id,'plan','AR','ARS',$base,$tax,$days,$now-1,$now+1));
reject(fn()=>new V($id,'plan','ar','ARS',1,0,1,$now-1,$now+1));reject(fn()=>new V($id,'plan','AR','ars',1,0,1,$now-1,$now+1));reject(fn()=>new V($id,'plan','AR','ARS',1,0,1,$now,$now));reject(fn()=>new C($cid,$id,'percent',10001,$now+1));
$round=new V($id,'plan','AR','ARS',5,1000,1,$now-1,$now+1);ck(Q::calculate($w,$e,$round,[],$now)->snapshot['taxMinor']===1);
try{$q->snapshot['totalMinor']=0;throw new LogicException('Expected readonly');}catch(Error){ck(true);}
echo "$n billing quote checks passed\n";
