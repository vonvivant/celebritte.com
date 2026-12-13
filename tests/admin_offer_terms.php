<?php
declare(strict_types=1);
require __DIR__.'/../src/Billing/PriceQuote.php';
require __DIR__.'/../src/Admin/AdminOfferTerms.php';
use Celebritte\Admin\{AdminCoupon,AdminFreeCampaign,AdminOfferTerms};
set_error_handler(static function(int $severity,string $message):never{throw new ErrorException($message,0,$severity);});
$n=0;function ck(bool $ok):void{global $n;if(!$ok)throw new RuntimeException('Assertion '.($n+1));++$n;}
function reject(callable $f):void{try{$f();}catch(InvalidArgumentException){ck(true);return;}ck(false);}
$id=str_repeat('a',32);$price=str_repeat('b',32);$now=1800000000;
ck((new AdminCoupon($id,$price,'fixed',1,$now,1))->maxUses===1);ck((new AdminCoupon($id,$price,'percent',10000,$now,1000000))->value===10000);
foreach([['percent',10001,1],['fixed',0,1],['wrong',1,1],['fixed',1,0],['fixed',1,1000001]] as [$kind,$amount,$max])reject(fn()=>new AdminCoupon($id,$price,$kind,$amount,$now,$max));
ck((new AdminFreeCampaign($id,$price,$now,$now+10,100,5))->maxPerWorkspace===5);
foreach([[0,$now,1,1],[$now,$now,1,1],[$now,$now+1,0,1],[$now,$now+1,1,2],[$now,$now+1,1000001,1]] as [$from,$until,$max,$per])reject(fn()=>new AdminFreeCampaign($id,$price,$from,$until,$max,$per));
ck(AdminOfferTerms::version('9007199254740993')===9007199254740993);ck(AdminOfferTerms::version('999999999999999999')===999999999999999999);
foreach(['0','01','-1','1e3','1000000000000000000'] as $v)reject(fn()=>AdminOfferTerms::version($v));
ck(AdminOfferTerms::within(1,10,1,10));ck(!AdminOfferTerms::within(0,10,1,10));ck(!AdminOfferTerms::within(1,11,1,10));ck(!AdminOfferTerms::within(5,5,1,10));
ck(!AdminOfferTerms::overlaps(1,5,5,10));ck(AdminOfferTerms::overlaps(1,6,5,10));ck(AdminOfferTerms::overlaps(1,10,2,3));
AdminOfferTerms::reason('Campaña especial');ck(true);foreach(['ab',' leading','trailing ',"two\nlines",str_repeat('x',241)] as $reason)reject(fn()=>AdminOfferTerms::reason($reason));
echo "$n admin offer terms checks passed\n";
