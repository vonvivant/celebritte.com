<?php
declare(strict_types=1);
foreach (['Identity/Credentials','Security/AuthThrottle','Security/SessionTransport','Security/OrganizerThrottle','Event/OrganizerBackend','Event/RememberPlanner','Event/EventTiming','Http/OrganizerRouter'] as $file) require __DIR__.'/../src/'.$file.'.php';
use Celebritte\Event\OrganizerBackend;
use Celebritte\Http\OrganizerRouter;
use Celebritte\Security\{OrganizerThrottle,RateLimitStore,SessionTransport};
final class PreviewQuota implements RateLimitStore {
    public bool $allow=true;
    public function consume(array $rules):bool{return $this->allow;}
}
final class PreviewBackend implements OrganizerBackend {
    public int $reads=0;
    public bool $deny=false;
    public bool $fail=false;
    public ?array $timing=null;
    public function dashboard(string $digest,string $workspaceId,string $eventId):?array {
        ++$this->reads;
        if($this->fail)throw new RuntimeException('private error');
        if($this->deny||$workspaceId!==str_repeat('b',32)||$eventId!==str_repeat('c',32))return null;
        return ['schedule'=>['items'=>[['id'=>str_repeat('d',32),'start'=>'2027-04-01T18:00:00Z','title'=>'Private title']]],'inbox'=>['secret']]+($this->timing===null?[]:['eventTiming'=>$this->timing]);
    }
    public function rsvp(string $digest,string $workspaceId,string $eventId,string $invitationId,int $version,string $status,int $confirmed):string{throw new LogicException('preview must not write');}
}
$n=0;function check(bool $ok):void{global $n;if(!$ok)throw new RuntimeException('check '.($n+1));++$n;}
$backend=new PreviewBackend();$quota=new PreviewQuota();$transport=new SessionTransport(str_repeat('k',32));$throttle=new OrganizerThrottle($quota,str_repeat('q',32));
$r=new OrganizerRouter($backend,$transport,$throttle,null,true);$off=new OrganizerRouter($backend,$transport,$throttle);
$w=str_repeat('b',32);$e=str_repeat('c',32);$token=str_repeat('a',64);$now=1000;
$base=['HTTPS'=>'on','HTTP_HOST'=>'celebritte.com','REQUEST_URI'=>"/organizer/$w/$e",'REQUEST_METHOD'=>'GET','REMOTE_ADDR'=>'127.0.0.1','HTTP_COOKIE'=>SessionTransport::SESSION.'='.$token,'HTTP_SEC_FETCH_SITE'=>'same-origin'];
function send(OrganizerRouter $r,array $s,string $body='',int $now=1000):\Celebritte\Http\OrganizerResponse{$f=fopen('php://temp','w+b');fwrite($f,$body);rewind($f);try{return $r->route($s,$f,$now);}finally{fclose($f);}}
$get=send($r,$base);$data=json_decode($get->body(),true);check($get->status===200&&isset($data['rememberCsrf']));
check(!isset(json_decode(send($off,$base)->body(),true)['rememberCsrf']));
$post=array_replace($base,['REQUEST_URI'=>$base['REQUEST_URI'].'/remember-preview','REQUEST_METHOD'=>'POST','HTTP_ORIGIN'=>'https://celebritte.com','CONTENT_TYPE'=>'application/x-www-form-urlencoded']);
$common=['csrf'=>$data['rememberCsrf'],'mode'=>'absolute','zone'=>'America/Argentina/Buenos_Aires','fold'=>'reject','quietStart'=>'','quietEnd'=>''];
$abs=$common+['local'=>'2027-04-01T15:00:00','frequency'=>'daily','interval'=>'1','count'=>'2'];
$rel=array_replace($common,['mode'=>'relative'])+['anchorId'=>str_repeat('d',32),'offset'=>'-1','unit'=>'days'];
function submit(OrganizerRouter $r,array $s,array $f,int $now=1000):\Celebritte\Http\OrganizerResponse{$b=http_build_query($f);return send($r,array_replace($s,['CONTENT_LENGTH'=>(string)strlen($b)]),$b,$now);}
$out=submit($r,$post,$abs);$v=json_decode($out->body(),true);
check($out->status===200&&$v['previewOnly']===true&&count($v['occurrences'])===2);
check($v['occurrences'][0]['utc']==='2027-04-01T18:00:00Z'&&$v['occurrences'][1]['utc']==='2027-04-02T18:00:00Z');
check(!str_contains($out->body(),'Private title')&&!str_contains($out->body(),'secret')&&in_array(['Cache-Control','no-store'],$out->headers(),true));
$out=submit($r,$post,$rel);check($out->status===200&&json_decode($out->body(),true)['occurrences'][0]['utc']==='2027-03-31T18:00:00Z');
$out=submit($r,$post,array_replace($abs,['quietStart'=>'14:00','quietEnd'=>'16:00']));check(json_decode($out->body(),true)['occurrences'][0]['status']==='quiet-hours');
check(submit($off,$post,$abs)->status===404);
check(submit($r,array_replace($post,['REQUEST_METHOD'=>'GET']),$abs)->status===405);
$before=$backend->reads;
check(submit($r,array_replace($post,['HTTP_COOKIE'=>'']),$abs)->status===403);
check(submit($r,array_replace($post,['HTTP_ORIGIN'=>'https://evil.invalid']),$abs)->status===403);
check(submit($r,$post,array_replace($abs,['csrf'=>$data['csrf']]))->status===403);
check(submit($r,$post,$abs,1600)->status===403);
check(submit($r,$post,$abs+['recipient'=>'anything'])->status===400);
check(submit($r,$post,$abs+['anchorId'=>str_repeat('d',32)])->status===400);
$quota->allow=false;check(submit($r,$post,$abs)->status===429);$quota->allow=true;
check($backend->reads===$before);
check(submit($r,$post,array_replace($rel,['anchorId'=>str_repeat('f',32)]))->status===404);
check(submit($r,array_replace($post,['REQUEST_URI'=>"/organizer/$w/".str_repeat('f',32).'/remember-preview']),$abs)->status===404);
foreach ([['count'=>'367'],['interval'=>'0'],['local'=>'2027-02-30T15:00:00'],['zone'=>'-03:00'],['quietStart'=>'15:00'],['fold'=>'invalid']] as $x)check(submit($r,$post,array_replace($abs,$x))->status===400);
$main=array_replace($rel,['anchorId'=>'event']);
check(submit($r,$post,$main)->status===404);
$backend->timing=['version'=>'1','fields'=>['start'=>'2027-06-15T21:30:00Z','end'=>'2027-06-16T01:00:00Z','zone'=>$common['zone']]];
$out=submit($r,$post,$main);check($out->status===200&&json_decode($out->body(),true)['occurrences'][0]['utc']==='2027-06-14T21:30:00Z');
check(submit($r,$post,array_replace($main,['zone'=>'UTC']))->status===400);
$backend->timing=['version'=>'2','fields'=>null];check(submit($r,$post,$main)->status===404);
$backend->deny=true;check(submit($r,$post,$abs)->status===404);$backend->deny=false;
$backend->fail=true;$out=submit($r,$post,$abs);check($out->status===503&&$out->body()==='');
echo "$n Remember preview router checks passed\n";
