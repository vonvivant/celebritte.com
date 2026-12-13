<?php
declare(strict_types=1);
require __DIR__.'/../src/publication-runtime.php';
use Celebritte\Event\GuestInboxBackend;
use Celebritte\Http\{GuestEventBackend,GuestEventRouter,GuestEventResponse};
use Celebritte\Security\{RateLimitStore,GuestThrottle,SessionTransport};
final class InboxQuota implements RateLimitStore {
    public bool $allowed=true;public function consume(array $rules):bool{return $this->allowed;}
}
final class InboxGuest implements GuestEventBackend {
    public function redeem(string $w,string $e,string $token):?array{throw new LogicException('Unexpected');}
    public function read(string $w,string $e,?string $session):?array{throw new LogicException('Unexpected');}
    public function leave(string $w,string $e,string $session):void{throw new LogicException('Unexpected');}
}
final class InboxBackend implements GuestInboxBackend {
    public array $calls=[];public bool $denied=false,$fail=false;public string $result='SUBMITTED';
    public function read(string $w,string $e,?string $session,int $page=0):?array{$this->calls[]=func_get_args();if($this->fail)throw new RuntimeException('private');return $this->denied?null:['canSend'=>$session!==null,'wishes'=>[['body'=>'<script>literal</script>','createdAt'=>1800000000,'secret'=>'private']],'page'=>$page,'hasMore'=>$page<9,'secret'=>'private'];}
    public function submit(string $w,string $e,string $session,string $id,string $kind,string $body):?array{$this->calls[]=func_get_args();if($this->fail)throw new RuntimeException('private');return $this->denied?null:['result'=>$this->result,'secret'=>'private'];}
}
$n=0;function ck(bool $ok):void{global $n;if(!$ok)throw new RuntimeException('Assertion '.($n+1));++$n;}
function send(GuestEventRouter $r,array $s,string $body='',int $now=1000):GuestEventResponse{$f=fopen('php://temp','w+b');fwrite($f,$body);rewind($f);try{return $r->route($s,$f,$now);}finally{fclose($f);}}
$w=str_repeat('a',32);$e=str_repeat('b',32);$session=str_repeat('c',64);$id=str_repeat('d',32);$name='__Host-celebritte_guest_'.$e;$base=['HTTPS'=>'on','HTTP_HOST'=>'celebritte.com','REQUEST_URI'=>"/guest-event-lab/$w/$e/inbox",'REQUEST_METHOD'=>'GET','REMOTE_ADDR'=>'192.0.2.1','HTTP_COOKIE'=>$name.'='.$session];
$q=new InboxQuota();$b=new InboxBackend();$t=new SessionTransport(str_repeat('k',32));$gq=new GuestThrottle($q,str_repeat('q',32));$router=new GuestEventRouter(new InboxGuest(),$gq,null,$t,$b);
$r=send($router,$base);$data=json_decode($r->body(),true);ck($r->status===200&&$data===['canSend'=>true,'wishes'=>[['body'=>'<script>literal</script>','createdAt'=>1800000000]],'page'=>0,'hasMore'=>true,'csrf'=>$t->csrf($name,$session,'guest_inbox_submit',1000)]&&$b->calls===[[$w,$e,$session,0]]&&!str_contains($r->body(),'<script>'));ck(in_array(['Cache-Control','no-store'],$r->headers(),true));
$r=send($router,array_replace($base,['REQUEST_URI'=>$base['REQUEST_URI'].'/page/9','HTTP_COOKIE'=>'']));$page=json_decode($r->body(),true);ck($r->status===200&&$page['page']===9&&!$page['canSend']&&!$page['hasMore']&&$page['csrf']===null&&end($b->calls)===[$w,$e,null,9]);
$text="¡Felicidades!\n<script>literal</script> / 🎉";$json=fn(array $a)=>json_encode($a,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_LINE_TERMINATORS);$body=$json(['requestId'=>$id,'kind'=>'wish','body'=>$text]);$post=array_replace($base,['REQUEST_METHOD'=>'POST','HTTP_ORIGIN'=>'https://celebritte.com','HTTP_SEC_FETCH_SITE'=>'same-origin','CONTENT_TYPE'=>'application/json','CONTENT_LENGTH'=>(string)strlen($body),'HTTP_X_CELEBRITTE_CSRF'=>$data['csrf']]);
$r=send($router,$post,$body);ck($r->status===200&&json_decode($r->body(),true)===['result'=>'SUBMITTED']&&end($b->calls)===[$w,$e,$session,$id,'wish',$text]);
$before=count($b->calls);foreach([[['REQUEST_URI'=>$base['REQUEST_URI'].'/page/10'],404],[['REQUEST_URI'=>$base['REQUEST_URI'].'/page/0'],404],[['REQUEST_URI'=>$base['REQUEST_URI'].'?page=1'],404],[['HTTP_COOKIE'=>$name.'='.$session.'; '.$name.'='.$session],400],[['HTTP_ORIGIN'=>'https://evil.invalid'],403],[['HTTP_SEC_FETCH_SITE'=>'cross-site'],403],[['REQUEST_METHOD'=>'PUT'],405]] as [$override,$expected])ck(send($router,array_replace($base,$override))->status===$expected);
foreach([[['HTTP_COOKIE'=>''],404],[['HTTP_ORIGIN'=>null],403],[['HTTP_X_CELEBRITTE_CSRF'=>$t->csrf($name,$session,'guest_rsvp_update',1000)],403],[['HTTP_X_CELEBRITTE_CSRF'=>$t->csrf('__Host-celebritte_guest_'.str_repeat('e',32),$session,'guest_inbox_submit',1000)],403],[['CONTENT_TYPE'=>'text/plain'],415],[['CONTENT_LENGTH'=>'25001'],413],[['CONTENT_LENGTH'=>'1'],400],[['REQUEST_URI'=>$base['REQUEST_URI'].'/page/1'],405]] as [$override,$expected])ck(send($router,array_replace($post,$override),$body)->status===$expected);
foreach([$json(['requestId'=>$id,'kind'=>'wish','body'=>' ']),$json(['requestId'=>$id,'kind'=>'wish','body'=>str_repeat('x',4001)]),$json(['requestId'=>$id,'kind'=>'wish','body'=>"x\0"]),$json(['requestId'=>$id,'kind'=>'bad','body'=>'x']),$json(['requestId'=>'bad','kind'=>'wish','body'=>'x']),$json(['requestId'=>$id,'kind'=>'wish','body'=>'x','owner'=>'y']),' {"requestId":"'.$id.'","kind":"wish","body":"x"}','{"requestId":"'.$id.'","kind":"wish","body":"x","body":"y"}'] as $bad)ck(send($router,array_replace($post,['CONTENT_LENGTH'=>(string)strlen($bad)]),$bad)->status===400);
ck(send($router,$post,$body,1600)->status===403);ck(count($b->calls)===$before);$q->allowed=false;ck(send($router,$base)->status===429&&send($router,$post,$body)->status===429&&count($b->calls)===$before);$q->allowed=true;
$b->denied=true;ck(send($router,$base)->status===404&&send($router,$post,$body)->status===404);$b->denied=false;foreach(['ALREADY_SUBMITTED'=>200,'CONFLICT'=>409,'LIMIT'=>409,'bad'=>503] as $result=>$expected){$b->result=$result;ck(send($router,$post,$body)->status===$expected);}$b->fail=true;ck(send($router,$base)->status===503);ck(send(new GuestEventRouter(new InboxGuest(),$gq),$base)->status===404);
echo "$n guest inbox router checks passed\n";
