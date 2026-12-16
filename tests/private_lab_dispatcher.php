<?php
declare(strict_types=1);
require __DIR__.'/../src/private-lab-runtime.php';
use Celebritte\Http\PrivateLabDispatcher;
use Celebritte\Security\{SessionTransport,RateLimitStore,SitemapThrottle,UnsubscribeThrottle};
use Celebritte\Billing\MercadoPagoWebhook;
use Celebritte\Http\OrganizerLabEntry;
$n=0;$calls=[];
function ck(bool $ok):void{global $n;if(!$ok)throw new RuntimeException('Private dispatch assertion '.($n+1));++$n;}
$keys=['identity','identity_mail','oidc','organizer','admin','billing_owner','billing_webhook','publication_public','publication_guest','publication_owner','sitemap','unsubscribe'];
$factories=[];
foreach($keys as $key)$factories[$key]=function()use($key,&$calls){$calls[]=$key;return null;};
$dispatcher=new PrivateLabDispatcher($factories);
$id=str_repeat('a',32);$event=str_repeat('b',32);$cookie=SessionTransport::SESSION.'='.str_repeat('c',64);
$send=function(string $path,string $method='GET',array $extra=[],bool $enabled=true,?PrivateLabDispatcher $d=null,string $body='')use($dispatcher,$cookie){
    $server=array_replace(['REQUEST_URI'=>$path,'REQUEST_METHOD'=>$method,'HTTPS'=>'on','HTTP_HOST'=>'celebritte.com','REMOTE_ADDR'=>'192.0.2.1','CONTENT_LENGTH'=>'0','HTTP_COOKIE'=>$cookie],$extra);
    $input=fopen('php://temp','w+b');fwrite($input,$body);rewind($input);
    try{return ($d??$dispatcher)->dispatch($enabled,$server,$input,'es',time());}finally{fclose($input);}
};
ck($send('/auth/login','GET',[],false)->status===503&&$calls===[]);
ck($send('/auth/login','GET',['HTTP_X_FORWARDED_HOST'=>'celebritte.com'])->status===400&&$calls===[]);
ck($send('/auth/login','GET',['HTTPS'=>'off'])->status===403&&$calls===[]);
foreach(['/authentic/login','/owner-publication-labish','/sitemapx.xml','/public-event-lab/../auth/login','/unknown','/index.php'] as $bad){$r=$send($bad);ck($r->status===404&&$calls===[]);}
foreach([['/auth/login','identity'],['/identity-mail-lab/register','identity_mail'],['/oidc-lab','oidc'],["/organizer/$id/$event",'organizer'],["/owner-events/$id",'organizer'],['/admin-lab/challenge','admin'],["/owner-billing-lab/$id/$event/overview",'billing_owner'],["/owner-publication-lab/$id/$event/draft",'publication_owner'],["/guest-event-lab/$id/$event",'publication_guest'],['/public-event-lab/valentina/boda','publication_public']] as [$path,$key]){
    $calls=[];ck($send($path)->status===503&&$calls===[$key]);
}
$calls=[];
foreach([['/identity-mail-lab/register?x=1','GET'],['/oidc-lab/google/unlink','GET'],["/organizer/$id/$event/unknown",'GET'],["/organizer/$id/$event/rsvp/$id",'GET'],["/owner-billing-lab/$id/$event/create",'GET'],["/guest-event-lab/$id/$event/redeem",'GET']] as [$path,$method]){ck(in_array($send($path,$method)->status,[404,405],true)&&$calls===[]);}
ck($send("/organizer/$id/$event",'GET',['HTTP_COOKIE'=>''])->status===403&&$calls===[]);
ck($send('/mercadopago-webhook-lab?data.id=1&type=payment','POST')->status===503&&$calls===[]);
ck($send('/sitemap.xml')->status===503&&$calls===[]);
ck($send('/mail-preferences-lab')->status===503&&$calls===[]);
$store=new class implements RateLimitStore{public bool $allowed=true;public function consume(array $rules):bool{return $this->allowed;}};
$secret=str_repeat('s',32);
$all=new PrivateLabDispatcher($factories,new MercadoPagoWebhook($secret),new SitemapThrottle($store,str_repeat('m',32)),new UnsubscribeThrottle($store,str_repeat('u',32)));
$store->allowed=false;ck($send('/sitemap.xml','GET',[],true,$all)->status===429&&$calls===[]);
$store->allowed=true;ck($send('/sitemap-events-aa.xml','GET',[],true,$all)->status===503&&$calls===['sitemap']);
$calls=[];ck($send('/mail-preferences-lab','GET',[],true,$all)->status===200&&$calls===[]);
$body='token='.str_repeat('d',64);
$meta=['CONTENT_LENGTH'=>(string)strlen($body),'CONTENT_TYPE'=>'application/x-www-form-urlencoded','HTTP_ORIGIN'=>'https://celebritte.com','HTTP_SEC_FETCH_SITE'=>'same-origin'];
$store->allowed=false;ck($send('/mail-preferences-lab','POST',$meta,true,$all,$body)->status===429&&$calls===[]);
$store->allowed=true;ck($send('/mail-preferences-lab','POST',$meta,true,$all,$body)->status===503&&$calls===['unsubscribe']);
$calls=[];
$ts=(string)time();$requestId='synthetic-request';$signature='ts='.$ts.',v1='.hash_hmac('sha256','id:1;request-id:'.$requestId.';ts:'.$ts.';',$secret);
$meta=['HTTP_X_SIGNATURE'=>$signature,'HTTP_X_REQUEST_ID'=>$requestId,'CONTENT_TYPE'=>'application/json','CONTENT_LENGTH'=>'2'];
ck($send('/mercadopago-webhook-lab?data.id=1&type=payment','POST',array_replace($meta,['HTTP_X_SIGNATURE'=>'bad']),true,$all,'{}')->status===403&&$calls===[]);
ck($send('/mercadopago-webhook-lab?data.id=1&type=payment','POST',$meta,true,$all,'{}')->status===503&&$calls===['billing_webhook']);
$calls=[];
$stream=fopen('php://temp','w+b');
try{ck(OrganizerLabEntry::dispatch(['REQUEST_URI'=>"/organizer/$id/$event",'REQUEST_METHOD'=>'GET','HTTP_COOKIE'=>$cookie],$stream,time(),$factories['organizer'])->status===403&&$calls===[]);}finally{fclose($stream);}
$only=new PrivateLabDispatcher(['identity'=>$factories['identity']]);
ck($send("/owner-publication-lab/$id/$event/draft",'GET',[],true,$only)->status===503&&$calls===[]);
ck($send('/auth/logout','GET',[],true,$only)->status===503&&$calls===['identity']);
try{new PrivateLabDispatcher(['fallback'=>$factories['identity']]);ck(false);}catch(InvalidArgumentException){ck(true);}
echo "$n private lab capability dispatch checks passed\n";
