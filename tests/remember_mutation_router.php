<?php
declare(strict_types=1);
foreach (['Identity/Credentials','Security/AuthThrottle','Security/SessionTransport','Security/OrganizerThrottle','Event/OwnerEvents','Event/OrganizerBackend','Event/RememberPlanner','Event/EventTiming','Event/RememberRule','Event/PdoRememberConsent','Event/PdoOrganizerContentWriter','Sharing/OrganizerCalendar','Http/OrganizerRouter'] as $file) require __DIR__.'/../src/'.$file.'.php';
use Celebritte\Event\{OrganizerBackend,OrganizerContentBackend,RememberRule,EventTiming};
use Celebritte\Http\OrganizerRouter;
use Celebritte\Security\{OrganizerThrottle,RateLimitStore,SessionTransport};
final class PlanningQuota implements RateLimitStore{
    public bool $allow=true;
    public function consume(array $rules):bool{return $this->allow;}
}
final class PlanningBackend implements OrganizerBackend,OrganizerContentBackend{
    public array $calls=[];public string $result='CREATED';public bool $denied=false;
    public array $timing=['version'=>'0','fields'=>null];
    public function dashboard(string $digest,string $workspaceId,string $eventId):?array{
        if($this->denied||$workspaceId!==str_repeat('b',32)||$eventId!==str_repeat('c',32))return null;
        return ['eventTiming'=>$this->timing,'eventTitle'=>'Fiesta privada','schedule'=>['items'=>[]],'rememberRules'=>[]];
    }
    public function rsvp(string $digest,string $workspaceId,string $eventId,string $invitationId,int $version,string $status,int $confirmed):string{throw new LogicException('Unexpected RSVP');}
    public function editContent(string $digest,string $workspaceId,string $eventId,string $id,string $kind,string $operation,int $version,array $fields):string{
        $this->calls[]=func_get_args();
        if($this->denied||$workspaceId!==str_repeat('b',32)||$eventId!==str_repeat('c',32))return 'DENIED';
        if($kind==='event-timing'&&in_array($this->result,['CREATED','UPDATED'],true))$this->timing=EventTiming::projection($fields,$version+1);
        return $this->result;
    }
}
$n=0;function ck(bool $ok):void{global $n;if(!$ok)throw new RuntimeException('Assertion '.($n+1));++$n;}
$w=str_repeat('b',32);$e=str_repeat('c',32);$id=str_repeat('d',32);$token=str_repeat('a',64);
$backend=new PlanningBackend();$q=new PlanningQuota();$transport=new SessionTransport(str_repeat('k',32));$r=new OrganizerRouter($backend,$transport,new OrganizerThrottle($q,str_repeat('q',32)),null,true);
$base=['HTTPS'=>'on','HTTP_HOST'=>'celebritte.com','REQUEST_URI'=>"/organizer/$w/$e",'REQUEST_METHOD'=>'GET','REMOTE_ADDR'=>'127.0.0.1','HTTP_COOKIE'=>SessionTransport::SESSION.'='.$token,'HTTP_SEC_FETCH_SITE'=>'same-origin'];
function send(OrganizerRouter $r,array $s,string $body=''):\Celebritte\Http\OrganizerResponse{$f=fopen('php://temp','w+b');fwrite($f,$body);rewind($f);try{return $r->route($s,$f,1000);}finally{fclose($f);}}
$dashboard=json_decode(send($r,$base)->body(),true,8,JSON_THROW_ON_ERROR);
$csrf=$dashboard['contentCsrf'];
$timingPost=array_replace($base,['REQUEST_URI'=>$base['REQUEST_URI'].'/event-timing/'.$e,'REQUEST_METHOD'=>'POST','HTTP_ORIGIN'=>'https://celebritte.com','CONTENT_TYPE'=>'application/x-www-form-urlencoded']);
$rulePost=array_replace($timingPost,['REQUEST_URI'=>$base['REQUEST_URI'].'/remember-rule/'.$id]);
function submit(OrganizerRouter $r,array $s,array $f):\Celebritte\Http\OrganizerResponse{$b=http_build_query($f);return send($r,array_replace($s,['CONTENT_LENGTH'=>(string)strlen($b)]),$b);}
$f=['start'=>'2027-06-15T21:30:00Z','end'=>'2027-06-16T01:00:00Z','zone'=>'America/Argentina/Buenos_Aires'];$create=['csrf'=>$csrf,'op'=>'create','version'=>'0']+$f;
$cal=array_replace($base,['REQUEST_URI'=>$base['REQUEST_URI'].'/event-calendar.ics']);
ck(send($r,$cal)->status===404);
$out=submit($r,$timingPost,$create);ck($out->status===200&&json_decode($out->body(),true)===['result'=>'CREATED']);
ck($backend->calls[0][1]===$w&&$backend->calls[0][2]===$e&&$backend->calls[0][3]===$e&&$backend->calls[0][4]==='event-timing'&&$backend->calls[0][6]===0&&$backend->calls[0][7]===$f);
$out=send($r,$cal);ck($out->status===200&&str_contains($out->body(),"SUMMARY:Fiesta privada\r\n")&&str_contains($out->body(),"SEQUENCE:1\r\n"));
ck(in_array(['Content-Disposition','attachment; filename="celebritte-evento.ics"'],$out->headers(),true)&&in_array(['Cache-Control','no-store'],$out->headers(),true));
$before=count($backend->calls);
foreach ([['end'=>$f['start']],['start'=>'bad'],['zone'=>'bad'],['recipient'=>'foo'],['op'=>'delete'],['version'=>'1'],['csrf'=>$dashboard['rememberCsrf']]] as $bad)ck(submit($r,$timingPost,array_replace($create,$bad))->status===($bad===['csrf'=>$dashboard['rememberCsrf']]?403:400));
ck(submit($r,array_replace($timingPost,['REQUEST_URI'=>$base['REQUEST_URI'].'/event-timing/'.$id]),$create)->status===404);
ck(count($backend->calls)===$before);
$rule=array_replace(array_fill_keys(array_keys(RememberRule::FIELDS),''),['label'=>'Aviso privado','mode'=>'relative','zone'=>$f['zone'],'fold'=>'reject','anchorId'=>'event','offset'=>'-90','unit'=>'days']);
$ruleCreate=['csrf'=>$csrf,'op'=>'create','version'=>'0']+$rule;
ck(submit($r,$rulePost,$ruleCreate)->status===200);
ck(end($backend->calls)[3]===$id&&end($backend->calls)[4]==='remember-rule'&&end($backend->calls)[7]===$rule);
$before=count($backend->calls);
foreach ([['label'=>''],['mode'=>'bad'],['anchorId'=>'wrong'],['local'=>'2027-01-01T00:00:00'],['recipient'=>'foo'],['version'=>'1001'],['csrf'=>$dashboard['csrf']]] as $bad)ck(submit($r,$rulePost,array_replace($ruleCreate,$bad))->status===($bad===['csrf'=>$dashboard['csrf']]?403:400));
$q->allow=false;ck(submit($r,$rulePost,$ruleCreate)->status===429);$q->allow=true;
ck(count($backend->calls)===$before);
$backend->result='UPDATED';ck(submit($r,$rulePost,array_replace($ruleCreate,['op'=>'update','version'=>'1']))->status===200);
$backend->result='DELETED';ck(submit($r,$rulePost,['csrf'=>$csrf,'op'=>'delete','version'=>'2'])->status===200);ck(end($backend->calls)[7]===[]);
$backend->result='CONFLICT';ck(submit($r,$rulePost,$ruleCreate)->status===409);
$backend->denied=true;ck(submit($r,$rulePost,$ruleCreate)->status===404);ck(send($r,$cal)->status===404);$backend->denied=false;
$backend->result='UPDATED';ck(submit($r,$timingPost,['csrf'=>$csrf,'op'=>'update','version'=>'1','start'=>'','end'=>'','zone'=>''])->status===200);ck(send($r,$cal)->status===404);
ck(send($r,array_replace($cal,['HTTP_COOKIE'=>'']))->status===403);
ck(send($r,array_replace($cal,['REQUEST_METHOD'=>'POST']))->status===405);
ck(send($r,array_replace($cal,['REQUEST_URI'=>$cal['REQUEST_URI'].'?x=1']))->status===404);
$consentPost=array_replace($timingPost,['REQUEST_URI'=>$base['REQUEST_URI'].'/remember-email/'.$e]);
$consent=['csrf'=>$csrf,'op'=>'create','version'=>'0','enabled'=>'1'];
$backend->result='CREATED';ck(submit($r,$consentPost,$consent)->status===200);
ck(end($backend->calls)[4]==='remember-email'&&end($backend->calls)[7]===['enabled'=>true]);
$before=count($backend->calls);
foreach ([['enabled'=>'true'],['enabled'=>'2'],['address'=>'someone@example.invalid'],['op'=>'delete'],['csrf'=>$dashboard['rememberCsrf']]] as $bad)ck(submit($r,$consentPost,array_replace($consent,$bad))->status===($bad===['csrf'=>$dashboard['rememberCsrf']]?403:400));
ck(submit($r,array_replace($consentPost,['REQUEST_URI'=>$base['REQUEST_URI'].'/remember-email/'.$id]),$consent)->status===404);
ck(count($backend->calls)===$before);
$backend->result='UPDATED';ck(submit($r,$consentPost,array_replace($consent,['op'=>'update','version'=>'1','enabled'=>'0']))->status===200);
ck(end($backend->calls)[7]===['enabled'=>false]);
echo "$n private planning mutation and calendar router checks passed\n";
