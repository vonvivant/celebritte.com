<?php
declare(strict_types=1);
foreach (['Identity/Credentials','Security/AuthThrottle','Security/SessionTransport','Security/OrganizerThrottle','Event/OwnerEvents','Event/OrganizerBackend','Http/OrganizerRouter'] as $file) require __DIR__.'/../src/'.$file.'.php';
use Celebritte\Event\{OwnerEventBackend,OrganizerBackend};
use Celebritte\Http\OrganizerRouter;
use Celebritte\Security\{RateLimitStore,SessionTransport,OrganizerThrottle};
final class EventQuota implements RateLimitStore {public bool $allowed=true;public function consume(array $rules):bool{return $this->allowed;}}
final class RouterFixture implements OrganizerBackend,OwnerEventBackend {
    public array $calls=[]; public string $result='CREATED'; public bool $denied=false;
    public function dashboard(string $digest,string $workspaceId,string $eventId):?array{throw new LogicException('Unexpected');}
    public function rsvp(string $digest,string $workspaceId,string $eventId,string $invitationId,int $version,string $status,int $confirmed):string{throw new LogicException('Unexpected');}
    public function listEvents(string $digest,string $workspace):?array{$this->calls[]=func_get_args();return $this->denied?null:[];}
    public function createEvent(string $digest,string $workspace,string $slug,string $title):array{$this->calls[]=func_get_args();return ['result'=>$this->result,'id'=>str_repeat('c',32),'version'=>'1','extra'=>'private'];}
    public function editDraft(string $digest,string $workspace,string $event,string $op,int $version,array $fields):string{$this->calls[]=func_get_args();return $this->result;}
}
$n=0;function ck(bool $ok):void{global $n;if(!$ok)throw new RuntimeException('Assertion '.($n+1));++$n;}
function send(OrganizerRouter $r,array $server,string $body=''): \Celebritte\Http\OrganizerResponse {$f=fopen('php://temp','w+b');fwrite($f,$body);rewind($f);try{return $r->route($server,$f,1000);}finally{fclose($f);}}
$w=str_repeat('a',32);$e=str_repeat('b',32);$token=str_repeat('d',64);$digest=hash('sha256',$token,true);
$backend=new RouterFixture();$quota=new EventQuota();$t=new SessionTransport(str_repeat('k',32));$throttle=new OrganizerThrottle($quota,str_repeat('q',32));
$r=new OrganizerRouter($backend,$t,$throttle,$backend);
$base=['HTTPS'=>'on','HTTP_HOST'=>'celebritte.com','REQUEST_URI'=>"/owner-events/$w",'REQUEST_METHOD'=>'GET','REMOTE_ADDR'=>'127.0.0.1','HTTP_COOKIE'=>SessionTransport::SESSION.'='.$token,'HTTP_SEC_FETCH_SITE'=>'same-origin'];
$get=send($r,$base);$data=json_decode($get->body(),true,8,JSON_THROW_ON_ERROR);$csrf=$data['eventCsrf'];
ck($get->status===200&&$data['events']===[]&&$backend->calls===[[$digest,$w]]);
ck(send(new OrganizerRouter($backend,$t,$throttle),$base)->status===404);
ck(send($r,array_replace($base,['REQUEST_METHOD'=>'PUT']))->status===405);
ck(send($r,array_replace($base,['REQUEST_URI'=>"/owner-events/$w/$e"]))->status===405);
function post(OrganizerRouter $r,array $base,array|string $fields,string $suffix='',array $override=[]):\Celebritte\Http\OrganizerResponse{
    $body=is_array($fields)?http_build_query($fields):$fields;
    return send($r,array_replace($base,['REQUEST_URI'=>$base['REQUEST_URI'].$suffix,'REQUEST_METHOD'=>'POST','HTTP_ORIGIN'=>'https://celebritte.com','CONTENT_TYPE'=>'application/x-www-form-urlencoded','CONTENT_LENGTH'=>(string)strlen($body)],$override),$body);
}
$create=['csrf'=>$csrf,'op'=>'create','version'=>'0','slug'=>'mi-fiesta','title'=>'Fiesta'];
$res=post($r,$base,$create);ck($res->status===200&&json_decode($res->body(),true)===['result'=>'CREATED','id'=>str_repeat('c',32),'version'=>'1']);
ck(end($backend->calls)===[$digest,$w,'mi-fiesta','Fiesta']);
$update=array_replace($create,['op'=>'update','version'=>'9007199254740993']);$backend->result='UPDATED';
ck(post($r,$base,$update,'/'.$e)->status===200&&end($backend->calls)===[$digest,$w,$e,'update',9007199254740993,['slug'=>'mi-fiesta','title'=>'Fiesta']]);
$archive=['csrf'=>$csrf,'op'=>'archive','version'=>'1'];$backend->result='ARCHIVED';ck(post($r,$base,$archive,'/'.$e)->status===200&&end($backend->calls)[5]===[]);
$restore=['csrf'=>$csrf,'op'=>'restore','version'=>'2'];$backend->result='RESTORED';
ck(post($r,$base,$restore,'/'.$e)->status===200&&end($backend->calls)===[$digest,$w,$e,'restore',2,[]]);
ck(post($r,$base,$restore+['title'=>'x'],'/'.$e)->status===400);
ck(post($r,$base,$restore)->status===400);
$before=count($backend->calls);
foreach ([$create+['visibility'=>'PUBLIC'],$create+['actorId'=>$e],array_replace($create,['slug'=>'bad/path']),array_replace($create,['version'=>'1']),array_replace($create,['op'=>'publish']),http_build_query($create).'&title=duplicate'] as $bad)ck(post($r,$base,$bad)->status===400);
ck(post($r,$base,$archive+['title'=>'x'],'/'.$e)->status===400);
ck(post($r,$base,array_replace($update,['version'=>'999999999999999999']),'/'.$e)->status===400);
ck(post($r,$base,$create,'/'.$e)->status===400);
ck(post($r,$base,array_replace($create,['csrf'=>$t->csrf(SessionTransport::SESSION,$token,'organizer_content_update',1000)]))->status===403);
ck(post($r,$base,$create,'',['HTTP_ORIGIN'=>'https://evil.invalid'])->status===403);
ck(post($r,$base,$create,'',['CONTENT_LENGTH'=>'4097'])->status===413);
ck(count($backend->calls)===$before);
$quota->allowed=false;ck(post($r,$base,$create)->status===429&&count($backend->calls)===$before);$quota->allowed=true;
foreach (['DENIED'=>404,'CONFLICT'=>409,'LIMIT'=>409,'invalid'=>503] as $result=>$status){$backend->result=$result;ck(post($r,$base,$create)->status===$status);}
$backend->denied=true;ck(send($r,$base)->status===404);
echo "$n owner event router checks passed\n";
