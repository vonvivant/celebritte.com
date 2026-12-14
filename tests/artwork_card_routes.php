<?php
declare(strict_types=1);
require __DIR__.'/../src/publication-runtime.php';
use Celebritte\Http\{PublicEventRouter,GuestEventResponse};
use Celebritte\Publication\{PublicEventBackend,EventState,Lifecycle,Visibility};
use Celebritte\Security\{RateLimitStore,GuestThrottle};
use Celebritte\Sharing\{ShareMetadata,PublishedArtworkCard};
final class ArtQuota implements RateLimitStore{public bool $allow=true;public function consume(array $rules):bool{return $this->allow;}}
final class ArtBackend implements PublicEventBackend{public int $calls=0;public ?array $value=null;public function readPublicBySlug(string $profile,string $slug):?array{++$this->calls;return $this->value;}}
$n=0;function ck(bool $ok):void{global $n;if(!$ok)throw new RuntimeException('Assertion '.($n+1));++$n;}
$w=str_repeat('a',32);$e=str_repeat('b',32);$url='https://celebritte.com/test-user/event';
$meta=ShareMetadata::event(new EventState($e,Lifecycle::Published,Visibility::Public,true,true,false,false,1),'test-user','event','Title','Description',null,'','es');
$keys=['id','style','mark','kicker','title','date','place','intro','bg','ink','accent','paper','leafColor','flowerColor','sparkColor','font','bodyFont','space','radius','titleWeight','titleStyle','titleScale','textScale','titleTracking','textLeading','titleAlign','ornament','artSize','artOpacity','leafLayer','flowerLayer','sparkLayer','density','motion','scrollEffects'];
$p=array_fill_keys($keys,'fixture');$p['title']='</script><script>evil()</script>';$p['art']=['copies'=>[],'overrides'=>(object)[]];$p['blocks']=[['type'=>'text','title'=>'PRIVATE_SECTION_SENTINEL','body'=>'SECTION_BODY_SENTINEL']];$p['layerGroups']=['EDITOR_SENTINEL'];$p['unknown']='UNKNOWN_SENTINEL';
$b=new ArtBackend();$b->value=['metadata'=>$meta,'project'=>$p,'workspace'=>$w,'event'=>$e];$q=new ArtQuota();$router=new PublicEventRouter($b,new GuestThrottle($q,str_repeat('q',32)));
$base=['HTTPS'=>'on','HTTP_HOST'=>'celebritte.com','REQUEST_URI'=>'/public-event-lab/test-user/event/card/artwork','REQUEST_METHOD'=>'GET','REMOTE_ADDR'=>'192.0.2.1'];
$send=function(array $changes=[],string $body='')use($router,$base):GuestEventResponse{$in=fopen('php://temp','w+b');fwrite($in,$body);rewind($in);try{return $router->route(array_replace($base,$changes),$in);}finally{fclose($in);}};
$r=$send(['HTTP_COOKIE'=>'secret=COOKIE_SENTINEL']);$h=array_column($r->headers(),1,0);ck($r->status===200&&$b->calls===1);ck($h['Cache-Control']==='no-store'&&$h['X-Robots-Tag']==='noindex, nofollow'&&$h['Referrer-Policy']==='no-referrer'&&!isset($h['Set-Cookie']));
ck(str_contains($h['Content-Security-Policy'],"connect-src 'none'")&&str_contains($h['Content-Security-Policy'],"frame-ancestors 'none'")&&str_contains($h['Content-Security-Policy'],"img-src data:"));
ck(!str_contains($r->body(),'<script>evil()')&&!str_contains($r->body(),'__CELEBRITTE_ARTWORK_PAYLOAD__'));
ck(preg_match('~<script type="application/json" id="artwork-data">(.*?)</script>~s',$r->body(),$m)===1);
$data=json_decode($m[1],true,32,JSON_THROW_ON_ERROR);ck($data['url']===$url&&$data['locale']==='es'&&$data['project']['title']===$p['title']&&$data['project']['blocks']===[]);
foreach(['PRIVATE_SECTION_SENTINEL','SECTION_BODY_SENTINEL','EDITOR_SENTINEL','UNKNOWN_SENTINEL','COOKIE_SENTINEL',$w,$e] as $s)ck(!str_contains($r->body(),$s));
$good=$b->value;$b->value=null;ck($send()->status===404&&$b->calls===2);$b->value=$good;
$before=$b->calls;foreach([[['REQUEST_METHOD'=>'POST'],405],[['HTTPS'=>'off'],403],[['HTTP_HOST'=>'evil.invalid'],403],[['REQUEST_URI'=>$base['REQUEST_URI'].'?secret=x'],404],[['HTTP_FORWARDED'=>'for=1'],400],[['REMOTE_ADDR'=>'bad'],400]] as [$changes,$status])ck($send($changes)->status===$status);ck($b->calls===$before);
$q->allow=false;ck($send()->status===429&&$b->calls===$before);$q->allow=true;
$b->value=array_replace($good,['metadata'=>ShareMetadata::event(new EventState($e,Lifecycle::Published,Visibility::Private,true,true),'test-user','event','Secret','Secret',null,'','es')]);ck($send()->status===503);
$b->value=$good;unset($b->value['project']['style']);ck($send()->status===503);
$p['media']=['image'=>'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR4nGP4z8DwHwAFAAH/iZk9HQAAAABJRU5ErkJggg==','cardPhoto'=>'on','photoShape'=>'circle','photoFit'=>'cover','photoX'=>'25','photoY'=>'75','blocks'=>['SECTION_IMAGE_SENTINEL']];
$html=PublishedArtworkCard::render($meta,$p);ck(str_contains($html,$p['media']['image'])&&!str_contains($html,'SECTION_IMAGE_SENTINEL'));$p['media']['cardPhoto']='off';ck(!str_contains(PublishedArtworkCard::render($meta,$p),$p['media']['image']));
$b->value=$good;$print=$send(['REQUEST_URI'=>'/public-event-lab/test-user/event/card/artwork-print']);ck($print->status===200);
ck(preg_match('~<script type="application/json" id="artwork-data">(.*?)</script>~s',$print->body(),$m)===1);
$data=json_decode($m[1],true,32,JSON_THROW_ON_ERROR);
ck($data['print']===['format'=>'postcard','qr'=>'data:image/png;base64,'.base64_encode((new \Celebritte\Sharing\LocalQrEncoder())->encode($url))]);
foreach(['landscape','portrait'] as $physical){
    $result=$send(['REQUEST_URI'=>'/public-event-lab/test-user/event/card/artwork-print-'.$physical]);
    ck($result->status===200&&preg_match('~<script type="application/json" id="artwork-data">(.*?)</script>~s',$result->body(),$m)===1);
    $payload=json_decode($m[1],true,32,JSON_THROW_ON_ERROR);
    ck($payload['print']['format']===$physical&&$payload['print']['qr']===$data['print']['qr']&&!isset($payload['digital']));
}
foreach([['bad',true],['landscape',false]] as [$physical,$enabled]){
    try{PublishedArtworkCard::render($meta,$p,$enabled,null,$physical);ck(false);}catch(InvalidArgumentException){ck(true);}
}
foreach(['portrait','square'] as $preset){
    $result=$send(['REQUEST_URI'=>'/public-event-lab/test-user/event/card/artwork-'.$preset]);
    ck($result->status===200&&preg_match('~<script type="application/json" id="artwork-data">(.*?)</script>~s',$result->body(),$m)===1);
    $payload=json_decode($m[1],true,32,JSON_THROW_ON_ERROR);
    ck($payload['digital']===$preset&&!isset($payload['print'])&&$payload['url']===$url);
}
foreach(['postcard',''] as $bad){try{PublishedArtworkCard::render($meta,$p,false,$bad);ck(false);}catch(InvalidArgumentException){ck(true);}}
try{PublishedArtworkCard::render($meta,$p,true,'square');ck(false);}catch(InvalidArgumentException){ck(true);}
$b->value=null;ck($send(['REQUEST_URI'=>'/public-event-lab/test-user/event/card/artwork-print'])->status===404);
ck($send(['REQUEST_URI'=>'/public-event-lab/test-user/event/card/artwork-square'])->status===404);
$before=$b->calls;ck($send(['REQUEST_URI'=>'/public-event-lab/mail-preferences-lab/event/card/artwork'])->status===404&&$b->calls===$before);
echo "$n artwork route and projection checks passed\n";
