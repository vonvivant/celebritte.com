<?php
declare(strict_types=1);
require __DIR__.'/../src/Identity/ProfileSlug.php';
require __DIR__.'/../src/Publication/Policy.php';
require __DIR__.'/../src/Sharing/PublicSitemap.php';
use Celebritte\Publication\{EventState,Lifecycle,Visibility};
use Celebritte\Sharing\{PublicSitemap,PublicEventUrl};
set_error_handler(static function(int $severity,string $message):never{throw new ErrorException($message,0,$severity);});
$n=0;function ck(bool $ok):void{global $n;if(!$ok)throw new RuntimeException('Assertion '.($n+1));++$n;}
function reject(callable $f):void{try{$f();}catch(InvalidArgumentException){ck(true);return;}ck(false);}
$id=str_repeat('a',32);$state=new EventState($id,Lifecycle::Published,Visibility::Public,true,true,true,true);
$make=fn(EventState $s,string $profile='valentina',string $slug='nuestra-boda')=>['state'=>$s,'profile'=>$profile,'slug'=>$slug];
$empty=PublicSitemap::render([]);ck(str_contains($empty,'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">')&&!str_contains($empty,'<loc>'));
foreach(Lifecycle::cases() as $life)foreach(Visibility::cases() as $visibility)foreach([false,true] as $right)foreach([false,true] as $revision)foreach([false,true] as $opt)foreach([false,true] as $policy){
    $event=new EventState($id,$life,$visibility,$right,$revision,$opt,$policy);
    $eligible=$life===Lifecycle::Published&&$visibility===Visibility::Public&&$right&&$revision&&$opt&&$policy;
    $xml=PublicSitemap::render([$make($event,$eligible?'valentina':'../../secret',$eligible?'nuestra-boda':'secret?token=abc')]);
    ck(str_contains($xml,'<loc>https://celebritte.com/valentina/nuestra-boda</loc>')===$eligible);
    ck(!str_contains($xml,'secret')&&!str_contains($xml,'token=')&&!str_contains($xml,$id));
}
$url='https://celebritte.com/valentina/nuestra-boda';ck(PublicEventUrl::fromSlugs('valentina','nuestra-boda')===$url&&PublicEventUrl::validate($url)===$url);
foreach(['https://evil.invalid/valentina/boda','https://celebritte.com/admin/boda','https://celebritte.com/val--entina/boda','https://celebritte.com/valentina/-boda','https://celebritte.com/valentina/boda-','https://celebritte.com/valentina/a--b','https://celebritte.com/valentina/boda?token=x','https://celebritte.com/valentina/boda#x','https://celebritte.com:443/valentina/boda','https://celebritte.com/valentina/%62oda','https://celebritte.com/valentina/boda/',"$url\n"] as $bad)reject(fn()=>PublicEventUrl::validate($bad));
foreach(['admin','a--b','-abc','ab-','ab','ABC'] as $bad)reject(fn()=>PublicSitemap::render([$make($state,$bad)]));
foreach(['a--b','-b','b-','a/b','b?token=x',str_repeat('a',81)] as $bad)reject(fn()=>PublicSitemap::render([$make($state,'valentina',$bad)]));
$other=new EventState(str_repeat('b',32),Lifecycle::Published,Visibility::Public,true,true,true,true);
$one=$make($state,'valentina','z');$two=$make($other,'ana','a');$xml=PublicSitemap::render([$one,$two]);
ck($xml===PublicSitemap::render([$two,$one]));ck(strpos($xml,'/ana/a')<strpos($xml,'/valentina/z'));ck(substr_count($xml,'<loc>')===2&&!str_contains($xml,'lastmod'));
reject(fn()=>PublicSitemap::render([$one,$one]));reject(fn()=>PublicSitemap::render([$one,$make($other,'valentina','z')]));reject(fn()=>PublicSitemap::render([$one,$make($state,'ana','a')]));
reject(fn()=>PublicSitemap::render(['a'=>$one]));reject(fn()=>PublicSitemap::render([['state'=>[]]]));reject(fn()=>PublicSitemap::render([['state'=>$state,'profile'=>null,'slug'=>'a']]));
$rows=[];for($i=1;$i<=500;$i++)$rows[]=$make(new EventState(sprintf('%032x',$i),Lifecycle::Published,Visibility::Public,true,true,true,true),'valentina','event-'.$i);
ck(substr_count(PublicSitemap::render($rows),'<loc>')===500);$rows[]=$one;reject(fn()=>PublicSitemap::render($rows));
echo "$n public sitemap and canonical URL checks passed\n";
