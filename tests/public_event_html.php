<?php
declare(strict_types=1);
require __DIR__.'/../src/publication-runtime.php';
use Celebritte\Publication\{PublicEventHtml,EventState,Lifecycle,Visibility};
use Celebritte\Sharing\ShareMetadata;
$n=0;function ck(bool $ok):void{global $n;if(!$ok)throw new RuntimeException('Assertion '.($n+1));++$n;}
function reject(callable $f):void{try{$f();}catch(InvalidArgumentException){ck(true);return;}ck(false);}
$project=['title'=>'<script>literal</script>','kicker'=>'Celebración','intro'=>'<img onerror="x">','date'=>'12/12','place'=>'Lugar','bg'=>'#F0EEDD','ink'=>'#202020','accent'=>'#887766','paper'=>'#FFFFFF','blocks'=>[['title'=>'<b>Sección</b>','body'=>'Texto']]];
$w=str_repeat('a',32);$ev=str_repeat('b',32);
$state=new EventState($ev,Lifecycle::Published,Visibility::Public,true,true,false,false,1);
$meta=ShareMetadata::event($state,'valentina','evento',$project['title'],$project['intro'],null,'','es');
$render=fn($p,$m=null)=>PublicEventHtml::render($m??$meta,$p,$w,$ev);
$html=$render($project);ck(!str_contains($html,'<script>')&&str_contains($html,'&lt;script&gt;literal'));ck(!str_contains($html,'<img onerror')&&str_contains($html,'&lt;img onerror=&quot;x&quot;&gt;'));ck(str_contains($html,'/guest-view-lab/'.$w.'/'.$ev));ck(str_contains($html,'noindex,nofollow'));ck(str_contains($html,'<h2>&lt;b&gt;Sección&lt;/b&gt;</h2>'));
$private=new EventState($ev,Lifecycle::Published,Visibility::Private,true,true,false,false,1);reject(fn()=>$render($project,ShareMetadata::event($private,'valentina','evento','Secret','Secret',null,'','es')));
$indexable=new EventState($ev,Lifecycle::Published,Visibility::Public,true,true,true,true,1);reject(fn()=>$render($project,ShareMetadata::event($indexable,'valentina','evento','Title','Text',null,'','es')));
reject(fn()=>$render(array_replace($project,['bg'=>'red;url(x)'])));reject(fn()=>$render(array_replace($project,['blocks'=>array_fill(0,17,[])])));reject(fn()=>$render(array_replace($project,['media'=>['image'=>'https://example.org/a.png','blocks'=>['']]])));
$png='data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR4nGP4z8DwHwAFAAH/iZk9HQAAAABJRU5ErkJggg==';$html=$render(array_replace($project,['media'=>['image'=>$png,'blocks'=>[$png]]]));ck(substr_count($html,'<img src="'.$png.'"')===2);ck(str_contains($render($project,ShareMetadata::event($state,'valentina','evento','Title','Text',null,'','pt')),'Abrir convite interativo'));
ck(!str_contains($render($project),'/download.pdf'));
$downloads=PublicEventHtml::render($meta,$project,$w,$ev,true);
ck(substr_count($downloads,'/download.pdf')===5&&substr_count($downloads,'/download.png')===5&&substr_count($downloads,'/download.jpg')===5);
$calendar=['start'=>'2027-06-15T21:30:00Z','end'=>'2027-06-16T01:00:00Z','zone'=>'America/Argentina/Buenos_Aires','sequence'=>1,'updatedAt'=>1797150000];
$main=PublicEventHtml::render($meta,$project,$w,$ev,false,$calendar);
ck(str_contains($main,'Horario principal del evento')&&str_contains($main,'datetime="2027-06-15T21:30:00Z">2027-06-15 18:30:00 -03:00')&&str_contains($main,'2027-06-15 22:00:00 -03:00'));
ck(!str_contains($render($project),'/calendar.ics')&&str_contains($main,'/calendar.ics'));
reject(fn()=>PublicEventHtml::render($meta,$project,$w,$ev,false,array_replace($calendar,['zone'=>'invalid'])));
echo "$n public SSR checks passed\n";
