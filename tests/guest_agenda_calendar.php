<?php
declare(strict_types=1);
require __DIR__.'/../src/publication-runtime.php';
use Celebritte\Sharing\GuestAgendaCalendar;
use Celebritte\Event\{GuestDetailsBackend,GuestAgendaBackend};
use Celebritte\Http\{GuestEventBackend,GuestEventRouter,GuestEventResponse};
use Celebritte\Security\{RateLimitStore,GuestThrottle};
set_error_handler(static function(int $severity,string $message):never{throw new ErrorException($message,0,$severity);});
$n=0;function ck(bool $ok):void{global $n;if(!$ok)throw new RuntimeException('Assertion '.($n+1));++$n;}
function reject(callable $f):void{try{$f();}catch(InvalidArgumentException){ck(true);return;}ck(false);}
$w=str_repeat('a',32);$e=str_repeat('b',32);$id=str_repeat('c',32);$now=1800000000;
$row=['id'=>$id,'title'=>'Recepción, música; brindis \\ '.str_repeat('é',100),'start'=>'2027-01-01T18:00:00Z','end'=>'2027-01-01T19:00:00Z','visibility'=>'guests','internal'=>'SECRET'];
$private=array_replace($row,['id'=>str_repeat('d',32),'title'=>'PRIVATE_ACTIVITY','visibility'=>'private']);
$earlier=array_replace($row,['id'=>str_repeat('e',32),'title'=>'Bienvenida','start'=>'2027-01-01T17:00:00Z','end'=>'2027-01-01T18:00:00Z']);
$ics=GuestAgendaCalendar::render($w,$e,[$row,$private,$earlier],$now);$unfold=str_replace("\r\n ",'',$ics);
ck(str_starts_with($ics,"BEGIN:VCALENDAR\r\nVERSION:2.0\r\n")&&str_ends_with($ics,"END:VCALENDAR\r\n"));
ck(substr_count($ics,'BEGIN:VEVENT')===2&&substr_count($ics,'CLASS:PRIVATE')===2&&!str_contains($ics,'PRIVATE_ACTIVITY'));
ck(str_contains($unfold,'SUMMARY:Recepción\\, música\\; brindis \\\\ '.str_repeat('é',100)));
ck(strpos($unfold,'SUMMARY:Bienvenida')<strpos($unfold,'SUMMARY:Recepción'));
ck(str_contains($ics,'DTSTART:20270101T180000Z')&&str_contains($ics,'DTEND:20270101T190000Z')&&str_contains($ics,'DTSTAMP:'.gmdate('Ymd\THis\Z',$now)));
foreach([$w,$e,$id,$earlier['id'],'SECRET','URL:','ATTENDEE','ORGANIZER:'] as $secret)ck(!str_contains($unfold,$secret));
foreach(explode("\r\n",$ics) as $line)ck(strlen($line)<=75&&preg_match('//u',$line)===1);
$uid=hash('sha256',"celebritte-guest-agenda-v1\0".$w.$e.$id).'@celebritte.com';
ck(str_contains($unfold,'UID:'.$uid));
$changed=GuestAgendaCalendar::render($w,$e,[array_replace($row,['title'=>'Nuevo título'])],$now+60);ck(str_contains(str_replace("\r\n ",'',$changed),'UID:'.$uid));
ck(!str_contains(str_replace("\r\n ",'',GuestAgendaCalendar::render(str_repeat('f',32),$e,[$row],$now)),$uid));
ck(GuestAgendaCalendar::render($w,$e,[$private],$now)===null&&GuestAgendaCalendar::render($w,$e,[],$now)===null);
foreach([['bad',$e,[$row],$now],[$w,$e,[$row],0],[$w,$e,[$row],253402300800],[$w,$e,[$row,$row],$now],[$w,$e,['x'=>$row],$now]] as $args)reject(fn()=>GuestAgendaCalendar::render(...$args));
foreach(['id'=>'bad','title'=>"bad\r\nATTENDEE:evil",'start'=>'2027-02-30T18:00:00Z','end'=>$row['start'],'visibility'=>'public'] as $key=>$value)reject(fn()=>GuestAgendaCalendar::render($w,$e,[array_replace($row,[$key=>$value])],$now));
$many=[];for($i=0;$i<500;$i++)$many[]=array_replace($row,['id'=>sprintf('%032x',$i),'title'=>str_repeat('é',200)]);
$large=GuestAgendaCalendar::render($w,$e,$many,$now);ck(substr_count($large,'BEGIN:VEVENT')===500&&strlen($large)<GuestAgendaCalendar::MAX_BYTES);
$many[]=array_replace($row,['id'=>sprintf('%032x',500)]);reject(fn()=>GuestAgendaCalendar::render($w,$e,$many,$now));
final class AgendaQuota implements RateLimitStore {public bool $allow=true;public int $calls=0;public function consume(array $rules):bool{++$this->calls;return $this->allow;}}
final class AgendaProject implements GuestEventBackend {
    public function redeem(string $w,string $e,string $token):?array{throw new RuntimeException('unexpected redemption');}
    public function read(string $w,string $e,?string $session):?array{throw new RuntimeException('unexpected project');}
    public function leave(string $w,string $e,string $session):void{throw new RuntimeException('unexpected logout');}
}
final class AgendaDetails implements GuestDetailsBackend,GuestAgendaBackend {
    public array $calls=[];public ?string $ics=null;public bool $fail=false;
    public function read(string $w,string $e,?string $session):?array{throw new RuntimeException('unexpected wishlist');}
    public function calendar(string $w,string $e,?string $session):?string{$this->calls[]=[$w,$e,$session];if($this->fail)throw new RuntimeException('SECRET');return $this->ics;}
}
$q=new AgendaQuota();$details=new AgendaDetails();$details->ics=$ics;$throttle=new GuestThrottle($q,str_repeat('k',32));$router=new GuestEventRouter(new AgendaProject(),$throttle,null,null,null,$details);
$path="/guest-event-lab/$w/$e/agenda.ics";$session=str_repeat('f',64);$name='__Host-celebritte_guest_'.$e;
$base=['HTTPS'=>'on','HTTP_HOST'=>'celebritte.com','REQUEST_URI'=>$path,'REQUEST_METHOD'=>'GET','REMOTE_ADDR'=>'192.0.2.1','HTTP_SEC_FETCH_SITE'=>'same-origin'];
$send=function(array $override=[],string $body='',?GuestEventRouter $r=null)use($base,$router,$now):GuestEventResponse{
    $f=fopen('php://temp','w+b');fwrite($f,$body);rewind($f);try{return ($r??$router)->route(array_replace($base,$override),$f,$now);}finally{fclose($f);}
};
$r=$send();$h=array_column($r->headers(),1,0);ck($r->status===200&&$r->body()===$ics&&$details->calls===[[$w,$e,null]]);
ck($h['Content-Type']==='text/calendar; charset=UTF-8'&&$h['Content-Disposition']==='attachment; filename="celebritte-agenda.ics"'&&$h['Content-Length']===(string)strlen($ics));
ck($h['Cache-Control']==='no-store'&&$h['X-Robots-Tag']==='noindex, nofollow'&&$h['Referrer-Policy']==='no-referrer'&&!isset($h['Set-Cookie']));
ck($send(['HTTP_COOKIE'=>$name.'='.$session])->status===200&&end($details->calls)===[$w,$e,$session]);
$before=count($details->calls);$charges=$q->calls;
foreach([
    [['REQUEST_METHOD'=>'POST'],'',405],[['REQUEST_URI'=>$path.'?token=x'],'',404],[['HTTP_SEC_FETCH_SITE'=>'cross-site'],'',403],
    [['HTTP_ORIGIN'=>'https://evil.invalid'],'',403],[['HTTP_COOKIE'=>$name.'=bad'],'',400],
    [['HTTP_COOKIE'=>$name.'='.$session.'; '.$name.'='.$session],'',400],[[],'x',400],[['CONTENT_LENGTH'=>'1'],'',400],
] as [$override,$body,$status])ck($send($override,$body)->status===$status);
ck(count($details->calls)===$before&&$q->calls===$charges);
$q->allow=false;ck($send()->status===429&&count($details->calls)===$before);$q->allow=true;
$details->ics=null;ck($send()->status===404);$details->fail=true;ck($send()->status===503&&$send()->body()==='');$details->fail=false;
$details->ics='bad';ck($send()->status===503);
$without=new GuestEventRouter(new AgendaProject(),$throttle);ck($send([], '', $without)->status===404);
reject(fn()=>GuestEventResponse::guestCalendar("BEGIN:VCALENDAR\r\n\0END:VCALENDAR\r\n"));
echo "$n guest agenda calendar and route checks passed (backend and quota doubles)\n";
