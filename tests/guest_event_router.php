<?php
declare(strict_types=1);
foreach(['Security/AuthThrottle','Security/GuestThrottle','Http/GuestEventRouter'] as $file)require __DIR__.'/../src/'.$file.'.php';
use Celebritte\Http\{GuestEventBackend,GuestEventRouter,GuestEventResponse};
use Celebritte\Security\{RateLimitStore,GuestThrottle};
require __DIR__.'/../src/Event/PdoGuestDetails.php';
use Celebritte\Event\GuestDetailsBackend;
final class GuestDetailsFixture implements GuestDetailsBackend {
 public array $calls=[];public ?array $data=['schedule'=>[],'wishlist'=>[]];
 public function read(string $workspace,string $event,?string $session):?array{$this->calls[]=func_get_args();return $this->data;}
}
final class GuestQuotaFixture implements RateLimitStore {
    public bool $allowed=true,$fail=false;public array $rules=[];
    public function consume(array $rules):bool{$this->rules[]=$rules;if($this->fail)throw new RuntimeException('private');return $this->allowed;}
}
final class GuestBackendFixture implements GuestEventBackend {
    public array $calls=[];public ?array $redeemed=null,$project=null;public bool $fail=false;
    public function redeem(string $workspace,string $event,string $token):?array{$this->calls[]=func_get_args();if($this->fail)throw new RuntimeException('private');return $this->redeemed;}
    public function read(string $workspace,string $event,?string $session):?array{$this->calls[]=func_get_args();if($this->fail)throw new RuntimeException('private');return $this->project;}
    public function leave(string $workspace,string $event,string $session):void{$this->calls[]=func_get_args();if($this->fail)throw new RuntimeException('private');}
}
$n=0;function ck(bool $v):void{global $n;if(!$v)throw new RuntimeException('Assertion '.($n+1));++$n;}
function send(GuestEventRouter $r,array $s,string $body=''):GuestEventResponse{$f=fopen('php://temp','w+b');fwrite($f,$body);rewind($f);try{return $r->route($s,$f,1000);}finally{fclose($f);}}
$w=str_repeat('a',32);$e=str_repeat('b',32);$token=str_repeat('c',64);$session=str_repeat('d',64);$name='__Host-celebritte_guest_'.$e;$peer='192.0.2.1';$base=['HTTPS'=>'on','HTTP_HOST'=>'celebritte.com','REQUEST_URI'=>"/guest-event-lab/$w/$e",'REQUEST_METHOD'=>'GET','REMOTE_ADDR'=>$peer];$body='token='.$token;$post=array_replace($base,['REQUEST_URI'=>$base['REQUEST_URI'].'/redeem','REQUEST_METHOD'=>'POST','HTTP_ORIGIN'=>'https://celebritte.com','HTTP_SEC_FETCH_SITE'=>'same-origin','CONTENT_TYPE'=>'application/x-www-form-urlencoded','CONTENT_LENGTH'=>'70']);
$q=new GuestQuotaFixture();$backend=new GuestBackendFixture();$throttle=new GuestThrottle($q,str_repeat('k',32));$router=new GuestEventRouter($backend,$throttle);
$backend->project=['project'=>['title'=>'<script>literal</script>'],'indexable'=>true,'secret'=>'private'];$r=send($router,$base);ck($r->status===200&&json_decode($r->body(),true)===['project'=>['title'=>'<script>literal</script>'],'indexable'=>true]&&!str_contains($r->body(),'<script>')&&!str_contains($r->body(),'private'));ck($backend->calls===[[$w,$e,null]]);ck(in_array(['Cache-Control','no-store'],$r->headers(),true)&&in_array(['X-Robots-Tag','noindex, nofollow'],$r->headers(),true));
$backend->redeemed=['session'=>$session,'expiresAt'=>2000];$r=send($router,$post,$body);ck($r->status===204&&$r->body()===''&&end($backend->calls)===[$w,$e,$token]);ck(in_array(['Set-Cookie',$name.'='.$session.'; Max-Age=1000; Path=/; Secure; HttpOnly; SameSite=Strict'],$r->headers(),true));ck(!str_contains(json_encode($r->headers()),$token));
$r=send($router,$base+['HTTP_COOKIE'=>'__Host-celebritte_session='.$token.'; '.$name.'='.$session]);ck($r->status===200&&end($backend->calls)===[$w,$e,$session]);
$r=send($router,$base+['HTTP_COOKIE'=>'__Host-celebritte_guest_'.str_repeat('e',32).'='.$session]);ck($r->status===200&&end($backend->calls)===[$w,$e,null]);
$before=count($backend->calls);$quotaBefore=count($q->rules);
foreach([[['HTTPS'=>'off'],403],[['HTTP_HOST'=>'evil.invalid'],403],[['HTTP_X_FORWARDED_PROTO'=>'https'],400],[['HTTP_ORIGIN'=>'https://evil.invalid'],403],[['HTTP_SEC_FETCH_SITE'=>'cross-site'],403],[['REQUEST_URI'=>$base['REQUEST_URI'].'?token='.$token],404],[['REQUEST_METHOD'=>'POST'],405],[['REMOTE_ADDR'=>'bad'],400],[['HTTP_COOKIE'=>$name.'='.$session.'; '.$name.'='.$session],400],[['HTTP_COOKIE'=>$name.'=bad'],400],[['HTTP_COOKIE'=>str_repeat('a',8193)],400]] as [$override,$status])ck(send($router,array_replace($base,$override))->status===$status);
foreach([[['HTTP_ORIGIN'=>null],403],[['HTTP_SEC_FETCH_SITE'=>'same-site'],403],[['CONTENT_TYPE'=>'application/json'],415],[['CONTENT_LENGTH'=>'71'],413],[['CONTENT_LENGTH'=>'070'],400],[['REQUEST_METHOD'=>'GET'],405]] as [$override,$status])ck(send($router,array_replace($post,$override),$body)->status===$status);
$missing=$post;unset($missing['CONTENT_LENGTH']);ck(send($router,$missing,$body)->status===411);ck(send($router,$post,'token='.str_repeat('C',64))->status===400);ck(send($router,$post,$body.'x')->status===413);ck(send($router,$base,'x')->status===400);ck(count($backend->calls)===$before&&count($q->rules)===$quotaBefore);
$q->allowed=false;ck(send($router,$post,$body)->status===429&&count($backend->calls)===$before);$q->allowed=true;$q->fail=true;ck(send($router,$base)->status===503&&count($backend->calls)===$before);$q->fail=false;
$backend->project=null;ck(send($router,$base)->status===404);$backend->redeemed=null;$r=send($router,$post,$body);ck($r->status===404&&!in_array('Set-Cookie',array_column($r->headers(),0),true));
$backend->redeemed=['session'=>$session,'expiresAt'=>1000];$r=send($router,$post,$body);ck($r->status===503&&!in_array('Set-Cookie',array_column($r->headers(),0),true));$backend->fail=true;ck(send($router,$base)->status===503);$backend->fail=false;
$throttle->allow('GET',$peer,$e);$rules=end($q->rules);ck(array_map(fn($r)=>array_slice($r,1),$rules)===[[120,60],[30,60],[15,60]]);$throttle->allow('GET','::ffff:192.0.2.1',$e);ck(end($q->rules)===$rules);$throttle->allow('POST',$peer,$e);$postRules=end($q->rules);ck(array_map(fn($r)=>array_slice($r,1),$postRules)===[[30,60],[10,60],[5,60]]&&$rules[0][0]!==$postRules[0][0]);$throttle->allow('GET','2001:db8::1',$e);$ipv6=end($q->rules);$throttle->allow('GET','2001:db8::2',$e);ck(end($q->rules)===$ipv6);ck(!str_contains(json_encode($q->rules),$peer)&&!str_contains(json_encode($q->rules),$session));
$leave=array_replace($base,['REQUEST_URI'=>$base['REQUEST_URI'].'/leave','REQUEST_METHOD'=>'POST','HTTP_ORIGIN'=>'https://celebritte.com','CONTENT_LENGTH'=>'0','HTTP_COOKIE'=>$name.'='.$session]);
$r=send($router,$leave);ck($r->status===204&&end($backend->calls)===[$w,$e,$session]&&in_array(['Set-Cookie',$name.'=; Max-Age=0; Expires=Thu, 01 Jan 1970 00:00:00 GMT; Path=/; Secure; HttpOnly; SameSite=Strict'],$r->headers(),true));
$before=count($backend->calls);ck(send($router,array_replace($leave,['HTTP_COOKIE'=>'']))->status===204&&count($backend->calls)===$before);ck(send($router,array_replace($leave,['HTTP_ORIGIN'=>'https://evil.invalid']))->status===403&&count($backend->calls)===$before);ck(send($router,$leave,'x')->status===400&&count($backend->calls)===$before);
$q->allowed=false;$r=send($router,$leave);ck($r->status===429&&!in_array('Set-Cookie',array_column($r->headers(),0),true)&&count($backend->calls)===$before);$q->allowed=true;$backend->fail=true;$r=send($router,$leave);ck($r->status===503&&!in_array('Set-Cookie',array_column($r->headers(),0),true));
echo "$n guest HTTP router checks passed\n";

$n=0;$q->allowed=true;$q->fail=false;$details=new GuestDetailsFixture();
$router=new GuestEventRouter($backend,$throttle,null,null,null,$details);
$detailRoute=array_replace($base,['REQUEST_URI'=>$base['REQUEST_URI'].'/details']);
$r=send($router,$detailRoute);ck($r->status===200&&json_decode($r->body(),true)===['schedule'=>[],'wishlist'=>[]]&&$details->calls===[[$w,$e,null]]);
ck(send($router,$detailRoute+['HTTP_COOKIE'=>$name.'='.$session])->status===200&&end($details->calls)===[$w,$e,$session]);
$before=count($details->calls);ck(send($router,array_replace($detailRoute,['REQUEST_METHOD'=>'POST']))->status===405);
ck(send($router,$detailRoute,'x')->status===400&&count($details->calls)===$before);
$q->allowed=false;ck(send($router,$detailRoute)->status===429&&count($details->calls)===$before);$q->allowed=true;
$details->data=null;ck(send($router,$detailRoute)->status===404);
echo "$n guest details router checks passed\n";

foreach(['Event/RememberPlanner','Event/EventTiming','Sharing/PublishedEventCalendar'] as $file) require_once __DIR__.'/../src/'.$file.'.php';
$n=0;$backend->fail=false;$router=new GuestEventRouter($backend,$throttle);$calendarRoute=array_replace($base,['REQUEST_URI'=>$base['REQUEST_URI'].'/calendar.ics']);
$t=['start'=>'2027-06-15T21:30:00Z','end'=>'2027-06-16T01:00:00Z','zone'=>'UTC','sequence'=>1,'updatedAt'=>1797150000];
$backend->project=['project'=>['title'=>'Demo'],'indexable'=>false,'privateArtwork'=>true,'mainTiming'=>$t+['internal'=>'secret']];
$response=send($router,$base+['HTTP_COOKIE'=>$name.'='.$session]);$project=json_decode($response->body(),true);
ck($response->status===200&&$project['mainTiming']===['title'=>'Demo','start'=>$t['start'],'end'=>$t['end'],'zone'=>'UTC']&&!str_contains($response->body(),'internal'));
$response=send($router,$calendarRoute+['HTTP_COOKIE'=>$name.'='.$session]);ck($response->status===200&&str_contains($response->body(),"CLASS:PRIVATE\r\n")&&in_array(['Content-Disposition','attachment; filename="celebritte-event.ics"'],$response->headers(),true)&&end($backend->calls)===[$w,$e,$session]);
ck(send($router,$calendarRoute)->status===503); // backend must not return a private grant without a session
$backend->project=['project'=>['title'=>'Demo'],'indexable'=>false,'mainTiming'=>$t];ck(send($router,$calendarRoute)->status===200);
$backend->project=null;ck(send($router,$calendarRoute)->status===404);
$backend->project=['project'=>['title'=>'Demo'],'indexable'=>false];ck(send($router,$calendarRoute)->status===404);
$before=count($backend->calls);ck(send($router,array_replace($calendarRoute,['REQUEST_METHOD'=>'POST']))->status===405&&count($backend->calls)===$before);
$q->allowed=false;ck(send($router,$calendarRoute)->status===429&&count($backend->calls)===$before);
echo "$n guest main calendar router checks passed\n";
