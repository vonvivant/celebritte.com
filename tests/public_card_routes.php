<?php
declare(strict_types=1);
require __DIR__.'/../src/publication-runtime.php';
use Celebritte\Http\{PublicEventRouter,GuestEventResponse};
use Celebritte\Publication\{PublicEventBackend,EventState,Lifecycle,Visibility};
use Celebritte\Security\{RateLimitStore,GuestThrottle};
use Celebritte\Sharing\{ShareMetadata,LocalQrEncoder,PublicCardDocument,PublishedCardTheme};
set_error_handler(static function(int $severity,string $message):never{throw new ErrorException($message,0,$severity);});
final class CardQuota implements RateLimitStore {
    public bool $allowed=true;public array $calls=[];
    public function consume(array $rules):bool{$this->calls[]=$rules;return $this->allowed;}
}
final class CardBackend implements PublicEventBackend {
    public ?array $value=null;public array $calls=[];public bool $fail=false;
    public function readPublicBySlug(string $profile,string $slug):?array{$this->calls[]=[$profile,$slug];if($this->fail)throw new RuntimeException('SECRET');return $this->value;}
}
$n=0;function ck(bool $ok):void{global $n;if(!$ok)throw new RuntimeException('Assertion '.($n+1));++$n;}
function reject(callable $f):void{try{$f();}catch(InvalidArgumentException){ck(true);return;}ck(false);}
$w=str_repeat('a',32);$ev=str_repeat('b',32);$url='https://celebritte.com/valentina/boda';$path='/public-event-lab/valentina/boda';
$state=new EventState($ev,Lifecycle::Published,Visibility::Public,true,true,false,false,1);
$meta=ShareMetadata::event($state,'valentina','boda','<script>literal</script>','Texto & detalle',null,'','es');
$project=['title'=>'<script>literal</script>','mark'=>'✿','kicker'=>'Fiesta','intro'=>'Texto & detalle','date'=>'12/12','place'=>'Lugar','bg'=>'#F0EEDD','ink'=>'#202020','accent'=>'#887766','paper'=>'#FFFFFF','blocks'=>[]];
$good=['metadata'=>$meta,'project'=>$project,'workspace'=>$w,'event'=>$ev];
$backend=new CardBackend();$backend->value=$good;$quota=new CardQuota();$router=new PublicEventRouter($backend,new GuestThrottle($quota,str_repeat('k',32)));
$base=['HTTPS'=>'on','HTTP_HOST'=>'celebritte.com','REQUEST_URI'=>$path,'REQUEST_METHOD'=>'GET','REMOTE_ADDR'=>'192.0.2.1'];
$send=function(string $suffix='',array $override=[],string $body='')use($router,$base,$path):GuestEventResponse{
    $stream=fopen('php://temp','w+b');fwrite($stream,$body);rewind($stream);
    try{return $router->route(array_replace($base,['REQUEST_URI'=>$path.$suffix],$override),$stream);}finally{fclose($stream);}
};
$headers=static fn(GuestEventResponse $r)=>array_column($r->headers(),1,0);
$paths=['','/qr.png'];foreach(PublicCardDocument::FORMATS as $format)$paths[]='/card/'.$format;
foreach($paths as $suffix){
    $before=count($backend->calls);$r=$send($suffix,['HTTP_COOKIE'=>'__Host-celebritte_guest_'.$ev.'=SECRET','HTTP_SEC_FETCH_SITE'=>'cross-site']);$h=$headers($r);
    ck($r->status===200&&count($backend->calls)===$before+1&&end($backend->calls)===['valentina','boda']);
    ck($h['Cache-Control']==='no-store'&&$h['X-Robots-Tag']==='noindex, nofollow'&&$h['Referrer-Policy']==='no-referrer'&&$h['X-Content-Type-Options']==='nosniff');
    ck($h['Content-Length']===(string)strlen($r->body())&&!isset($h['Set-Cookie']));
    if($suffix==='/qr.png'){
        ck($h['Content-Type']==='image/png'&&$h['Content-Disposition']==='attachment; filename="celebritte-qr.png"');
        ck($r->body()===(new LocalQrEncoder())->encode($url));
    }else{
        ck($h['Content-Type']==='text/html; charset=UTF-8'&&!str_contains($h['Content-Security-Policy'],'script-src'));
        ck(str_contains($r->body(),'&lt;script&gt;literal&lt;/script&gt;')&&!str_contains($r->body(),'<script>'));
        if(str_contains($suffix,'/card/')){
            ck(str_contains($r->body(),'noindex,nofollow')&&str_contains($r->body(),'no está activa')&&!str_contains($r->body(),'.notice{display:none}'));
            ck(!str_contains($r->body(),$w)&&!str_contains($r->body(),$ev));
            ck(str_contains($r->body(),'background:#F0EEDD;color:#202020;border:1px solid #887766;')&&str_contains($r->body(),'background:#FFFFFF;color:#202020;'));
            ck(str_contains($r->body(),'cele-card-mark')&&str_contains($r->body(),'✿')&&str_contains($r->body(),'Fiesta')&&str_contains($r->body(),'12/12')&&str_contains($r->body(),'Lugar'));
            if(str_contains($suffix,'digital'))ck(str_contains($r->body(),'href="'.$url.'"'));
            else ck(str_contains($r->body(),base64_encode((new LocalQrEncoder())->encode($url))));
        }else foreach(array_slice($paths,1) as $link)ck(str_contains($r->body(),'href="'.$path.$link.'"'));
    }
    // Each representation must perform a new lookup; a previously rendered card never grants access.
    $backend->value=null;$denied=$send($suffix);ck($denied->status===404&&$denied->body()===''&&!isset($headers($denied)['Content-Disposition']));
    $backend->value=$good;
}
$before=count($backend->calls);$charges=count($quota->calls);
foreach([
    ['/qr.png',['REQUEST_METHOD'=>'POST'],'',405],['/card/print-bad',[],'',404],['/qr.png?token=x',[],'',404],
    ['/qr.png',['HTTPS'=>'off'],'',403],['/qr.png',['HTTP_HOST'=>'evil.invalid'],'',403],['/qr.png',['HTTP_FORWARDED'=>'for=1'],'',400],
    ['/qr.png',['REMOTE_ADDR'=>'bad'],'',400],['/qr.png',['CONTENT_LENGTH'=>'1'],'x',400],['/qr.png',[],'x',400],
    ['', ['REQUEST_URI'=>'/public-event-lab/admin/boda/qr.png'],'',404],
    ['', ['REQUEST_URI'=>'/public-event-lab/valentina/a--b/card/digital-square'],'',404],
] as [$suffix,$override,$body,$status]){ck($send($suffix,$override,$body)->status===$status);}
ck(count($backend->calls)===$before&&count($quota->calls)===$charges);
$quota->allowed=false;ck($send('/qr.png')->status===429&&count($backend->calls)===$before);$quota->allowed=true;
$backend->fail=true;ck($send('/qr.png')->status===503&&$send('/qr.png')->body()==='');$backend->fail=false;
foreach([
    null,
    ShareMetadata::event(new EventState($ev,Lifecycle::Published,Visibility::Private,true,true),'valentina','boda','Secret','Secret',null,'','es'),
    ShareMetadata::event(new EventState($ev,Lifecycle::Published,Visibility::Public,true,true,true,true),'valentina','boda','Title','Text',null,'','es'),
    ShareMetadata::event($state,'valentina','other','Other','Text',null,'','es'),
] as $invalid){$backend->value=array_replace($good,['metadata'=>$invalid]);foreach($paths as $suffix)ck($send($suffix)->status===503);}
$backend->value=$good;
foreach(['en'=>'not active','pt'=>'não está ativo'] as $locale=>$notice){$other=ShareMetadata::event($state,'valentina','boda','Title','Text',null,'',$locale);ck(str_contains(PublicCardDocument::render($other,'digital-square',$project),$notice));}
reject(fn()=>PublicCardDocument::render($meta,'bad',$project));reject(fn()=>GuestEventResponse::publicQr('not png'));reject(fn()=>GuestEventResponse::publicQr("\x89PNG\r\n\x1a\n".str_repeat('x',32)));
foreach (['bg','ink','accent','paper'] as $key) reject(fn()=>PublishedCardTheme::fromProjection(array_replace($project,[$key=>'#fff;url(https://evil.invalid)'])));
foreach (['mark','kicker','date','place'] as $key) {
    reject(fn()=>PublishedCardTheme::fromProjection(array_replace($project,[$key=>null])));
    reject(fn()=>PublishedCardTheme::fromProjection(array_replace($project,[$key=>str_repeat('😀',61)])));
}
$theme=PublishedCardTheme::fromProjection(array_replace($project,['mark'=>'<img onerror=x>','kicker'=>'<b>literal</b>','date'=>'<svg onload=x>','place'=>'a & b']));
ck(str_contains($theme->heading(),'&lt;img onerror=x&gt;')&&str_contains($theme->heading(),'&lt;b&gt;literal&lt;/b&gt;')&&!str_contains($theme->heading(),'<img'));
ck(str_contains($theme->details(),'&lt;svg onload=x&gt;')&&str_contains($theme->details(),'a &amp; b')&&!str_contains($theme->details(),'<svg'));
$backend->value=array_replace($good,['project'=>array_replace($project,['accent'=>'bad'])]);ck($send('/card/digital-square')->status===503&&$send('/card/print-landscape')->status===503);
$backend->value=$good;
$r=GuestEventResponse::redeemed('fixture=');$h=$headers($r);ck($r->status===204&&!isset($h['Content-Length'])&&!isset($h['Content-Type'])&&!isset($h['Content-Disposition'])&&$h['Set-Cookie']==='fixture=');
echo "$n public card, QR and route checks passed (backend and quota doubles)\n";

$n=0;$backend->fail=false;$quota->allowed=true;$backend->value=$good;
ck($send('/calendar.ics')->status===404&&!str_contains($send()->body(),'/calendar.ics'));
$backend->value=$good+['mainTiming'=>['start'=>'2027-06-15T21:30:00Z','end'=>'2027-06-16T01:00:00Z','zone'=>'UTC','sequence'=>1,'updatedAt'=>1797150000]];
$response=$send('/calendar.ics',['HTTP_COOKIE'=>'anything']);ck($response->status===200&&$headers($response)['Content-Type']==='text/calendar; charset=UTF-8'&&str_contains($response->body(),"CLASS:PUBLIC\r\n")&&!str_contains($response->body(),$w));
ck(str_contains($send()->body(),'href="'.$path.'/calendar.ics"')&&str_contains($send()->body(),'datetime="2027-06-15T21:30:00Z"'));
$invalid=$backend->value;$invalid['mainTiming']['zone']='invalid';$backend->value=$invalid;ck($send()->status===503&&$send('/calendar.ics')->status===503);
$backend->value=null;ck($send('/calendar.ics')->status===404);
echo "$n public main calendar route checks passed\n";
