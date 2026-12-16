<?php
declare(strict_types=1);
require __DIR__.'/../src/private-lab-runtime.php';
use Celebritte\Http\PrivateLabDispatcher;
use Celebritte\Security\SessionTransport;
$n=0;$calls=[];
function ck(bool $ok):void{global $n;if(!$ok)throw new RuntimeException('Private dispatch assertion '.($n+1));++$n;}
$keys=['identity','identity_mail','oidc','organizer','admin','billing_owner','billing_webhook','publication_public','publication_guest','publication_owner','sitemap','unsubscribe'];
$factories=[];
foreach($keys as $key)$factories[$key]=function()use($key,&$calls){$calls[]=$key;return null;};
$dispatcher=new PrivateLabDispatcher($factories);
$id=str_repeat('a',32);$event=str_repeat('b',32);$cookie=SessionTransport::SESSION.'='.str_repeat('c',64);
$send=function(string $path,string $method='GET',array $extra=[],bool $enabled=true,?PrivateLabDispatcher $d=null)use($dispatcher,$cookie){
    $server=array_replace(['REQUEST_URI'=>$path,'REQUEST_METHOD'=>$method,'HTTPS'=>'on','HTTP_HOST'=>'celebritte.com','REMOTE_ADDR'=>'192.0.2.1','CONTENT_LENGTH'=>'0','HTTP_COOKIE'=>$cookie],$extra);
    $input=fopen('php://temp','w+b');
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
$only=new PrivateLabDispatcher(['identity'=>$factories['identity']]);
ck($send("/owner-publication-lab/$id/$event/draft",'GET',[],true,$only)->status===503&&$calls===[]);
ck($send('/auth/logout','GET',[],true,$only)->status===503&&$calls===['identity']);
try{new PrivateLabDispatcher(['fallback'=>$factories['identity']]);ck(false);}catch(InvalidArgumentException){ck(true);}
echo "$n private lab capability dispatch checks passed\n";
