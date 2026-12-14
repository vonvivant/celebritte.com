<?php
declare(strict_types=1);
require __DIR__.'/../src/publication-runtime.php';
use Celebritte\Http\{GuestEventBackend,GuestArtworkBackend,GuestEventRouter,GuestEventResponse};
use Celebritte\Security\{GuestThrottle,RateLimitStore};
final class GuestArtQuota implements RateLimitStore {public bool $allowed=true;public function consume(array $rules):bool{return $this->allowed;}}
final class GuestArtBackend implements GuestEventBackend,GuestArtworkBackend {
    public int $reads=0,$artReads=0;public ?array $data=null;public string $expected='';
    public function redeem(string $w,string $e,string $token):?array{return null;}
    public function read(string $w,string $e,?string $session):?array{++$this->reads;return null;}
    public function leave(string $w,string $e,string $session):void{}
    public function readArtwork(string $w,string $e,string $session):?array{++$this->artReads;return $session===$this->expected?$this->data:null;}
}
$n=0;function ck(bool $ok):void{global $n;if(!$ok)throw new RuntimeException('Assertion '.($n+1));++$n;}
$w=str_repeat('a',32);$e=str_repeat('b',32);$session=str_repeat('c',64);$name='__Host-celebritte_guest_'.$e;
$keys=['id','style','mark','kicker','title','date','place','intro','bg','ink','accent','paper','leafColor','flowerColor','sparkColor','font','bodyFont','space','radius','titleWeight','titleStyle','titleScale','textScale','titleTracking','textLeading','titleAlign','ornament','artSize','artOpacity','leafLayer','flowerLayer','sparkLayer','density','motion','scrollEffects'];
$project=array_fill_keys($keys,'fixture');$project['title']='</script><script>evil()</script>';$project['art']=['copies'=>[],'overrides'=>(object)[]];$project['blocks']=[['title'=>'PRIVATE_SECTION_SENTINEL']];$project['layerGroups']=['EDITOR_SENTINEL'];
$b=new GuestArtBackend();$b->expected=$session;$b->data=['project'=>$project,'privateArtwork'=>true,'indexable'=>false];$q=new GuestArtQuota();$router=new GuestEventRouter($b,new GuestThrottle($q,str_repeat('q',32)));
$base=['HTTPS'=>'on','HTTP_HOST'=>'celebritte.com','REQUEST_URI'=>"/guest-event-lab/$w/$e/card/artwork",'REQUEST_METHOD'=>'GET','REMOTE_ADDR'=>'192.0.2.1'];
$send=function(array $changes=[],string $body='')use($router,$base):GuestEventResponse{$in=fopen('php://temp','w+b');fwrite($in,$body);rewind($in);try{return $router->route(array_replace($base,$changes),$in,1000);}finally{fclose($in);}};
ck($send()->status===404&&$b->artReads===0&&$b->reads===0);
ck($send(['HTTP_COOKIE'=>'__Host-celebritte_session='.$session])->status===404&&$b->artReads===0);
ck($send(['HTTP_COOKIE'=>$name.'='.str_repeat('d',64)])->status===404&&$b->artReads===1);
$cookie=['HTTP_COOKIE'=>$name.'='.$session];$response=$send($cookie);
ck($response->status===200&&$b->artReads===2&&$b->reads===0);
$headers=array_column($response->headers(),1,0);ck($headers['Cache-Control']==='no-store'&&$headers['X-Robots-Tag']==='noindex, nofollow'&&$headers['Referrer-Policy']==='no-referrer'&&!isset($headers['Set-Cookie']));
ck(str_contains($headers['Content-Security-Policy'],"connect-src 'none'")&&str_contains($headers['Content-Security-Policy'],"frame-ancestors 'none'"));
ck(preg_match('~<script type="application/json" id="artwork-data">(.*?)</script>~s',$response->body(),$m)===1);
$data=json_decode($m[1],true,32,JSON_THROW_ON_ERROR);
ck($data['guest']===true&&$data['url']==="/guest-view-lab/$w/$e"&&$data['project']['blocks']===[]&&!array_key_exists('print',$data)&&!array_key_exists('digital',$data));
foreach([$session,'PRIVATE_SECTION_SENTINEL','EDITOR_SENTINEL','<script>evil()'] as $secret)ck(!str_contains($response->body(),$secret));
$fixed=$send($cookie+['REQUEST_URI'=>$base['REQUEST_URI'].'-square','HTTP_ACCEPT_LANGUAGE'=>'fr,pt-BR;q=0.9,en;q=0.8']);
ck($fixed->status===200&&preg_match('~<script type="application/json" id="artwork-data">(.*?)</script>~s',$fixed->body(),$m)===1);
$data=json_decode($m[1],true,32,JSON_THROW_ON_ERROR);ck($data['guest']===true&&$data['digital']==='square'&&$data['locale']==='pt'&&!isset($data['print']));
ck($send($cookie+['REQUEST_URI'=>$base['REQUEST_URI'].'-square/download.pdf'])->status===404);
$before=$b->artReads;
foreach([[['REQUEST_METHOD'=>'POST'],405],[['HTTP_SEC_FETCH_SITE'=>'cross-site'],403],[['REQUEST_URI'=>$base['REQUEST_URI'].'?token=x'],404],[['HTTP_COOKIE'=>$name.'=bad'],400]] as [$override,$expected])ck($send(array_replace($cookie,$override))->status===$expected);
ck($b->artReads===$before);
$q->allowed=false;ck($send($cookie)->status===429&&$b->artReads===$before);$q->allowed=true;
$good=$b->data;$b->data=null;ck($send($cookie)->status===404);$b->data=array_replace($good,['privateArtwork'=>false]);ck($send($cookie)->status===503);$b->data=array_replace($good,['indexable'=>true]);ck($send($cookie)->status===503);

final class PrivateExportFixture implements \Celebritte\Sharing\PrivateArtworkExporter {
    public int $calls=0;public ?Closure $after=null;public string $output="%PDF-1.7\nsynthetic fixture only, no real PDF\n%%EOF\n";
    public function renderPrivate(string $html,string $preset,string $kind):string {
        ++$this->calls;
        if (!in_array($preset,['portrait','square'],true)||!str_contains($html,'"guest":true')||str_contains($html,str_repeat('c',64))) throw new RuntimeException('Unexpected projection');
        if($this->after!==null)($this->after)();
        return $this->output;
    }
}
$x=new PrivateExportFixture();$router2=new GuestEventRouter($b,new GuestThrottle($q,str_repeat('q',32)),privateExporter:$x);
$send2=function(array $changes=[])use($router2,$base):GuestEventResponse{$in=fopen('php://temp','w+b');try{return $router2->route(array_replace($base,['REQUEST_URI'=>$base['REQUEST_URI'].'-square/download.pdf'],$changes),$in,1000);}finally{fclose($in);}};
$authorized=$good+['workspace'=>$w,'event'=>$e,'revisionId'=>str_repeat('f',32),'policyVersion'=>1];$b->data=$authorized;
ck($send2()->status===404&&$x->calls===0);
ck($send2(['HTTP_COOKIE'=>$name.'='.str_repeat('d',64)])->status===404&&$x->calls===0);
ck($send2($cookie+['HTTP_SEC_FETCH_SITE'=>'cross-site'])->status===403&&$x->calls===0);
ck($send2($cookie+['REQUEST_URI'=>$base['REQUEST_URI'].'-postcard/download.pdf'])->status===404&&$x->calls===0);
ck($send2($cookie+['REQUEST_URI'=>$base['REQUEST_URI'].'-square/download.pdf?token=x'])->status===404&&$x->calls===0);
$before=$b->artReads;$ok=$send2($cookie);ck($ok->status===200&&$ok->body()===$x->output&&$b->artReads===$before+2&&$x->calls===1&&$b->reads===0);
$h=array_column($ok->headers(),1,0);ck($h['Content-Type']==='application/pdf'&&$h['Cache-Control']==='no-store'&&$h['Content-Disposition']==='attachment; filename="celebritte-card.pdf"');
$x->after=function()use($b){$b->data=null;};ck($send2($cookie)->status===404);
foreach(['revisionId'=>str_repeat('9',32),'policyVersion'=>2] as $field=>$value){$b->data=$authorized;$x->after=function()use($b,$field,$value){$b->data[$field]=$value;};ck($send2($cookie)->status===409);}
$b->data=$authorized;$x->after=function()use($b){$b->data['project']['title']='changed';};ck($send2($cookie)->status===409);
$b->data=$authorized;$b->data['event']=str_repeat('9',32);$x->after=null;$before=$x->calls;ck($send2($cookie)->status===503&&$x->calls===$before);
$b->data=$authorized;$x->output='invalid';ck($send2($cookie)->status===503);
ck($b->reads===0);
echo "$n private artwork route checks passed\n";
