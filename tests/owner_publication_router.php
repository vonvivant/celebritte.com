<?php
declare(strict_types=1);
foreach(['Identity/Credentials','Security/AuthThrottle','Security/OrganizerThrottle','Security/SessionTransport','Publication/Policy','Http/GuestEventRouter','Http/OwnerPublicationRouter'] as $file) require __DIR__.'/../src/'.$file.'.php';
use Celebritte\Http\{OwnerPublicationBackend,OwnerPublicationRouter,GuestEventResponse};
use Celebritte\Publication\Visibility;
use Celebritte\Security\{RateLimitStore,OrganizerThrottle,SessionTransport};
final class OwnerQuota implements RateLimitStore {
    public bool $allowed=true,$fail=false;public array $rules=[];
    public function consume(array $rules):bool{$this->rules[]=$rules;if($this->fail)throw new RuntimeException('private');return $this->allowed;}
}
final class OwnerBackend implements OwnerPublicationBackend {
    public array $calls=[];public bool $deny=false,$fail=false;public string $result='SAVED';
    private function record(array $args):void{$this->calls[]=$args;if($this->fail)throw new RuntimeException('private');}
    public function grants(string $d,string $w,string $e):?array{$this->record(func_get_args());return $this->deny?null:['grants'=>[],'canIssue'=>true,'visibility'=>'PRIVATE'];}
    public function issue(string $d,string $w,string $e,?string $i,int $ttl):?array{$this->record(func_get_args());return $this->deny?null:['id'=>str_repeat('a',32),'token'=>str_repeat('b',64),'expiresAt'=>2000,'internal'=>'hidden'];}
    public function revoke(string $d,string $w,string $e,string $id):bool{$this->record(func_get_args());return !$this->deny;}
    public function load(string $d,string $w,string $e):?array{$this->record(func_get_args());return $this->deny?null:['version'=>'9007199254740993','revisionId'=>str_repeat('a',32),'project'=>'{"title":"<script>literal</script>","map":{}}'];}
    public function save(string $d,string $w,string $e,int $v,string $p):array{$this->record(func_get_args());if($p==='{}')throw new InvalidArgumentException('bad');return ['result'=>$this->result];}
    public function publish(string $d,string $w,string $e,string $r,int $dv,int $pv,Visibility $visibility,bool $index):array{$this->record(func_get_args());return ['result'=>$this->result];}
    public function unpublish(string $d,string $w,string $e,int $pv):array{$this->record(func_get_args());return ['result'=>$this->result];}
}
$n=0;function ck(bool $ok):void{global $n;if(!$ok)throw new RuntimeException('Assertion '.($n+1));++$n;}
function send(OwnerPublicationRouter $r,array $s,string $body='',int $now=1000):GuestEventResponse{$f=fopen('php://temp','w+b');fwrite($f,$body);rewind($f);try{return $r->route($s,$f,$now);}finally{fclose($f);}}
$w=str_repeat('a',32);$e=str_repeat('b',32);$id=str_repeat('c',32);$token=str_repeat('d',64);$digest=hash('sha256',$token,true);$root="/owner-publication-lab/$w/$e";
$base=['HTTPS'=>'on','HTTP_HOST'=>'celebritte.com','REQUEST_URI'=>$root.'/grants','REQUEST_METHOD'=>'GET','REMOTE_ADDR'=>'192.0.2.1','HTTP_COOKIE'=>SessionTransport::SESSION.'='.$token];
$q=new OwnerQuota();$b=new OwnerBackend();$t=new SessionTransport(str_repeat('k',32));$r=new OwnerPublicationRouter($b,$t,new OrganizerThrottle($q,str_repeat('l',32)));
$out=send($r,$base);$g=json_decode($out->body(),true,16,JSON_THROW_ON_ERROR);ck($out->status===200&&$g['canIssue']&&$g['grants']===[]&&$b->calls===[[$digest,$w,$e]]);ck(in_array(['Cache-Control','no-store'],$out->headers(),true));
$out=send($r,array_replace($base,['REQUEST_URI'=>$root.'/draft']));$d=json_decode($out->body(),false,32,JSON_THROW_ON_ERROR);ck($out->status===200&&$d->version==='9007199254740993'&&$d->project->title==='<script>literal</script>'&&$d->project->map instanceof stdClass&&!str_contains($out->body(),'<script>'));
$post=fn(string $op,string $body,string $csrf)=>array_replace($base,['REQUEST_URI'=>$root.'/'.$op,'REQUEST_METHOD'=>'POST','HTTP_ORIGIN'=>'https://celebritte.com','HTTP_SEC_FETCH_SITE'=>'same-origin','CONTENT_TYPE'=>'application/json','CONTENT_LENGTH'=>(string)strlen($body),'HTTP_X_CELEBRITTE_CSRF'=>$csrf]);
$issue='{"invitationId":null,"ttl":3600}';$out=send($r,$post('issue',$issue,$g['csrf']),$issue);ck($out->status===200&&json_decode($out->body(),true)===['id'=>str_repeat('a',32),'token'=>str_repeat('b',64),'expiresAt'=>2000]&&end($b->calls)===[$digest,$w,$e,null,3600]);
$revoke=json_encode(['id'=>$id]);ck(send($r,$post('revoke',$revoke,$g['csrf']),$revoke)->status===200&&end($b->calls)===[$digest,$w,$e,$id]);
$project='{"title":"Example"}';$save=$post('draft',$project,$d->csrf)+['HTTP_X_CELEBRITTE_DRAFT_VERSION'=>'9007199254740993'];ck(send($r,$save,$project)->status===200&&end($b->calls)===[$digest,$w,$e,9007199254740993,$project]);
$pub=json_encode(['revisionId'=>$id,'draftVersion'=>'9007199254740993','policyVersion'=>'8','visibility'=>'PRIVATE','indexOptIn'=>false]);$b->result='PUBLISHED';ck(send($r,$post('publish',$pub,$d->publicationCsrf),$pub)->status===200&&end($b->calls)===[$digest,$w,$e,$id,9007199254740993,8,Visibility::Private,false]);
$unpub='{"policyVersion":"9"}';$b->result='UNPUBLISHED';ck(send($r,$post('unpublish',$unpub,$d->publicationCsrf),$unpub)->status===200&&end($b->calls)===[$digest,$w,$e,9]);
$before=count($b->calls);foreach([[['HTTPS'=>'off'],403],[['HTTP_HOST'=>'evil'],403],[['HTTP_FORWARDED'=>'x'],400],[['HTTP_COOKIE'=>''],403],[['HTTP_COOKIE'=>$base['HTTP_COOKIE'].'; '.$base['HTTP_COOKIE']],403],[['HTTP_SEC_FETCH_SITE'=>'cross-site'],403],[['REQUEST_URI'=>$root.'/grants?x=1'],404],[['REQUEST_METHOD'=>'POST'],405],[['REMOTE_ADDR'=>'bad'],400]] as [$override,$status])ck(send($r,array_replace($base,$override))->status===$status);
foreach([[['HTTP_ORIGIN'=>null],403],[['HTTP_SEC_FETCH_SITE'=>'none'],403],[['HTTP_X_CELEBRITTE_CSRF'=>$d->csrf],403],[['CONTENT_TYPE'=>'text/plain'],415],[['CONTENT_LENGTH'=>'513'],413],[['CONTENT_LENGTH'=>'01'],400],[['CONTENT_LENGTH'=>'1'],400]] as [$override,$status])ck(send($r,array_replace($post('issue',$issue,$g['csrf']),$override),$issue)->status===$status);
foreach(['{"invitationId":null,"ttl":0}','{"invitationId":null,"ttl":1,"ttl":2}','{"invitationId":null,"ttl":"2"}','{"invitationId":"bad","ttl":2}','{"invitationId":null,"ttl":2592001}','{"invitationId":null,"ttl":2,"actor":"x"}'] as $bad)ck(send($r,$post('issue',$bad,$g['csrf']),$bad)->status===400);
foreach([str_replace('"PRIVATE"','"bad"',$pub),str_replace('false','true',$pub),str_replace('"8"','8',$pub)] as $bad)ck(send($r,$post('publish',$bad,$d->publicationCsrf),$bad)->status===400);
ck(send($r,array_replace($save,['HTTP_X_CELEBRITTE_DRAFT_VERSION'=>'01']),$project)->status===400);ck(send($r,$post('issue',$issue,$g['csrf']),$issue,1600)->status===403);ck(count($b->calls)===$before);
$q->allowed=false;ck(send($r,$post('issue',$issue,$g['csrf']),$issue)->status===429&&count($b->calls)===$before);$q->allowed=true;$q->fail=true;ck(send($r,$base)->status===503&&count($b->calls)===$before);$q->fail=false;
$b->deny=true;ck(send($r,$base)->status===404);ck(send($r,$post('issue',$issue,$g['csrf']),$issue)->status===404);ck(send($r,$post('revoke',$revoke,$g['csrf']),$revoke)->status===404);$b->deny=false;
foreach(['CONFLICT'=>409,'LIMIT'=>409,'RIGHT_REQUIRED'=>409,'DENIED'=>404,'unexpected'=>503] as $result=>$status){$b->result=$result;ck(send($r,$post('publish',$pub,$d->publicationCsrf),$pub)->status===$status);}
ck(send($r,$post('draft','{}',$d->csrf)+['HTTP_X_CELEBRITTE_DRAFT_VERSION'=>'0'],'{}')->status===400);$b->fail=true;ck(send($r,$base)->status===503);
echo "$n owner publication router checks passed\n";

require __DIR__.'/../src/Studio/PdoStudioDraftStore.php';
final class RevisionFixture implements \Celebritte\Studio\StudioRevisionBackend {
    public array $calls=[];public string $result='SAVED';
    public function history(string $digest,string $workspace,string $event):?array{$this->calls[]=func_get_args();return ['version'=>'9007199254740993','revisionId'=>str_repeat('a',32),'revisions'=>[]];}
    public function restore(string $digest,string $workspace,string $event,int $version,string $revision):array{$this->calls[]=func_get_args();return ['result'=>$this->result];}
}
$n=0;$b->fail=false;$history=new RevisionFixture();$r=new OwnerPublicationRouter($b,$t,new OrganizerThrottle($q,str_repeat('l',32)),$history);
$historyGet=array_replace($base,['REQUEST_URI'=>$root.'/history']);$response=send($r,$historyGet);$data=json_decode($response->body(),true);
ck($response->status===200&&$data['version']==='9007199254740993'&&$history->calls===[[$digest,$w,$e]]);
$restore=json_encode(['revisionId'=>$id,'draftVersion'=>'9007199254740993']);
ck(send($r,$post('restore',$restore,$data['csrf']),$restore)->status===200&&end($history->calls)===[$digest,$w,$e,9007199254740993,$id]);
$before=count($history->calls);ck(send($r,$post('restore',$restore,$g['csrf']),$restore)->status===403);
ck(send($r,$post('restore',$restore,$d->publicationCsrf),$restore)->status===403);
ck(send($r,array_replace($historyGet,['REQUEST_METHOD'=>'POST']))->status===405);
$bad=json_encode(['revisionId'=>$id,'draftVersion'=>1]);ck(send($r,$post('restore',$bad,$data['csrf']),$bad)->status===400&&count($history->calls)===$before);
$history->result='CONFLICT';ck(send($r,$post('restore',$restore,$data['csrf']),$restore)->status===409);
$history->result='DENIED';ck(send($r,$post('restore',$restore,$data['csrf']),$restore)->status===404);
echo "$n owner Studio history router checks passed\n";

require_once __DIR__.'/../src/Event/GuestInvitationDelivery.php';
final class OwnerMailStore implements \Celebritte\Event\GuestInvitationDeliveryStore,\Celebritte\Event\GuestInvitationMailRecovery{
    public array $recovered=[];public string $recoveryResult='UNCERTAIN';
    public function markUncertain(string $owner,string $workspace,string $event,string $grant,int $reservedAt):string{$this->recovered[]=func_get_args();return $this->recoveryResult;}
    public int $reserves=0;public bool $allowed=true;
    public function reserve(string $owner,string $workspace,string $event,string $grant,string $tokenDigest):?string{$this->reserves++;return $this->allowed?str_repeat('f',32):null;}
    public function eligible(string $owner,string $workspace,string $event,string $grant,string $tokenDigest,string $claim):bool{return true;}
    public function complete(string $workspace,string $event,string $grant,string $claim,string $status):bool{return true;}
    public function history(string $owner,string $workspace,string $event):?array{return [];}
}
final class OwnerMailTransport implements \Celebritte\Event\OrganizerMailTransport{
    public int $sends=0;public function send(string $address,string $subject,string $body):string{++$this->sends;return 'accepted';}
}
$n=0;$b=new OwnerBackend;$q=new OwnerQuota;$ms=new OwnerMailStore;$mt=new OwnerMailTransport;
$mr=new OwnerPublicationRouter($b,$t,new OrganizerThrottle($q,str_repeat('l',32)),delivery:new \Celebritte\Event\GuestInvitationDelivery($ms,$mt,new class implements \Celebritte\Event\InvitationRecipientPolicy{public function permits(string $address):bool{return true;}},new class implements \Celebritte\Event\InvitationConsentGate{public function permitsInvitation(string $workspace,string $event,string $address):bool{return true;}}));
$grants=send($mr,$base);$grantData=json_decode($grants->body(),true);ck($grants->status===200&&$grantData['mailAttempts']===[]&&is_string($grantData['deliveryCsrf']));
$mail=json_encode(['id'=>$id,'token'=>str_repeat('9',64),'address'=>'guest@example.invalid','locale'=>'pt','consent'=>true]);
ck(send($mr,$post('deliver',$mail,$grantData['csrf']),$mail)->status===403&&$ms->reserves===0);
$bad=str_replace('true','false',$mail);ck(send($mr,$post('deliver',$bad,$grantData['deliveryCsrf']),$bad)->status===400&&$ms->reserves===0);
$q->allowed=false;ck(send($mr,$post('deliver',$mail,$grantData['deliveryCsrf']),$mail)->status===429&&$ms->reserves===0);$q->allowed=true;
$response=send($mr,$post('deliver',$mail,$grantData['deliveryCsrf']),$mail);ck($response->status===200&&json_decode($response->body(),true)===['result'=>'SMTP_ACCEPTED']&&$ms->reserves===1&&$mt->sends===1);
ck(array_column(end($q->rules),1)===[6,3,3,3]);
$ms->allowed=false;ck(send($mr,$post('deliver',$mail,$grantData['deliveryCsrf']),$mail)->status===404&&$mt->sends===1);
$recovery=json_encode(['id'=>$id,'reservedAt'=>1800000000]);
ck(is_string($grantData['mailRecoveryCsrf']));
ck(send($mr,$post('recover-mail',$recovery,$grantData['deliveryCsrf']),$recovery)->status===403&&!$ms->recovered);
ck(send($mr,$post('recover-mail',$recovery,$grantData['mailRecoveryCsrf']),$recovery)->status===200&&$ms->recovered===[[$digest,$w,$e,$id,1800000000]]&&$mt->sends===1);
$ms->recoveryResult='CONFLICT';ck(send($mr,$post('recover-mail',$recovery,$grantData['mailRecoveryCsrf']),$recovery)->status===409);
$bad=json_encode(['id'=>$id,'reservedAt'=>'1800000000']);ck(send($mr,$post('recover-mail',$bad,$grantData['mailRecoveryCsrf']),$bad)->status===400&&count($ms->recovered)===2);
echo "$n owner invitation mail router checks passed\n";

require_once __DIR__.'/../src/Publication/PdoPublishedTiming.php';
final class OwnerTimingFixture implements \Celebritte\Publication\OwnerPublishedTimingBackend {
 public array $calls=[];public string $result='SHARED';
 public function view(string $digest,string $workspace,string $event):?array{return ['shareVersion'=>'0','policyVersion'=>'8','revisionId'=>str_repeat('c',32),'current'=>['version'=>'1','fields'=>null],'shared'=>null,'status'=>'NONE','canShare'=>false];}
 public function set(string $digest,string $workspace,string $event,int $policyVersion,?string $revision,int $shareVersion,?int $timingVersion):array{$this->calls[]=func_get_args();return ['result'=>$this->result];}
}
$n=0;$timing=new OwnerTimingFixture;$tr=new OwnerPublicationRouter($b,$t,new OrganizerThrottle($q,str_repeat('l',32)),timing:$timing);
$view=send($tr,array_replace($base,['REQUEST_URI'=>$root.'/timing']));$v=json_decode($view->body(),true);
ck($view->status===200&&$v['shareVersion']==='0'&&is_string($v['csrf'])&&json_decode(send($tr,$base)->body(),true)['timingAvailable']===true);
$payload=json_encode(['policyVersion'=>'8','revisionId'=>$id,'shareVersion'=>'0','timingVersion'=>'1']);
ck(send($tr,$post('timing',$payload,$g['csrf']),$payload)->status===403&&!$timing->calls);
ck(send($tr,$post('timing',$payload,$v['csrf']),$payload)->status===200&&$timing->calls===[[$digest,$w,$e,8,$id,0,1]]);
foreach(['10001',1] as $bad){$raw=json_encode(['policyVersion'=>'8','revisionId'=>$id,'shareVersion'=>'0','timingVersion'=>$bad]);ck(send($tr,$post('timing',$raw,$v['csrf']),$raw)->status===400);}
$timing->result='CONFLICT';ck(send($tr,$post('timing',$payload,$v['csrf']),$payload)->status===409);
$timing->result='WITHDRAWN';$raw=json_encode(['policyVersion'=>'8','revisionId'=>null,'shareVersion'=>'1','timingVersion'=>null]);ck(send($tr,$post('timing',$raw,$v['csrf']),$raw)->status===200&&end($timing->calls)===[$digest,$w,$e,8,null,1,null]);
echo "$n owner main calendar route checks passed\n";
