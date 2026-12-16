<?php
declare(strict_types=1);
require __DIR__.'/../src/billing-runtime.php';
use Celebritte\Http\{OwnerBillingBackend,OwnerBillingRouter,BillingLabEntry,GuestEventResponse};
use Celebritte\Infrastructure\BillingLabRoutes;
use Celebritte\Security\{SessionTransport,OrganizerThrottle,RateLimitStore};
use Celebritte\Billing\MercadoPagoWebhook;
final class BillingFixture implements OwnerBillingBackend{
 public array $calls=[];public bool $deny=false;public string $result='CREATED';
 public function read(string $d,string $w,string $e):?array{$this->calls[]=func_get_args();return $this->deny?null:['currency'=>'ARS','asOf'=>1000,'plans'=>[],'orders'=>[]];}
 public function create(string $d,string $w,string $e,string $request,string $price,array $selection,?string $coupon):array{$this->calls[]=func_get_args();return ['result'=>$this->result];}
 public function cancel(string $d,string $w,string $e,string $order):array{$this->calls[]=func_get_args();return ['result'=>$this->result];}
 public function dispatch(string $d,string $w,string $e,string $order,int $now):array{$this->calls[]=func_get_args();return ['result'=>$this->result];}
}
final class BillingQuota implements RateLimitStore{public bool $allow=true;public function consume(array $rules):bool{return $this->allow;}}
$n=0;function ck(bool $ok):void{global $n;if(!$ok)throw new RuntimeException('Assertion '.($n+1));++$n;}
$w=str_repeat('a',32);$e=str_repeat('b',32);$id=str_repeat('c',32);$token=str_repeat('d',64);$digest=hash('sha256',$token,true);$now=1800000000;
$root="/owner-billing-lab/$w/$e";$base=['HTTPS'=>'on','HTTP_HOST'=>'celebritte.com','REQUEST_METHOD'=>'GET','REQUEST_URI'=>$root.'/overview','HTTP_COOKIE'=>SessionTransport::SESSION.'='.$token,'REMOTE_ADDR'=>'192.0.2.1'];
$b=new BillingFixture();$q=new BillingQuota();$transport=new SessionTransport(str_repeat('t',32));$router=new OwnerBillingRouter($b,$transport,new OrganizerThrottle($q,str_repeat('q',32)));
$send=function(array $s,string $body='')use($router,$now):GuestEventResponse{$fp=fopen('php://temp','w+b');fwrite($fp,$body);rewind($fp);try{return $router->route($s,$fp,$now);}finally{fclose($fp);}};
$out=$send($base);$data=json_decode($out->body(),true);ck($out->status===200&&$b->calls===[[$digest,$w,$e]]&&isset($data['csrf']));
$post=fn(string $op,string $body,string $csrf)=>array_replace($base,['REQUEST_URI'=>$root.'/'.$op,'REQUEST_METHOD'=>'POST','HTTP_ORIGIN'=>'https://celebritte.com','HTTP_SEC_FETCH_SITE'=>'same-origin','CONTENT_TYPE'=>'application/json','CONTENT_LENGTH'=>(string)strlen($body),'HTTP_X_CELEBRITTE_CSRF'=>$csrf]);
$create=json_encode(['requestKey'=>$id,'priceId'=>$id,'selection'=>(object)['extra'=>2],'couponId'=>null]);ck($send($post('create',$create,$data['csrf']),$create)->status===200&&end($b->calls)===[$digest,$w,$e,$id,$id,['extra'=>2],null]);
$empty=json_encode(['requestKey'=>$id,'priceId'=>$id,'selection'=>(object)[],'couponId'=>null]);ck($send($post('create',$empty,$data['csrf']),$empty)->status===200&&end($b->calls)===[$digest,$w,$e,$id,$id,[],null]);
$body=json_encode(['orderId'=>$id]);$b->result='CANCELLED';ck($send($post('cancel',$body,$data['csrf']),$body)->status===200&&end($b->calls)===[$digest,$w,$e,$id]);
$b->result='RECONCILE';ck($send($post('dispatch',$body,$data['csrf']),$body)->status===200&&end($b->calls)===[$digest,$w,$e,$id,$now]);
$before=count($b->calls);
foreach([['HTTP_COOKIE'=>''],['HTTP_COOKIE'=>$base['HTTP_COOKIE'].'; '.$base['HTTP_COOKIE']],['HTTP_ORIGIN'=>'https://evil.invalid'],['HTTP_SEC_FETCH_SITE'=>'cross-site'],['HTTP_X_CELEBRITTE_CSRF'=>$transport->csrf(SessionTransport::SESSION,$token,'owner_publication_mutation',$now)]] as $over)ck($send(array_replace($post('dispatch',$body,$data['csrf']),$over),$body)->status===403);
foreach([str_replace('{}','[]',$empty),str_replace('"extra":2','"extra":0',$create),str_replace('"couponId":null','"couponId":null,"couponId":null',$create),str_replace('"extra":2','"extra":2.5',$create)] as $bad)ck($send($post('create',$bad,$data['csrf']),$bad)->status===400);
ck(count($b->calls)===$before);$q->allow=false;ck($send($base)->status===429&&count($b->calls)===$before);$q->allow=true;$b->deny=true;ck($send($base)->status===404);$b->deny=false;
foreach(['PROVIDER_DISABLED'=>503,'OPEN_ORDER'=>409,'QUOTE_EXPIRED'=>409,'DENIED'=>404] as $result=>$status){$b->result=$result;ck($send($post('dispatch',$body,$data['csrf']),$body)->status===$status);}
$factoryCalls=0;$routes=new BillingLabRoutes($router,null);$factory=function()use(&$factoryCalls,$routes){++$factoryCalls;return $routes;};
$entry=function(array $s,bool $enabled=true,?MercadoPagoWebhook $verifier=null)use($factory,$now):GuestEventResponse{$fp=fopen('php://temp','w+b');try{return BillingLabEntry::dispatch($enabled,$s,$fp,$now,$factory,static fn($name)=>'<body data-lab-path=""></body>',$verifier);}finally{fclose($fp);}};
ck($entry($base,false)->status===503&&$factoryCalls===0);
$panel=array_replace($base,['REQUEST_URI'=>"/owner-billing-panel-lab/$w/$e"]);ck($entry($panel)->status===200&&$factoryCalls===0);
ck($entry(array_replace($panel,['HTTP_COOKIE'=>'']))->status===403&&$factoryCalls===0);
$hook=array_replace($base,['REQUEST_URI'=>'/mercadopago-webhook-lab?data.id=123&type=payment','REQUEST_METHOD'=>'POST','HTTP_X_REQUEST_ID'=>'req','HTTP_X_SIGNATURE'=>'bad','CONTENT_TYPE'=>'application/json','CONTENT_LENGTH'=>'32']);
ck($entry($hook)->status===503&&$factoryCalls===0);
$secret=str_repeat('s',32);$verifier=new MercadoPagoWebhook($secret);ck($entry($hook,true,$verifier)->status===403&&$factoryCalls===0);
$hook['HTTP_X_SIGNATURE']='ts='.$now.',v1='.hash_hmac('sha256','id:123;request-id:req;ts:'.$now.';',$secret);
ck($entry(array_replace($hook,['CONTENT_LENGTH'=>'16385']),true,$verifier)->status===413&&$factoryCalls===0);
ck($entry($hook,true,$verifier)->status===503&&$factoryCalls===1);
$isolatedCalls=['owner'=>0,'hook'=>0];
$ownerOnly=function()use(&$isolatedCalls,$router){++$isolatedCalls['owner'];return $router;};
$hookOnly=function()use(&$isolatedCalls){++$isolatedCalls['hook'];return null;};
$strict=function(array $s,?callable $owner=null,?callable $hookFactory=null,?MercadoPagoWebhook $v=null,bool $enabled=true)use($now):GuestEventResponse{
    $fp=fopen('php://temp','r+b');try{return BillingLabEntry::dispatchRestricted($enabled,$s,$fp,$now,$owner,$hookFactory,$v,static fn($name)=>'<body data-lab-path=""></body>');}finally{fclose($fp);}
};
ck($strict($base,null,$hookOnly)->status===503&&array_sum($isolatedCalls)===0);
ck($strict($base,$ownerOnly,$hookOnly,null,false)->status===503&&array_sum($isolatedCalls)===0);
ck($strict($base,$ownerOnly,$hookOnly)->status===200&&$isolatedCalls===['owner'=>1,'hook'=>0]);
ck($strict($panel,$ownerOnly,$hookOnly)->status===200&&$isolatedCalls===['owner'=>1,'hook'=>0]);
ck($strict($hook,$ownerOnly,null,$verifier)->status===503&&$isolatedCalls===['owner'=>1,'hook'=>0]);
ck($strict(array_replace($hook,['HTTP_X_SIGNATURE'=>'bad']),$ownerOnly,$hookOnly,$verifier)->status===403&&$isolatedCalls===['owner'=>1,'hook'=>0]);
ck($strict($hook,$ownerOnly,$hookOnly,$verifier)->status===503&&$isolatedCalls===['owner'=>1,'hook'=>1]);
echo "$n owner billing HTTP/mount checks passed\n";
