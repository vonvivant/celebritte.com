<?php
declare(strict_types=1);
foreach (['Identity/ProfileSlug','Publication/Policy','Sharing/PublicSitemap','Sharing/SitemapIndex','Security/AuthThrottle','Security/GuestThrottle','Security/SitemapThrottle','Http/SitemapRouter'] as $f) require_once __DIR__.'/../src/'.$f.'.php';
use Celebritte\Sharing\{PublicSitemap,SitemapIndex,SitemapSource};
use Celebritte\Security\{RateLimitStore,GuestThrottle,SitemapThrottle};
use Celebritte\Http\{SitemapRouter,SitemapResponse};
set_error_handler(static function(int $severity,string $message):never{throw new ErrorException($message,0,$severity);});
$n=0;function ck(bool $ok):void{global $n;if(!$ok)throw new RuntimeException('Assertion '.($n+1));++$n;}
function reject(callable $f):void{try{$f();}catch(InvalidArgumentException){ck(true);return;}ck(false);}
$xml=SitemapIndex::render(true);ck(substr_count($xml,'<sitemap>')===256&&strlen($xml)<SitemapIndex::MAX_BYTES);
ck(str_starts_with($xml,"<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<sitemapindex")&&str_ends_with($xml,"</sitemapindex>\n"));
ck(!str_contains(SitemapIndex::render(false),'<loc>'));
$prior=null;
for($i=0;$i<256;++$i){
    $shard=sprintf('%02x',$i);[$lo,$hi]=SitemapIndex::bounds($shard);
    ck(strlen($lo)===16&&strlen($hi)===16&&bin2hex($lo)===$shard.str_repeat('0',30)&&bin2hex($hi)===$shard.str_repeat('f',30));
    ck(SitemapIndex::contains($shard,bin2hex($lo))&&SitemapIndex::contains($shard,bin2hex($hi)));
    ck($prior===null||strcmp($prior,$lo)<0);$prior=$hi;
    ck(!SitemapIndex::contains($shard,sprintf('%02x',($i+1)%256).str_repeat('0',30)));
    ck(substr_count($xml,'<loc>https://celebritte.com'.SitemapIndex::path($shard).'</loc>')===1);
}
foreach(['','a','abc','FF','gg','%00','../','00?x',"00\n"] as $bad)reject(fn()=>SitemapIndex::bounds($bad));
ck(!SitemapIndex::contains('00','00')&&!SitemapIndex::contains('00','00'.str_repeat('F',30)));
final class CrawlerQuota implements RateLimitStore {
    public array $rules=[];public bool $allow=true,$fail=false;
    public function consume(array $rules):bool{$this->rules[]=$rules;if($this->fail)throw new RuntimeException('SECRET');return $this->allow;}
}
final class CrawlerSource implements SitemapSource {
    public array $calls=[];public bool $fail=false;public ?string $override=null;
    public function renderIndex():string{$this->calls[]='index';return $this->override??SitemapIndex::render(true);}
    public function renderShard(string $shard):string{$this->calls[]=$shard;if($this->fail)throw new RuntimeException('SECRET');return $this->override??PublicSitemap::render([]);}
}
$q=new CrawlerQuota();$key=str_repeat('q',32);$quota=new SitemapThrottle($q,$key);$source=new CrawlerSource();$factories=0;
$factory=function()use(&$factories,$source){++$factories;return $source;};
$base=['HTTPS'=>'on','HTTP_HOST'=>'celebritte.com','REQUEST_URI'=>'/sitemap.xml','REQUEST_METHOD'=>'GET','REMOTE_ADDR'=>'192.0.2.1'];
$send=function(array $override=[],string $body='',bool $enabled=true,?callable $f=null)use($base,$quota,$factory):SitemapResponse{
    $stream=fopen('php://temp','w+b');fwrite($stream,$body);rewind($stream);
    try{return SitemapRouter::dispatch($enabled,array_replace($base,$override),$stream,$quota,$f??$factory);}finally{fclose($stream);}
};
ck($send([], '',false)->status===503&&$factories===0&&$q->rules===[]);
$r=$send();$headers=array_column($r->headers(),1,0);ck($r->status===200&&$r->body()===$xml&&$source->calls===['index']);
ck($headers['Content-Type']==='application/xml; charset=UTF-8'&&$headers['Content-Length']===(string)strlen($xml)&&$headers['Cache-Control']==='no-store'&&!isset($headers['Set-Cookie']));
$r=$send(['REQUEST_URI'=>'/sitemap-events-ff.xml','HTTP_COOKIE'=>'SECRET']);ck($r->status===200&&$r->body()===PublicSitemap::render([])&&$source->calls===['index','ff']);
$before=$factories;$charges=count($q->rules);
foreach([
    [['HTTPS'=>'off'],'',403],[['HTTP_HOST'=>'evil.invalid'],'',403],[['HTTP_X_FORWARDED_HOST'=>'evil'],'',400],
    [['HTTP_TRANSFER_ENCODING'=>'chunked'],'',400],[['CONTENT_ENCODING'=>'gzip'],'',400],
    [['REQUEST_URI'=>'/sitemap-events-FF.xml'],'',404],[['REQUEST_URI'=>'/sitemap-events-001.xml'],'',404],
    [['REQUEST_URI'=>'/sitemap.xml?token=x'],'',404],[['REQUEST_URI'=>'/sitemap-events-%30%30.xml'],'',404],
    [['REQUEST_URI'=>'/sitemap-events-00.xml/'],'',404],[['REQUEST_METHOD'=>'POST'],'',405],
    [['REMOTE_ADDR'=>'bad'],'',400],[[],'x',400],[['CONTENT_LENGTH'=>'1'],'',400],
] as [$override,$body,$status])ck($send($override,$body)->status===$status);
ck($factories===$before&&count($q->rules)===$charges);
ck(array_column($send(['REQUEST_METHOD'=>'HEAD'])->headers(),1,0)['Allow']==='GET');
$q->allow=false;$limited=$send();ck($limited->status===429&&$factories===$before);ck(array_column($limited->headers(),1,0)['Retry-After']==='60');$q->allow=true;
$q->fail=true;ck($send()->status===503&&$factories===$before);$q->fail=false;
$source->fail=true;$r=$send(['REQUEST_URI'=>'/sitemap-events-00.xml']);ck($r->status===503&&$r->body()==='');$source->fail=false;
$source->override='bad';ck($send()->status===503);$source->override=null;
ck($send([], '',true,fn()=>null)->status===503);
$quota->allow('192.0.2.1');$rules=end($q->rules);$quota->allow('::ffff:192.0.2.1');ck(end($q->rules)===$rules);
ck(array_map(fn($r)=>array_slice($r,1),$rules)===[[24,60],[8,60]]);
$quota->allow('2001:db8::1');$ipv6=end($q->rules);$quota->allow('2001:db8::2');ck(end($q->rules)===$ipv6);
(new GuestThrottle($q,$key))->allow('GET','192.0.2.1',str_repeat('a',32));ck(end($q->rules)[0][0]!==$rules[0][0]);
ck(!str_contains(json_encode($q->rules),'192.0.2.1'));reject(fn()=>new SitemapThrottle($q,'bad'));reject(fn()=>$quota->allow('bad'));
echo "$n sitemap partition, XML route and quota checks passed\n";
