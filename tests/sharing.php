<?php
declare(strict_types=1);
require __DIR__.'/../src/Identity/ProfileSlug.php';
require __DIR__.'/../src/Publication/Policy.php';
foreach (['ShareMetadata','InvitationCard','LocalQrEncoder','CalendarInvitation'] as $file) { require __DIR__.'/../src/Sharing/'.$file.'.php'; }
use Celebritte\Publication\{EventState,Lifecycle,Visibility};
use Celebritte\Sharing\{ShareMetadata,InvitationCard,QrPngEncoder,LocalQrEncoder,CalendarInvitation};
$n=0;
function checkShare(bool $ok): void { global $n; ++$n; if (!$ok) { throw new RuntimeException('FAIL sharing assertion '.$n); } }
function denyShare(callable $fn,string $type): void { try { $fn(); } catch(Throwable $e) { checkShare($e instanceof $type); return; } checkShare(false); }
function eventMeta(EventState $state): ShareMetadata { return ShareMetadata::event($state,'valentina','nuestra-boda','Valentina & Mateo','Nos casamos',str_repeat('a',32),'Flores','es'); }
$id=str_repeat('b',32); $url='https://celebritte.com/valentina/nuestra-boda';
foreach (Lifecycle::cases() as $life) foreach (Visibility::cases() as $vis) foreach ([false,true] as $paid) foreach ([false,true] as $revision) foreach ([false,true] as $opt) foreach ([false,true] as $policy) {
    $m=eventMeta(new EventState($id,$life,$vis,$paid,$revision,$opt,$policy));
    $public=$life===Lifecycle::Published && $vis===Visibility::Public && $paid && $revision;
    checkShare($m->publicEvent===$public);
    checkShare($m->indexable===($public && $opt && $policy));
    checkShare(str_contains($m->head(),'Valentina &amp; Mateo')===$public);
    checkShare(str_contains($m->head(),$url)===$public);
    checkShare(str_contains($m->head(),str_repeat('a',32))===$public);
    if (!$public) { denyShare(fn()=>InvitationCard::digital($m),LogicException::class); }
}
foreach ([false,true] as $active) foreach ([false,true] as $pub) foreach ([false,true] as $opt) foreach ([false,true] as $policy) {
    $m=ShareMetadata::profile($active,$pub,$opt,$policy,'valentina','PRIVATE NAME','PRIVATE DESCRIPTION',str_repeat('a',32),'PRIVATE ALT','es');
    checkShare(str_contains($m->head(),'PRIVATE NAME')===($active && $pub));
    checkShare($m->indexable===($active && $pub && $opt && $policy));
    checkShare(!$m->publicEvent);
}
$state=new EventState($id,Lifecycle::Published,Visibility::Public,true,true);
$m=eventMeta($state); checkShare(!$m->indexable && str_contains($m->head(),'noindex,nofollow'));
checkShare(str_contains($m->head(),'summary_large_image') && str_contains($m->head(),'1200') && str_contains($m->head(),'630'));
checkShare(str_contains($m->head(),'https://celebritte.com/media/share/valentina/nuestra-boda/'.str_repeat('a',32).'.jpg'));
$attack=ShareMetadata::event($state,'valentina','nuestra-boda','<script>alert(1)</script>','" onload="evil',null,'','en');
checkShare(!str_contains($attack->head(),'<script>') && !str_contains($attack->head(),'" onload="evil'));
checkShare(!str_contains(InvitationCard::digital($attack),'<script>'));
foreach (['https://evil.example/a','../x','a/b','a?token=b','a--b','a%2Fb'] as $slug) { denyShare(fn()=>ShareMetadata::event($state,'valentina',$slug,'title','desc',null,'','es'),InvalidArgumentException::class); }
foreach (['https://evil.example/x','../a',str_repeat('A',32)] as $image) { denyShare(fn()=>ShareMetadata::event($state,'valentina','boda','title','desc',$image,'','es'),InvalidArgumentException::class); }
$private=ShareMetadata::event(new EventState($id,Lifecycle::Published,Visibility::InviteOnly,true,true),'../private','secret?token=abcdef','private name','private details','private asset','private alt','es');
checkShare($private->url==='https://celebritte.com/' && $private->image===null && !str_contains($private->head(),'private'));
$html=InvitationCard::digital($m); checkShare(str_contains($html,'href="'.$url.'"') && str_contains($html,'aspect-ratio:9/16') && substr_count($html,$url)===1);
checkShare(str_contains(InvitationCard::digital($m,'square'),'aspect-ratio:1/1'));
denyShare(fn()=>InvitationCard::digital($m,'bad'),InvalidArgumentException::class);
$encoder=new class implements QrPngEncoder {
    public array $calls=[];
    public function encode(string $url): string { $this->calls[]=$url; return base64_decode(trim(file_get_contents(__DIR__.'/fixtures/public-event-qr.b64')),true); }
};
foreach (['landscape'=>[90,50],'portrait'=>[50,90],'postcard'=>[100,150]] as $format=>[$w,$h]) {
    $html=InvitationCard::print($m,$encoder,$format);
    checkShare(str_contains($html,'width:'.$w.'mm;min-height:'.$h.'mm') && str_contains($html,'data:image/png;base64,') && !str_contains($html,$url));
}
checkShare($encoder->calls===[$url,$url,$url]);
denyShare(fn()=>InvitationCard::print($private,$encoder),LogicException::class); checkShare(count($encoder->calls)===3);
$bad=new class implements QrPngEncoder { public function encode(string $url): string { return '<svg onload="evil"/>'; } };
denyShare(fn()=>InvitationCard::print($m,$bad),RuntimeException::class);
denyShare(fn()=>(new LocalQrEncoder())->encode('https://evil.example/abc/def'),InvalidArgumentException::class);
$local=new LocalQrEncoder();$actual=$local->encode($url);$actualInfo=getimagesizefromstring($actual);checkShare($actualInfo!==false&&$actualInfo[2]===IMAGETYPE_PNG&&$actualInfo[0]===$actualInfo[1]&&$actualInfo[0]>=444&&$actualInfo[0]<=684);checkShare($actual===$local->encode($url));checkShare(str_contains(InvitationCard::print($m,$local),base64_encode($actual)));
foreach (['https://celebritte.com/admin/boda','https://celebritte.com/valentina/a--b','https://celebritte.com/valentina/boda?token=x'] as $invalidQr) denyShare(fn()=>$local->encode($invalidQr),InvalidArgumentException::class);
$start=new DateTimeImmutable('2027-05-15T19:00:00-03:00'); $end=$start->modify('+4 hours'); $updated=$start->modify('-1 day');
$calendar=new CalendarInvitation($m,$id,$start,$end,$updated,2);
$ics=$calendar->ics(); checkShare(str_contains($ics,"DTSTART:20270515T220000Z\r\nDTEND:20270516T020000Z"));
checkShare(str_contains($ics,'UID:'.$id.'@celebritte.com') && str_contains($ics,'SEQUENCE:2'));
$withLocation=new CalendarInvitation($m,$id,$start,$end,$updated,2,'Salón, Jardín');
checkShare(str_contains($withLocation->ics(),'LOCATION:Salón\, Jardín') && str_contains($withLocation->links()['google'],'location=Sal%C3%B3n%2C%20Jard%C3%ADn'));
denyShare(fn()=>new CalendarInvitation($m,$id,$start->modify('+1 microsecond'),$end,$updated),InvalidArgumentException::class);
$links=$calendar->links(); checkShare(array_keys($links)===['google','outlook','outlook365','ics']);
parse_str(parse_url($links['google'],PHP_URL_QUERY),$query); checkShare($query['text']==='Valentina & Mateo' && $query['dates']==='20270515T220000Z/20270516T020000Z');
checkShare($links['ics']===$url.'/calendar.ics' && str_contains($calendar->emailButtons(),'Agregar al calendario') && str_contains($calendar->emailButtons(),'&amp;'));
$long=ShareMetadata::event($state,'valentina','nuestra-boda','Coma, punto; barra\\',str_repeat('Celebración ',20),null,'','pt');
$ics2=(new CalendarInvitation($long,$id,$start,$end,$updated))->ics(); checkShare(str_contains($ics2,'SUMMARY:Coma\\, punto\\; barra\\\\'));
foreach (explode("\r\n",$ics2) as $line) { checkShare(strlen($line)<=75 && preg_match('//u',$line)===1); }
denyShare(fn()=>new CalendarInvitation($private,$id,$start,$end,$updated),InvalidArgumentException::class);
denyShare(fn()=>new CalendarInvitation($m,$id,$end,$start,$updated),InvalidArgumentException::class);
echo "OK: $n sharing assertions\n";
