<?php
declare(strict_types=1);
require __DIR__.'/../src/publication-runtime.php';
use Celebritte\Http\{GuestEventBackend,GuestEventRouter,OwnerPublicationBackend,OwnerPublicationRouter,PublicationLabEntry,GuestEventResponse};
use Celebritte\Infrastructure\{PublicationLabBootstrap,PublicationLabRoutes};
use Celebritte\Security\{RateLimitStore,SessionTransport,GuestThrottle,OrganizerThrottle};
use Celebritte\Publication\Visibility;
use Celebritte\Studio\StudioProjectValidator;
final class LabQuota implements RateLimitStore {public function consume(array $rules):bool{return true;}}
final class LabGuest implements GuestEventBackend {
    public function redeem(string $w,string $e,string $token):?array{return null;}
    public function read(string $w,string $e,?string $session):?array{return ['project'=>['title'=>'Guest'],'indexable'=>false];}
    public function leave(string $w,string $e,string $session):void{}
}
final class LabOwner implements OwnerPublicationBackend {
    public function grants(string $d,string $w,string $e):?array{return ['grants'=>[]];}
    public function issue(string $d,string $w,string $e,?string $i,int $ttl):?array{return null;}
    public function revoke(string $d,string $w,string $e,string $id):bool{return false;}
    public function load(string $d,string $w,string $e):?array{return null;}
    public function save(string $d,string $w,string $e,int $v,string $p):array{return ['result'=>'DENIED'];}
    public function publish(string $d,string $w,string $e,string $r,int $dv,int $pv,Visibility $visibility,bool $index):array{return ['result'=>'DENIED'];}
    public function unpublish(string $d,string $w,string $e,int $pv):array{return ['result'=>'DENIED'];}
}
final class LabPdo extends PDO {
    public function __construct(){}
    public function getAttribute(int $a):mixed{return match($a){PDO::ATTR_DRIVER_NAME=>'mysql',PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,default=>false};}
}
$n=0;function ck(bool $ok):void{global $n;if(!$ok)throw new RuntimeException('Assertion '.($n+1));++$n;}
$w=str_repeat('a',32);$e=str_repeat('b',32);$session=str_repeat('c',64);$guest="/guest-event-lab/$w/$e";$owner="/owner-publication-lab/$w/$e/grants";$guestPage="/guest-view-lab/$w/$e";$ownerPage="/owner-publication-panel-lab/$w/$e";
$base=['HTTPS'=>'on','HTTP_HOST'=>'celebritte.com','REQUEST_URI'=>$guest,'REQUEST_METHOD'=>'GET','REMOTE_ADDR'=>'192.0.2.1'];$cookie=['HTTP_COOKIE'=>SessionTransport::SESSION.'='.$session];
$quota=new LabQuota();$transport=new SessionTransport(str_repeat('k',32));$gq=new GuestThrottle($quota,str_repeat('q',32));$oq=new OrganizerThrottle($quota,str_repeat('q',32));
$routes=new PublicationLabRoutes(new GuestEventRouter(new LabGuest(),$gq),new OwnerPublicationRouter(new LabOwner(),$transport,$oq));$calls=0;$pages=[];
$factory=function()use(&$calls,$routes){++$calls;return $routes;};$loader=function(string $name)use(&$pages){$pages[]=$name;return '<!doctype html><body data-lab-path=""><p>Trusted shell</p></body>';};
$send=function(array $s,string $body='',bool $enabled=true,?callable $f=null,?callable $l=null)use($factory,$loader):GuestEventResponse{$stream=fopen('php://temp','w+b');fwrite($stream,$body);rewind($stream);try{return PublicationLabEntry::dispatch($enabled,$s,$stream,1000,$f??$factory,$l??$loader);}finally{fclose($stream);}};
ck($send($base,'',false)->status===503&&$calls===0&&$pages===[]);
foreach([[['HTTPS'=>'off'],403],[['HTTP_HOST'=>'evil'],403],[['HTTP_X_FORWARDED_HOST'=>'evil'],400],[['REQUEST_URI'=>$guest.'?token=x'],404],[['REQUEST_METHOD'=>'POST'],405],[['REMOTE_ADDR'=>'bad'],400],[['HTTP_SEC_FETCH_SITE'=>'cross-site'],403],[['REQUEST_URI'=>$owner],403],[['REQUEST_URI'=>$ownerPage],403]] as [$override,$expected])ck($send(array_replace($base,$override))->status===$expected&&$calls===0&&$pages===[]);
$r=$send(array_replace($base,['REQUEST_URI'=>$guestPage,'HTTP_SEC_FETCH_SITE'=>'cross-site']));ck($r->status===200&&str_contains($r->body(),'data-lab-path="'.$guestPage.'"')&&$pages===['guest-view.html']&&$calls===0);ck(in_array(['Content-Type','text/html; charset=UTF-8'],$r->headers(),true)&&in_array(['Cache-Control','no-store'],$r->headers(),true));
$r=$send(array_replace($base,['REQUEST_URI'=>$ownerPage]+$cookie));ck($r->status===200&&str_contains($r->body(),$ownerPage)&&$pages===['guest-view.html','publication.html']&&$calls===0);
ck($send(array_replace($base,['REQUEST_URI'=>$guestPage]),'x')->status===400&&$calls===0&&count($pages)===2);
foreach(['bad','data-lab-path="" data-lab-path=""',str_repeat('x',524289)] as $invalid)ck($send(array_replace($base,['REQUEST_URI'=>$guestPage]),'',true,null,fn()=>$invalid)->status===503&&$calls===0);
$r=$send($base);ck($r->status===200&&json_decode($r->body(),true)['project']['title']==='Guest'&&$calls===1&&in_array(['Content-Type','application/json; charset=UTF-8'],$r->headers(),true));
$r=$send(array_replace($base,['REQUEST_URI'=>$owner]+$cookie));ck($r->status===200&&isset(json_decode($r->body(),true)['csrf'])&&$calls===2);
ck($send($base,'',true,fn()=>null)->status===503);ck($send($base,'',true,fn()=>throw new RuntimeException('private'))->status===503);
$fixture=json_decode(file_get_contents(__DIR__.'/fixtures/studio-server-sample.json'),true,32,JSON_THROW_ON_ERROR);$assembled=PublicationLabBootstrap::assemble(new LabPdo(),new StudioProjectValidator($fixture['manifest']),$transport,$gq,$oq,'merchant');ck($assembled instanceof PublicationLabRoutes&&$assembled->guest instanceof GuestEventRouter&&$assembled->owner instanceof OwnerPublicationRouter);
ck($send(array_replace($base,['REQUEST_URI'=>$guest.'/details','REQUEST_METHOD'=>'POST']))->status===405);
ck($send(array_replace($base,['REQUEST_URI'=>$guest.'/details']))->status===404);
ck($send(array_replace($base,['REQUEST_URI'=>$guest.'/agenda.ics','REQUEST_METHOD'=>'POST']))->status===405);
ck($send(array_replace($base,['REQUEST_URI'=>$guest.'/agenda.ics']))->status===404);
ck($send(array_replace($base,['REQUEST_URI'=>$guest.'/card/artwork','REQUEST_METHOD'=>'POST']))->status===405);
ck($send(array_replace($base,['REQUEST_URI'=>$guest.'/card/artwork']))->status===404);
ck($send(array_replace($base,['REQUEST_URI'=>$guest.'/card/artwork-square/download.pdf']))->status===404);
ck($send(array_replace($base,['REQUEST_URI'=>$guest.'/card/artwork-square/download.pdf','REQUEST_METHOD'=>'POST']))->status===405);
$studioPage="/owner-studio-lab/$w/$e";
ck($send(array_replace($base,['REQUEST_URI'=>$studioPage]))->status===403);
ck($send(array_replace($base,['REQUEST_URI'=>$studioPage,'REQUEST_METHOD'=>'POST']+$cookie))->status===405);
$studioLoader=static fn(string $name)=>$name==='pilot.html'?'<body data-lab-path=""><meta content="connect-src \'none\'"></body>':'bad';
$r=$send(array_replace($base,['REQUEST_URI'=>$studioPage]+$cookie),'',true,null,$studioLoader);
ck($r->status===200&&str_contains($r->body(),$studioPage)&&str_contains($r->body(),"connect-src 'self'"));
ck(str_contains(implode(' ',array_column($r->headers(),1)),"img-src data:"));
ck($send(array_replace($base,['REQUEST_URI'=>$studioPage]+$cookie),'',true,null,fn()=>'<body data-lab-path=""></body>')->status===503);
$publicPath='/public-event-lab/valentina/boda';
foreach(['/qr.png','/calendar.ics','/card/digital-square','/card/print-postcard','/card/artwork','/card/artwork-print','/card/artwork-portrait','/card/artwork-square','/card/artwork-print-landscape','/card/artwork-print-portrait'] as $suffix){
    $start=$calls;ck($send(array_replace($base,['REQUEST_URI'=>$publicPath.$suffix,'REQUEST_METHOD'=>'POST']))->status===405&&$calls===$start);
    ck($send(array_replace($base,['REQUEST_URI'=>$publicPath.$suffix,'HTTP_SEC_FETCH_SITE'=>'cross-site']))->status===404&&$calls===$start+1);
}
$start=$calls;ck($send(array_replace($base,['REQUEST_URI'=>$publicPath.'/card/artwork-square/download.pdf','REQUEST_METHOD'=>'POST']))->status===405&&$calls===$start);
ck($send(array_replace($base,['REQUEST_URI'=>$publicPath.'/card/artwork-square/download.pdf']))->status===404&&$calls===$start+1);
$start=$calls;ck($send(array_replace($base,['REQUEST_URI'=>$publicPath.'/card/unknown']))->status===404&&$calls===$start);
$recovery="/owner-publication-lab/$w/$e/recover-mail";$start=$calls;
ck($send(array_replace($base,['REQUEST_URI'=>$recovery]+$cookie))->status===405&&$calls===$start);
ck($send(array_replace($base,['REQUEST_URI'=>$recovery,'REQUEST_METHOD'=>'POST','HTTP_ORIGIN'=>'https://celebritte.com','HTTP_SEC_FETCH_SITE'=>'same-origin']))->status===403&&$calls===$start);
// Consent transport is optional and independently authorized.
$consentPath=$guest.'/mail-consent';$start=$calls;
ck($send(array_replace($base,['REQUEST_URI'=>$consentPath,'REQUEST_METHOD'=>'PUT']))->status===405&&$calls===$start);
ck($send(array_replace($base,['REQUEST_URI'=>$consentPath,'REQUEST_METHOD'=>'POST','HTTP_SEC_FETCH_SITE'=>'cross-site','HTTP_ORIGIN'=>'https://celebritte.com']))->status===403&&$calls===$start);
ck($send(array_replace($base,['REQUEST_URI'=>$consentPath]))->status===404&&$calls===$start+1);
ck($send(array_replace($base,['REQUEST_URI'=>$consentPath,'REQUEST_METHOD'=>'POST','HTTP_ORIGIN'=>'https://celebritte.com','HTTP_SEC_FETCH_SITE'=>'same-origin']+$cookie))->status===404&&$calls===$start+2);
$noMail=new class implements \Celebritte\Event\OrganizerMailTransport {
    public function send(string $address,string $subject,string $body):string {throw new RuntimeException('unexpected SMTP');}
};
try {PublicationLabBootstrap::assemble(new LabPdo(),new StudioProjectValidator($fixture['manifest']),$transport,$gq,$oq,'merchant',invitationMail:$noMail);ck(false);}catch(InvalidArgumentException){ck(true);}
$writerCalls=0;$connectCalls=0;
$writer=function()use(&$writerCalls){++$writerCalls;throw new RuntimeException('Writer must not be initialized');};
$connect=function()use(&$connectCalls){++$connectCalls;throw new RuntimeException('Reader unavailable');};
$validator=new StudioProjectValidator($fixture['manifest']);
$reader=fn()=>PublicationLabBootstrap::assemblePublic($connect,$validator,$gq,'merchant');
$deniedQuota=new GuestThrottle(new class implements \Celebritte\Security\RateLimitStore{public function consume(array $rules):bool{return false;}},str_repeat('q',32));
$deniedReader=fn()=>PublicationLabBootstrap::assemblePublic($connect,$validator,$deniedQuota,'merchant');
$separate=static function(array $s,callable $f,bool $enabled=true)use($writer):GuestEventResponse{
    $input=fopen('php://temp','r+b');try{return PublicationLabEntry::dispatch($enabled,$s,$input,1000,$writer,publicFactory:$f);}finally{fclose($input);}
};
$request=array_replace($base,['REQUEST_URI'=>$publicPath]);
ck($separate($request,$reader,false)->status===503&&$connectCalls===0&&$writerCalls===0);
ck($separate(array_replace($request,['REQUEST_METHOD'=>'POST']),$reader)->status===405&&$connectCalls===0&&$writerCalls===0);
ck($separate($request,$deniedReader)->status===429&&$connectCalls===0&&$writerCalls===0);
ck($separate($request,$reader)->status===503&&$connectCalls===1&&$writerCalls===0);
ck($separate($request,fn()=>null)->status===503&&$connectCalls===1&&$writerCalls===0);
$isolatedCalls=['guest'=>0,'owner'=>0,'public'=>0];
$guestOnly=function()use(&$isolatedCalls,$routes){++$isolatedCalls['guest'];return $routes->guest;};
$ownerOnly=function()use(&$isolatedCalls,$routes){++$isolatedCalls['owner'];return $routes->owner;};
$publicOnly=function()use(&$isolatedCalls){++$isolatedCalls['public'];return null;};
$strict=function(array $s,?callable $pub=null,?callable $guest=null,?callable $owner=null,bool $enabled=true)use($loader):GuestEventResponse{
    $input=fopen('php://temp','r+b');try{return PublicationLabEntry::dispatchRestricted($enabled,$s,$input,1000,$pub,$guest,$owner,$loader);}finally{fclose($input);}
};
ck($strict($base,$publicOnly,null,$ownerOnly)->status===503&&array_sum($isolatedCalls)===0);
ck($strict($base,$publicOnly,$guestOnly,$ownerOnly,false)->status===503&&array_sum($isolatedCalls)===0);
ck($strict(array_replace($base,['REQUEST_METHOD'=>'POST']),$publicOnly,$guestOnly,$ownerOnly)->status===405&&array_sum($isolatedCalls)===0);
ck($strict($base,$publicOnly,$guestOnly,$ownerOnly)->status===200&&$isolatedCalls===['guest'=>1,'owner'=>0,'public'=>0]);
ck($strict(array_replace($base,['REQUEST_URI'=>$owner]+$cookie),$publicOnly,$guestOnly)->status===503&&$isolatedCalls===['guest'=>1,'owner'=>0,'public'=>0]);
ck($strict(array_replace($base,['REQUEST_URI'=>$owner]+$cookie),$publicOnly,$guestOnly,$ownerOnly)->status===200&&$isolatedCalls===['guest'=>1,'owner'=>1,'public'=>0]);
ck($strict($request,null,$guestOnly,$ownerOnly)->status===503&&$isolatedCalls===['guest'=>1,'owner'=>1,'public'=>0]);
ck($strict($request,$publicOnly,$guestOnly,$ownerOnly)->status===503&&$isolatedCalls===['guest'=>1,'owner'=>1,'public'=>1]);
ck($strict(array_replace($base,['REQUEST_URI'=>$guestPage]),$publicOnly,$guestOnly,$ownerOnly)->status===200&&$isolatedCalls===['guest'=>1,'owner'=>1,'public'=>1]);
echo "$n publication lab entry checks passed\n";
