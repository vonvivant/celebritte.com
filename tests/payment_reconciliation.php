<?php
declare(strict_types=1);
require __DIR__.'/../src/Billing/PriceQuote.php';require __DIR__.'/../src/Billing/PaymentReconciliation.php';
use Celebritte\Billing\{BillingOrderState as O,VerifiedPayment as P,PaymentReconciliation as R};
$n=0;function ck(bool $v):void{global $n;if(!$v)throw new RuntimeException('Assertion '.($n+1));++$n;}
function reject(callable $f):void{try{$f();throw new LogicException('Expected rejection');}catch(InvalidArgumentException){ck(true);}}
$id=str_repeat('a',32);$other=str_repeat('b',32);$o=new O($id,'merchant','sandbox','ARS',1000);
$p=fn(string $status,int $time=20,int $refund=0,string $payment='pay1',?string $order=null,string $merchant='merchant',string $env='sandbox',string $currency='ARS',int $total=1000)=>new P($payment,$order??$id,$merchant,$env,$currency,$total,$refund,$status,$time);
foreach(['approved'=>'GRANT_ONCE','pending'=>'KEEP_PENDING','rejected'=>'REJECT','cancelled'=>'CANCEL','unknown'=>'REVIEW_STATUS','partial_refund'=>'REVIEW_STATUS','chargeback'=>'REVOKE_CHARGEBACK'] as $status=>$decision)ck(R::decide($o,$p($status))===$decision);
ck(R::decide($o,$p('refunded',refund:1000))==='REVOKE_REFUND');ck(R::decide($o,$p('refunded',refund:999))==='REVIEW_STATUS');ck(R::decide($o,$p('approved',refund:1))==='REVIEW_STATUS');
foreach([$p('approved',order:$other),$p('approved',merchant:'other'),$p('approved',env:'production'),$p('approved',currency:'USD'),$p('approved',total:999)] as $bad)ck(R::decide($o,$bad)==='REVIEW_MISMATCH');
$approved=new O($id,'merchant','sandbox','ARS',1000,'APPROVED','pay1',20,'approved',0);
ck(R::decide($approved,$p('approved'))==='NOOP');ck(R::decide($approved,$p('approved',21))==='OBSERVE');ck(R::decide($approved,$p('pending',19))==='IGNORE_STALE');ck(R::decide($approved,$p('pending',20))==='REVIEW_CONFLICT');ck(R::decide($approved,$p('pending',21))==='REVIEW_REGRESSION');ck(R::decide($approved,$p('approved',21,payment:'pay2'))==='REVIEW_MISMATCH');
ck(R::decide($approved,$p('partial_refund',21,100))==='REVIEW_STATUS');ck(R::decide($approved,$p('refunded',21,1000))==='REVOKE_REFUND');ck(R::decide($approved,$p('chargeback',21))==='REVOKE_CHARGEBACK');
$refunded=new O($id,'merchant','sandbox','ARS',1000,'REFUNDED','pay1',22,'refunded',1000);ck(R::decide($refunded,$p('approved',23))==='REVIEW_REGRESSION');ck(R::decide($refunded,$p('refunded',23,1000))==='OBSERVE');ck(R::decide($refunded,$p('chargeback',23,1000))==='REVOKE_CHARGEBACK');
$chargeback=new O($id,'merchant','sandbox','ARS',1000,'CHARGEBACK','pay1',22,'chargeback',0);ck(R::decide($chargeback,$p('refunded',23,1000))==='REVIEW_REGRESSION');ck(R::decide($chargeback,$p('chargeback',23))==='OBSERVE');
foreach(['REJECTED','CANCELLED','EXPIRED','REVIEW'] as $state){$order=new O($id,'merchant','sandbox','ARS',1000,$state);ck(R::decide($order,$p('approved'))===($state==='REVIEW'?'REVIEW_MANUAL':'REVIEW_TERMINAL'));}
reject(fn()=>new O($id,'merchant','sandbox','ARS',0));reject(fn()=>new O($id,'merchant','sandbox','ARS',1000,'APPROVED'));reject(fn()=>new O($id,'merchant','sandbox','ARS',1000,'PENDING',null,20,'pending',0));reject(fn()=>new O($id,'merchant','sandbox','ARS',1000,'PENDING','pay1',20,'pending',1001));reject(fn()=>$p('invalid'));reject(fn()=>$p('approved',refund:1001));reject(fn()=>$p('approved',payment:'bad/id'));reject(fn()=>$p('approved',time:0));
reject(fn()=>new O($id,'merchant','sandbox','ARS',1000,'PENDING','pay1',20,'approved',0));
reject(fn()=>new O($id,'merchant','sandbox','ARS',1000,'APPROVED','pay1',20,'approved',1));
reject(fn()=>new O($id,'merchant','sandbox','ARS',1000,'REFUNDED','pay1',20,'refunded',999));
echo "$n payment reconciliation checks passed\n";
