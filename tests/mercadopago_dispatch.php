<?php
declare(strict_types=1);
foreach (['PriceQuote','PaymentReconciliation','PdoBillingDispatch','MercadoPago','MercadoPagoDispatch','PdoMercadoPagoPreferenceStore'] as $file) require __DIR__.'/../src/Billing/'.$file.'.php';
use Celebritte\Billing\{BillingDispatchClaim,MercadoPagoTransport,MercadoPago,MercadoPagoPreferenceStore,MercadoPagoDispatch};
final class ClaimFixture implements BillingDispatchClaim {
    public array $claim=[];
    public function claim(string $digest,string $workspace,string $event,string $order):array{return $this->claim;}
}
final class ProviderFixture implements MercadoPagoTransport {
    public int $calls=0;public bool $fail=false;public array $response=[];
    public function request(string $method,string $path,?string $body=null):array{$this->calls++;if($this->fail)throw new RuntimeException('timeout');return $this->response;}
}
final class ReceiptFixture implements MercadoPagoPreferenceStore {
    public ?array $saved=null;public bool $fail=false,$denied=false;public int $writes=0;
    public function record(string $workspace,string $event,string $order,array $preference):void{$this->writes++;if($this->fail)throw new RuntimeException('commit failed');$this->saved=$preference;}
    public function read(string $digest,string $workspace,string $event,string $order):?array{return $this->denied?null:$this->saved;}
}
$n=0;function ck(bool $v):void{global $n;if(!$v)throw new RuntimeException('Assertion '.($n+1));$n++;}
$w=str_repeat('a',32);$e=str_repeat('b',32);$o=str_repeat('c',32);$digest=str_repeat('d',32);$now=1800000000;
$claims=new ClaimFixture();$network=new ProviderFixture();$store=new ReceiptFixture();
$dispatch=new MercadoPagoDispatch($claims,new MercadoPago($network,'12345','sandbox'),$store);
$claim=['result'=>'CLAIMED','orderId'=>$o,'idempotencyKey'=>$o,'quote'=>['workspaceId'=>$w,'eventId'=>$e,'market'=>'AR','currency'=>'ARS','totalMinor'=>100,'issuedAt'=>$now-1,'expiresAt'=>$now+900]];
$network->response=['id'=>'preference','external_reference'=>$o,'collector_id'=>12345,'init_point'=>'https://www.mercadopago.com.ar/checkout/test'];
$start=fn()=>$dispatch->start($digest,$w,$e,$o,$now);
$claims->claim=['result'=>'DENIED'];ck($start()===['result'=>'DENIED']&&$network->calls===0);
$claims->claim=['result'=>'RECONCILE'];ck($start()===['result'=>'RECONCILE']&&$network->calls===0);
$claims->claim=$claim;$network->fail=true;ck($start()===['result'=>'RECONCILE']&&$network->calls===1&&$store->writes===0);
$claims->claim=['result'=>'RECONCILE'];ck($start()===['result'=>'RECONCILE']&&$network->calls===1);
$claims->claim=$claim;$network->fail=false;$store->fail=true;ck($start()===['result'=>'RECONCILE']&&$network->calls===2&&$store->saved===null);
$claims->claim=['result'=>'RECONCILE'];ck($start()===['result'=>'RECONCILE']&&$network->calls===2);
$claims->claim=$claim;$store->fail=false;$store->denied=true;ck($start()===['result'=>'RECONCILE']&&$store->saved!==null&&$network->calls===3);
$claims->claim=['result'=>'RECONCILE'];$store->denied=false;$out=$start();ck($out['result']==='READY'&&$out['orderId']===$o&&$network->calls===3);
$store->denied=true;ck($start()===['result'=>'RECONCILE']&&$network->calls===3);
$claims->claim=$claim;$claims->claim['quote']['eventId']=$w;try{$start();throw new LogicException('Expected scope rejection');}catch(RuntimeException){ck($network->calls===3);}
echo "$n Mercado Pago dispatch orchestration checks passed\n";
