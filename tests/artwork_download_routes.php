<?php
declare(strict_types=1);
require __DIR__.'/../src/publication-runtime.php';
use Celebritte\Http\{PublicEventRouter,GuestEventResponse};
use Celebritte\Publication\{PublicEventBackend,EventState,Lifecycle,Visibility};
use Celebritte\Security\{RateLimitStore,GuestThrottle};
use Celebritte\Sharing\{ShareMetadata,ArtworkExporter};
final class DownloadQuota implements RateLimitStore{public bool $allow=true;public function consume(array $rules):bool{return $this->allow;}}
final class DownloadBackend implements PublicEventBackend{
    public int $calls=0;public ?array $value=null;
    public function readPublicBySlug(string $profile,string $slug):?array{++$this->calls;return $this->value;}
}
final class DownloadFixture implements ArtworkExporter{
    public array $calls=[];public ?Closure $after=null;public string $bytes="%PDF-1.7\nsynthetic fixture only\n%%EOF\n";
    public function render(string $html,string $preset,string $kind):string{$this->calls[]=[$preset,$kind];if($this->after!==null)($this->after)();return $this->bytes;}
}
$n=0;function ck(bool $ok):void{global $n;if(!$ok)throw new RuntimeException('Assertion '.($n+1));++$n;}
$w=str_repeat('a',32);$e=str_repeat('b',32);
$meta=ShareMetadata::event(new EventState($e,Lifecycle::Published,Visibility::Public,true,true,false,false,1),'test-user','event','Title','Description',null,'','es');
$keys=['id','style','mark','kicker','title','date','place','intro','bg','ink','accent','paper','leafColor','flowerColor','sparkColor','font','bodyFont','space','radius','titleWeight','titleStyle','titleScale','textScale','titleTracking','textLeading','titleAlign','ornament','artSize','artOpacity','leafLayer','flowerLayer','sparkLayer','density','motion','scrollEffects'];
$p=array_fill_keys($keys,'fixture');$p['art']=['copies'=>[],'overrides'=>(object)[]];$p['blocks']=[];
$b=new DownloadBackend();$good=['metadata'=>$meta,'project'=>$p,'workspace'=>$w,'event'=>$e,'revisionId'=>str_repeat('f',32),'policyVersion'=>1];$b->value=$good;
$q=new DownloadQuota();$quota=new GuestThrottle($q,str_repeat('q',32));$x=new DownloadFixture();
$router=new PublicEventRouter($b,$quota,$x);$disabled=new PublicEventRouter($b,$quota);
$path='/public-event-lab/test-user/event/card/';
$base=['HTTPS'=>'on','HTTP_HOST'=>'celebritte.com','REQUEST_URI'=>$path.'artwork-square/download.pdf','REQUEST_METHOD'=>'GET','REMOTE_ADDR'=>'192.0.2.1'];
$send=function(PublicEventRouter $r,array $changes=[],string $body='')use($base):GuestEventResponse{$in=fopen('php://temp','w+b');fwrite($in,$body);rewind($in);try{return $r->route(array_replace($base,$changes),$in);}finally{fclose($in);}};
ck($send($disabled)->status===404&&$b->calls===0&&$x->calls===[]);
foreach(['artwork','digital-square'] as $format)ck($send($router,['REQUEST_URI'=>$path.$format.'/download.pdf'])->status===404&&$b->calls===0);
foreach(['pdf?x=y','svg','PDF','pdf/extra'] as $bad)ck($send($router,['REQUEST_URI'=>$path.'artwork-square/download.'.$bad])->status===404&&$b->calls===0);
ck($send($router,['REQUEST_METHOD'=>'POST'])->status===405&&$b->calls===0);
$q->allow=false;ck($send($router)->status===429&&$b->calls===0);$q->allow=true;
foreach(['artwork-portrait'=>'portrait','artwork-square'=>'square','artwork-print'=>'postcard','artwork-print-landscape'=>'print-landscape','artwork-print-portrait'=>'print-portrait'] as $format=>$preset){
    $before=$b->calls;$r=$send($router,['REQUEST_URI'=>$path.$format.'/download.pdf']);$h=array_column($r->headers(),1,0);
    ck($r->status===200&&$r->body()===$x->bytes&&$b->calls===$before+2&&end($x->calls)===[$preset,'pdf']);
    ck($h['Content-Type']==='application/pdf'&&$h['Content-Disposition']==='attachment; filename="celebritte-card.pdf"'&&$h['Cache-Control']==='no-store'&&$h['X-Content-Type-Options']==='nosniff'&&!isset($h['Set-Cookie']));
}
$x->after=function()use($b){$b->value=null;};$r=$send($router);ck($r->status===404&&$r->body()==='');
$b->value=$good;$x->after=function()use($b){$b->value['project']['title']='changed';};$r=$send($router);ck($r->status===409&&$r->body()==='');
$b->value=$good;$x->after=function()use($b){$b->value['event']=str_repeat('c',32);};ck($send($router)->status===409);
foreach(['revisionId'=>str_repeat('d',32),'policyVersion'=>2] as $key=>$value){
    $b->value=$good;$x->after=function()use($b,$key,$value){$b->value[$key]=$value;};ck($send($router)->status===409);
}
$b->value=$good;unset($b->value['revisionId']);$x->after=null;$before=count($x->calls);ck($send($router)->status===503&&count($x->calls)===$before);
$b->value=$good;$x->bytes='not pdf';ck($send($router)->status===503);
$x->bytes=base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR4nGP4z8DwHwAFAAH/iZk9HQAAAABJRU5ErkJggg==',true);
$r=$send($router,['REQUEST_URI'=>$path.'artwork-square/download.png']);$h=array_column($r->headers(),1,0);ck($r->status===200&&$h['Content-Type']==='image/png');
ck($send($router,['REQUEST_URI'=>$path.'artwork-square/download.jpg'])->status===503);
echo "$n artwork download route checks passed (exporter double)\n";
