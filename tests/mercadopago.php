<?php
declare(strict_types=1);
require __DIR__.'/../src/Billing/PriceQuote.php';
require __DIR__.'/../src/Billing/PaymentReconciliation.php';
require __DIR__.'/../src/Billing/MercadoPago.php';
use Celebritte\Billing\{MercadoPago,MercadoPagoTransport,MercadoPagoWebhook};
final class FakeMp implements MercadoPagoTransport {
    public array $calls=[]; public array $response=[];
    public function request(string $method,string $path,?string $body=null):array{$this->calls[]=[$method,$path,$body];return $this->response;}
}
$n=0;function ck(bool $ok):void{global $n;if(!$ok)throw new RuntimeException('Assertion '.($n+1));++$n;}
function reject(callable $f):void{try{$f();}catch(InvalidArgumentException|RuntimeException){ck(true);return;}ck(false);}
$fake=new FakeMp();$mp=new MercadoPago($fake,'12345','sandbox');$id=str_repeat('a',32);$now=1800000000;
$claim=['result'=>'CLAIMED','orderId'=>$id,'idempotencyKey'=>$id,'quote'=>['market'=>'AR','currency'=>'ARS','totalMinor'=>123456,'issuedAt'=>$now-5,'expiresAt'=>$now+800]];
$pref=['id'=>'12345-pref','external_reference'=>$id,'collector_id'=>12345,'init_point'=>'https://www.mercadopago.com.ar/checkout/v1/redirect?pref_id=12345-pref'];$fake->response=$pref;
$o=$mp->createPreference($claim,$now);ck($o['orderId']===$id&&$o['preferenceId']==='12345-pref');ck($fake->calls[0][0]==='POST'&&$fake->calls[0][1]==='/checkout/preferences'&&str_contains($fake->calls[0][2],'"unit_price":1234.56'));
$req=json_decode($fake->calls[0][2],true);ck($req['expires']===true&&$req['external_reference']===$id&&!isset($req['payer']));
$before=count($fake->calls);reject(fn()=>$mp->createPreference(array_replace($claim,['result'=>'RECONCILE']),$now));reject(fn()=>$mp->createPreference($claim,$now+800));ck(count($fake->calls)===$before);
foreach(['https://evil.invalid/checkout/x','https://www.mercadopago.com.ar.evil.invalid/checkout/x','http://www.mercadopago.com.ar/checkout/x','https://user@www.mercadopago.com.ar/checkout/x','https://www.mercadopago.com.ar:444/checkout/x','https://www.mercadopago.com.ar/other','https://www.mercadopago.com.ar/checkout/x#frag'] as $url){$fake->response=array_replace($pref,['init_point'=>$url]);reject(fn()=>$mp->createPreference($claim,$now));}
$fake->response=array_replace($pref,['collector_id'=>999]);reject(fn()=>$mp->createPreference($claim,$now));
$p=['id'=>67890,'collector_id'=>12345,'live_mode'=>false,'currency_id'=>'ARS','external_reference'=>$id,'transaction_amount'=>1234.56,'transaction_amount_refunded'=>0,'status'=>'approved','date_last_updated'=>'2027-01-15T08:00:00.123-03:00'];$fake->response=$p;
$v=$mp->payment('67890');ck($v->totalMinor===123456&&$v->refundedMinor===0&&$v->status==='approved'&&$v->orderId===$id);ck(end($fake->calls)===['GET','/v1/payments/67890',null]);
foreach([[25,'approved','partial_refund'],[1234.56,'refunded','refunded'],[0,'charged_back','chargeback'],[0,'in_process','pending'],[0,'future_status','unknown']] as [$refund,$status,$expected]){$fake->response=array_replace($p,['transaction_amount_refunded'=>$refund,'status'=>$status]);ck($mp->payment('67890')->status===$expected);}
foreach(['id'=>67891,'collector_id'=>999,'live_mode'=>true,'currency_id'=>'USD','external_reference'=>'wrong','transaction_amount'=>1.234,'transaction_amount_refunded'=>1235,'date_last_updated'=>'2027-02-30T08:00:00Z'] as $key=>$bad){$fake->response=array_replace($p,[$key=>$bad]);reject(fn()=>$mp->payment('67890'));}
foreach([0=>0,1=>100,1234=>123400] as $a=>$b)ck(MercadoPago::minor($a)===$b);ck(MercadoPago::minor('0.01')===1&&MercadoPago::decimal(1)==='0.01');ck(MercadoPago::minor(10000000000)===1000000000000);
foreach([-1,'1e2','01.00','1.001',INF,10000000001] as $bad)reject(fn()=>MercadoPago::minor($bad));
$key=str_repeat('k',32);$hook=new MercadoPagoWebhook($key);$request='request-123';$sign=fn(string $ts,string $id='67890',string $rid='request-123')=>'ts='.$ts.',v1='.hash_hmac('sha256','id:'.$id.';request-id:'.$rid.';ts:'.$ts.';',$key);
ck($hook->verify('67890',$request,$sign((string)$now),$now)==='67890');ck($hook->verify('67890',$request,$sign((string)($now*1000)),$now)==='67890');
foreach([[$sign((string)($now-301)),'67890',$request],[$sign((string)($now+301)),'67890',$request],[$sign((string)$now),'67891',$request],[$sign((string)$now),'67890','other'],[$sign((string)$now).',v1='.str_repeat('a',64),'67890',$request],['bad','67890',$request]] as [$sig,$payment,$rid])reject(fn()=>$hook->verify($payment,$rid,$sig,$now));
reject(fn()=>$mp->payment('1/other'));echo "$n Mercado Pago contract checks passed\n";
