<?php
declare(strict_types=1);
foreach(['Billing/PriceQuote','Billing/PaymentReconciliation','Billing/MercadoPago','Billing/MercadoPagoInbox','Security/AuthThrottle','Security/FixedWindow','Http/MercadoPagoWebhookRouter'] as $file)require __DIR__.'/../src/'.$file.'.php';
use Celebritte\Billing\{MercadoPagoInbox,MercadoPagoReconcileTarget,MercadoPagoInboxWorker,MercadoPagoTransport,MercadoPago,MercadoPagoWebhook,VerifiedPayment};
use Celebritte\Http\MercadoPagoWebhookRouter;
use Celebritte\Security\RateLimitStore;
final class InboxFixture implements MercadoPagoInbox {
 public array $calls=[];public bool $fail=false,$conflict=false,$stale=false;public ?array $job=null;
 public function accept(string $requestId,string $paymentId):bool{$this->calls[]=[$requestId,$paymentId];if($this->fail)throw new RuntimeException('commit');return !$this->conflict;}
 public function claim():?array{return $this->job;}
 public function complete(string $key,int $attempt,string $outcome):bool{$this->calls[]=[$key,$attempt,$outcome];return !$this->stale;}
}
final class HookQuota implements RateLimitStore {
 public bool $allow=true;private array $state=['last'=>0,'buckets'=>[]];
 public function consume(array $rules):bool{if(!$this->allow)return false;[$this->state,$allowed]=\Celebritte\Security\FixedWindow::charge($this->state,$rules,1800000000);return $allowed;}
}
final class LookupFixture implements MercadoPagoTransport {
 public bool $fail=false;public int $calls=0;
 public function request(string $method,string $path,?string $body=null):array{$this->calls++;if($this->fail)throw new RuntimeException('timeout');if($method!=='GET'||$body!==null||$path!=='/v1/payments/123')throw new LogicException('Unexpected I/O');return ['id'=>123,'collector_id'=>456,'external_reference'=>str_repeat('a',32),'currency_id'=>'ARS','live_mode'=>false,'transaction_amount'=>10,'transaction_amount_refunded'=>0,'status'=>'approved','date_last_updated'=>'2027-01-01T00:00:00Z'];}
}
final class TargetFixture implements MercadoPagoReconcileTarget {public int $calls=0;public function apply(VerifiedPayment $payment):string{$this->calls++;return $payment->totalMinor===1000?'GRANT_ONCE':'REVIEW_MISMATCH';}}
$n=0;function ck(bool $ok):void{global $n;if(!$ok)throw new RuntimeException('Assertion '.($n+1));$n++;}
$secret=str_repeat('s',32);$now=1800000000;$req='req-123';$id='123';$sig='ts='.$now.',v1='.hash_hmac('sha256','id:123;request-id:req-123;ts:'.$now.';',$secret);
$inbox=new InboxFixture();$quota=new HookQuota();$router=new MercadoPagoWebhookRouter(new MercadoPagoWebhook($secret),$inbox,$quota,str_repeat('k',32));
$body='{"type":"payment","data":{"id":"123"},"status":"approved"}';$base=['HTTPS'=>'on','HTTP_HOST'=>'celebritte.com','REQUEST_METHOD'=>'POST','REQUEST_URI'=>'/mercadopago-webhook-lab?data.id=123&type=payment','HTTP_X_REQUEST_ID'=>$req,'HTTP_X_SIGNATURE'=>$sig,'REMOTE_ADDR'=>'192.0.2.1','CONTENT_TYPE'=>'application/json','CONTENT_LENGTH'=>(string)strlen($body)];
$send=function(array $override=[],?string $b=null)use($router,$base,$body,$now):int{$stream=fopen('php://temp','w+b');fwrite($stream,$b??$body);rewind($stream);try{return $router->route(array_replace($base,$override),$stream,$now);}finally{fclose($stream);}};
ck($send()===200&&$inbox->calls===[[$req,$id]]);
ck($send(['REQUEST_URI'=>'/mercadopago-webhook-lab?type=payment&data.id=123'])===200);
$before=count($inbox->calls);foreach([[['HTTPS'=>'off'],403],[['HTTP_X_SIGNATURE'=>'bad'],403],[['HTTP_X_REQUEST_ID'=>'other'],403],[['REQUEST_METHOD'=>'GET'],405],[['REQUEST_URI'=>$base['REQUEST_URI'].'&data.id=123'],404],[['HTTP_X_FORWARDED_FOR'=>'x'],400],[['CONTENT_LENGTH'=>'16385'],413],[['CONTENT_TYPE'=>'text/plain'],415],[['CONTENT_LENGTH'=>'1'],400]] as [$over,$status])ck($send($over)===$status);
$bad='{"type":"payment","data":{"id":"124"}}';ck($send(['CONTENT_LENGTH'=>(string)strlen($bad)],$bad)===400&&count($inbox->calls)===$before);
$quota->allow=false;ck($send()===429&&count($inbox->calls)===$before);$quota->allow=true;
$inbox->conflict=true;ck($send()===409);$inbox->conflict=false;$inbox->fail=true;ck($send()===503);$inbox->fail=false;
$lookup=new LookupFixture();$target=new TargetFixture();$worker=new MercadoPagoInboxWorker($inbox,new MercadoPago($lookup,'456','sandbox'),$target);
ck($worker->once()==='IDLE'&&$lookup->calls===0);
$key=str_repeat('a',64);$inbox->job=['key'=>$key,'attempt'=>1,'paymentId'=>'123'];
ck($worker->once()==='GRANT_ONCE'&&end($inbox->calls)===[$key,1,'GRANT_ONCE']&&$target->calls===1);
$lookup->fail=true;ck($worker->once()==='RETRY'&&end($inbox->calls)===[$key,1,'RETRY']&&$target->calls===1);
$inbox->stale=true;ck($worker->once()==='STALE_LEASE');
echo "$n Mercado Pago inbox contract checks passed\n";
