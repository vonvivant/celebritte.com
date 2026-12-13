<?php
declare(strict_types=1);
require __DIR__.'/../src/publication-runtime.php';
use Celebritte\Event\GuestRsvpBackend;
use Celebritte\Http\{GuestEventBackend,GuestEventRouter,GuestEventResponse};
use Celebritte\Security\{RateLimitStore,GuestThrottle,SessionTransport};
final class RsvpQuota implements RateLimitStore {
    public bool $allowed=true;public function consume(array $rules):bool{return $this->allowed;}
}
final class RsvpGuest implements GuestEventBackend {
    public function redeem(string $w,string $e,string $token):?array{throw new LogicException('Unexpected');}
    public function read(string $w,string $e,?string $session):?array{throw new LogicException('Unexpected');}
    public function leave(string $w,string $e,string $session):void{throw new LogicException('Unexpected');}
}
final class RsvpBackend implements GuestRsvpBackend {
    public array $calls=[];public bool $denied=false,$fail=false;public string $result='UPDATED';
    public function read(string $w,string $e,string $session):?array{$this->calls[]=func_get_args();if($this->fail)throw new RuntimeException('private');return $this->denied?null:['capacity'=>4,'confirmed'=>2,'status'=>'confirmed','version'=>'9007199254740993','private'=>'hidden'];}
    public function update(string $w,string $e,string $session,int $v,string $status,int $confirmed):?array{$this->calls[]=func_get_args();if($this->fail)throw new RuntimeException('private');return $this->denied?null:['result'=>$this->result,'private'=>'hidden'];}
}
$n=0;function ck(bool $ok):void{global $n;if(!$ok)throw new RuntimeException('Assertion '.($n+1));++$n;}
function send(GuestEventRouter $r,array $s,string $body='',int $now=1000):GuestEventResponse{$f=fopen('php://temp','w+b');fwrite($f,$body);rewind($f);try{return $r->route($s,$f,$now);}finally{fclose($f);}}
$w=str_repeat('a',32);$e=str_repeat('b',32);$session=str_repeat('c',64);$name='__Host-celebritte_guest_'.$e;$base=['HTTPS'=>'on','HTTP_HOST'=>'celebritte.com','REQUEST_URI'=>"/guest-event-lab/$w/$e/rsvp",'REQUEST_METHOD'=>'GET','REMOTE_ADDR'=>'192.0.2.1','HTTP_COOKIE'=>$name.'='.$session];
$q=new RsvpQuota();$b=new RsvpBackend();$t=new SessionTransport(str_repeat('k',32));$gq=new GuestThrottle($q,str_repeat('q',32));$router=new GuestEventRouter(new RsvpGuest(),$gq,$b,$t);
$r=send($router,$base);$data=json_decode($r->body(),true);ck($r->status===200&&$data===['capacity'=>4,'confirmed'=>2,'status'=>'confirmed','version'=>'9007199254740993','csrf'=>$t->csrf($name,$session,'guest_rsvp_update',1000)]&&$b->calls===[[$w,$e,$session]]);ck(in_array(['Cache-Control','no-store'],$r->headers(),true));
$body='{"version":"9007199254740993","status":"confirmed","confirmed":3}';$post=array_replace($base,['REQUEST_METHOD'=>'POST','HTTP_ORIGIN'=>'https://celebritte.com','HTTP_SEC_FETCH_SITE'=>'same-origin','CONTENT_TYPE'=>'application/json','CONTENT_LENGTH'=>(string)strlen($body),'HTTP_X_CELEBRITTE_CSRF'=>$data['csrf']]);
$r=send($router,$post,$body);ck($r->status===200&&json_decode($r->body(),true)===['result'=>'UPDATED']&&end($b->calls)===[$w,$e,$session,9007199254740993,'confirmed',3]);
$before=count($b->calls);foreach([[['HTTP_COOKIE'=>''],404],[['HTTP_COOKIE'=>$name.'='.$session.'; '.$name.'='.$session],400],[['HTTP_COOKIE'=>SessionTransport::SESSION.'='.$session],404],[['HTTP_ORIGIN'=>'https://evil.invalid'],403],[['HTTP_SEC_FETCH_SITE'=>'cross-site'],403],[['REQUEST_METHOD'=>'PUT'],405],[['REQUEST_URI'=>$base['REQUEST_URI'].'?invitation=x'],404]] as [$override,$expected])ck(send($router,array_replace($base,$override))->status===$expected);
foreach([[['HTTP_ORIGIN'=>null],403],[['HTTP_X_CELEBRITTE_CSRF'=>'bad'],403],[['HTTP_X_CELEBRITTE_CSRF'=>$t->csrf('__Host-celebritte_guest_'.str_repeat('d',32),$session,'guest_rsvp_update',1000)],403],[['HTTP_X_CELEBRITTE_CSRF'=>$t->csrf(SessionTransport::SESSION,$session,'organizer_rsvp_update',1000)],403],[['HTTP_COOKIE'=>$name.'='.str_repeat('e',64)],403],[['CONTENT_TYPE'=>'text/plain'],415],[['CONTENT_LENGTH'=>'129'],413],[['CONTENT_LENGTH'=>'1'],400]] as [$override,$expected])ck(send($router,array_replace($post,$override),$body)->status===$expected);
foreach(['{"version":1,"status":"confirmed","confirmed":3}','{"version":"1","status":"confirmed","confirmed":0}','{"version":"1","status":"declined","confirmed":1}','{"version":"1","status":"confirmed","confirmed":1000001}','{"version":"999999999999999999","status":"pending","confirmed":0}','{"version":"1","status":"pending","confirmed":0,"invitationId":"x"}','{"version":"1","version":"2","status":"pending","confirmed":0}'] as $bad)ck(send($router,array_replace($post,['CONTENT_LENGTH'=>(string)strlen($bad)]),$bad)->status===400);
ck(send($router,$post,$body,1600)->status===403);ck(count($b->calls)===$before);$q->allowed=false;ck(send($router,$base)->status===429&&send($router,$post,$body)->status===429&&count($b->calls)===$before);$q->allowed=true;
$b->denied=true;ck(send($router,$base)->status===404&&send($router,$post,$body)->status===404);$b->denied=false;foreach(['UNCHANGED'=>200,'CONFLICT'=>409,'INVALID_CAPACITY'=>400,'bad'=>503] as $result=>$expected){$b->result=$result;ck(send($router,$post,$body)->status===$expected);}$b->fail=true;ck(send($router,$base)->status===503);ck(send(new GuestEventRouter(new RsvpGuest(),$gq),$base)->status===404);
echo "$n guest RSVP router checks passed\n";
