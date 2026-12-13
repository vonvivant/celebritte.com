<?php
declare(strict_types=1);
foreach (['Identity/Credentials','Security/AuthThrottle','Security/SessionTransport','Security/OrganizerThrottle','Event/OrganizerBackend','Event/EventSchedule','Event/RsvpSummary','Event/OrganizerRsvpCsv','Event/Wishlist','Event/OrganizerWishlistCsv','Sharing/OrganizerCalendar','Http/OrganizerRouter'] as $file) require __DIR__.'/../src/'.$file.'.php';
use Celebritte\Event\OrganizerBackend;
use Celebritte\Http\OrganizerRouter;
use Celebritte\Identity\Credentials;
use Celebritte\Security\{OrganizerThrottle,RateLimitStore,SessionTransport};

final class FixtureQuota implements RateLimitStore
{
    public array $rules=[];
    public bool $allow=true;
    public bool $fail=false;
    public function consume(array $rules): bool { $this->rules[]=$rules; if ($this->fail) throw new RuntimeException('quota unavailable'); return $this->allow; }
}
final class FixtureOrganizer implements OrganizerBackend
{
    public array $calls=[];
    public ?array $snapshot=['rsvp'=>['confirmed'=>2],'inbox'=>['items'=>[['body'=>'<script>private</script>']]]];
    public string $result='UPDATED';
    public bool $fail=false;
    public function dashboard(string $digest,string $workspaceId,string $eventId): ?array { $this->calls[]=[$digest,$workspaceId,$eventId]; if ($this->fail) throw new InvalidArgumentException('stored data invalid'); return $this->snapshot; }
    public function rsvp(string $digest,string $workspaceId,string $eventId,string $invitationId,int $version,string $status,int $confirmed): string { $this->calls[]=func_get_args(); return $this->result; }
}
$n=0;
function check(bool $ok): void { global $n; if (!$ok) throw new RuntimeException('Assertion failed'); ++$n; }
$w=str_repeat('b',32); $e=str_repeat('c',32); $i=str_repeat('d',32); $token=str_repeat('a',64); $digest=Credentials::tokenDigest($token); $now=1000;
$backend=new FixtureOrganizer(); $quota=new FixtureQuota(); $transport=new SessionTransport(str_repeat('k',32));
$router=new OrganizerRouter($backend,$transport,new OrganizerThrottle($quota,str_repeat('q',32)));
$base=['HTTPS'=>'on','HTTP_HOST'=>'celebritte.com','REQUEST_URI'=>"/organizer/$w/$e",'REQUEST_METHOD'=>'GET','REMOTE_ADDR'=>'127.0.0.1','HTTP_COOKIE'=>SessionTransport::SESSION.'='.$token,'HTTP_SEC_FETCH_SITE'=>'same-origin'];
function send(OrganizerRouter $r,array $s,string $body='',int $now=1000): \Celebritte\Http\OrganizerResponse { $f=fopen('php://temp','w+b'); fwrite($f,$body); rewind($f); try { return $r->route($s,$f,$now); } finally { fclose($f); } }
$r=send($router,$base); $payload=json_decode($r->body(),true,512,JSON_THROW_ON_ERROR); $csrf=$payload['csrf'];
check($r->status===200 && $payload['dashboard']===$backend->snapshot);
check(!str_contains($r->body(),'<script>') && !str_contains($r->body(),$token));
check(in_array(['Cache-Control','no-store'],$r->headers(),true) && in_array(['Content-Length',(string)strlen($r->body())],$r->headers(),true));
check($backend->calls===[[$digest,$w,$e]]);
check(count($quota->rules[0])===3 && $quota->rules[0][1][1]===60 && !str_contains(serialize($quota->rules),$token));
$body=http_build_query(['csrf'=>$csrf,'version'=>'9007199254740993','status'=>'confirmed','confirmed'=>'2']);
$post=array_replace($base,['REQUEST_URI'=>"/organizer/$w/$e/rsvp/$i",'REQUEST_METHOD'=>'POST','HTTP_ORIGIN'=>'https://celebritte.com','CONTENT_TYPE'=>'application/x-www-form-urlencoded','CONTENT_LENGTH'=>(string)strlen($body)]);
$r=send($router,$post,$body); check($r->status===200 && json_decode($r->body(),true)===['result'=>'UPDATED']);
check(end($backend->calls)===[$digest,$w,$e,$i,9007199254740993,'confirmed',2]);
check($quota->rules[1][1][1]===20 && $quota->rules[0][0]===$quota->rules[1][0]);
foreach (['UNCHANGED'=>200,'DENIED'=>404,'CONFLICT'=>409,'INVALID_CAPACITY'=>400,'unexpected'=>503] as $result=>$status) { $backend->result=$result; check(send($router,$post,$body)->status===$status); }
$backend->snapshot=null; check(send($router,$base)->status===404);
$backend->fail=true; check(send($router,$base)->status===503); $backend->fail=false;
$before=count($backend->calls);
foreach ([['HTTPS'=>'off',403],['HTTP_HOST'=>'evil.example',403],['HTTP_X_FORWARDED_PROTO'=>'https',400],['REQUEST_URI'=>"/organizer/$w/$e?x=1",404],['REQUEST_METHOD'=>'PUT',405],['REMOTE_ADDR'=>'bad',400],['HTTP_COOKIE'=>'',403],['HTTP_COOKIE'=>$base['HTTP_COOKIE'].'; '.$base['HTTP_COOKIE'],403],['HTTP_SEC_FETCH_SITE'=>'cross-site',403],['HTTP_ORIGIN'=>'https://evil.example',403]] as $case) { $status=array_pop($case); check(send($router,array_replace($base,$case))->status===$status); }
check(send($router,$base,'x')->status===400);
foreach ([['HTTP_ORIGIN'=>'https://evil.example',403],['CONTENT_TYPE'=>'application/json',415],['CONTENT_LENGTH'=>'2049',413],['CONTENT_LENGTH'=>'01',400],['CONTENT_LENGTH'=>'1',400],['REQUEST_METHOD'=>'GET',405]] as $case) { $status=array_pop($case); check(send($router,array_replace($post,$case),$body)->status===$status); }
$missing=$post; unset($missing['CONTENT_LENGTH']); check(send($router,$missing,$body)->status===411);
$missing=$post; unset($missing['HTTP_ORIGIN']); check(send($router,$missing,$body)->status===403);
foreach ([$body.'&version=1',$body.'&actorId='.$i,str_replace('version=9007199254740993','version=01',$body),str_replace('confirmed=2','confirmed=1000001',$body),str_replace('confirmed=2','confirmed=0',$body),str_replace('confirmed=2','confirmed=%zz',$body)] as $invalid) check(send($router,array_replace($post,['CONTENT_LENGTH'=>(string)strlen($invalid)]),$invalid)->status===400);
check(send($router,$post,$body,1600)->status===403);
$logoutBody=http_build_query(['csrf'=>$transport->csrf(SessionTransport::SESSION,$token,'logout',$now),'version'=>'1','status'=>'pending','confirmed'=>'0']);
check(send($router,array_replace($post,['CONTENT_LENGTH'=>(string)strlen($logoutBody)]),$logoutBody)->status===403);
check(count($backend->calls)===$before);
$quota->allow=false; check(send($router,$base)->status===429 && count($backend->calls)===$before);
$quota->fail=true; check(send($router,$base)->status===503 && count($backend->calls)===$before);
$quota->allow=true;$quota->fail=false;$backend->snapshot=['schedule'=>['items'=>[['id'=>$i,'title'=>'Actividad privada','start'=>'2027-01-01T18:00:00Z','end'=>'2027-01-01T19:00:00Z','visibility'=>'private']]],'inbox'=>['items'=>[['body'=>'not-for-export']]]];
$calendar=array_replace($base,['REQUEST_URI'=>$base['REQUEST_URI'].'/calendar.ics']);
$r=send($router,$calendar);check($r->status===200 && str_contains($r->body(),'SUMMARY:Actividad privada') && !str_contains($r->body(),'not-for-export'));
check(in_array(['Content-Type','text/calendar; charset=UTF-8'],$r->headers(),true)&&in_array(['Content-Disposition','attachment; filename="celebritte-cronograma.ics"'],$r->headers(),true)&&in_array(['Cache-Control','no-store'],$r->headers(),true));
check(end($backend->calls)===[$digest,$w,$e]&&!str_contains($r->body(),$token));
$before=count($backend->calls);
foreach ([['REQUEST_METHOD'=>'POST',405],['HTTP_COOKIE'=>'',403],['HTTP_SEC_FETCH_SITE'=>'cross-site',403],['REQUEST_URI'=>$calendar['REQUEST_URI'].'?x=1',404],['REQUEST_URI'=>$calendar['REQUEST_URI'].'/extra',404],['HTTP_ORIGIN'=>'https://evil.example',403]] as $case) {$status=array_pop($case);check(send($router,array_replace($calendar,$case))->status===$status);}
check(send($router,$calendar,'x')->status===400 && count($backend->calls)===$before);
$quota->allow=false;check(send($router,$calendar)->status===429 && count($backend->calls)===$before);$quota->allow=true;
$backend->snapshot=null;check(send($router,$calendar)->status===404);
$backend->snapshot=['schedule'=>['items'=>[]]];check(send($router,$calendar)->status===404);
$backend->snapshot=['schedule'=>['items'=>[['id'=>$i]]]];$r=send($router,$calendar);check($r->status===503 && $r->body()===''&&!in_array(['Content-Disposition','attachment; filename="celebritte-cronograma.ics"'],$r->headers(),true));
$export=array_replace($base,['REQUEST_URI'=>$base['REQUEST_URI'].'/rsvp.csv']);
$backend->snapshot=['invitations'=>[['id'=>$i,'status'=>'confirmed','capacity'=>4,'confirmed'=>2,'email'=>'private@example.invalid']]];
$r=send($router,$export);
check($r->status===200 && str_contains($r->body(),'id:'.$i.',confirmed,4,2,2,0')&&!str_contains($r->body(),'private'));
check(in_array(['Content-Type','text/csv; charset=UTF-8'],$r->headers(),true)&&in_array(['Content-Disposition','attachment; filename="celebritte-rsvp.csv"'],$r->headers(),true)&&in_array(['Cache-Control','no-store'],$r->headers(),true));
check(end($backend->calls)===[$digest,$w,$e]&&!str_contains($r->body(),$token));
$before=count($backend->calls);
foreach ([['REQUEST_METHOD'=>'POST',405],['HTTP_COOKIE'=>'',403],['HTTP_SEC_FETCH_SITE'=>'cross-site',403],['REQUEST_URI'=>$export['REQUEST_URI'].'?x=1',404],['HTTP_ORIGIN'=>'https://evil.example',403]] as $case) {$status=array_pop($case);check(send($router,array_replace($export,$case))->status===$status);}
check(send($router,$export,'x')->status===400 && count($backend->calls)===$before);
$quota->allow=false;check(send($router,$export)->status===429 && count($backend->calls)===$before);$quota->allow=true;
$backend->snapshot=null;check(send($router,$export)->status===404);
$backend->snapshot=['invitations'=>[]];check(send($router,$export)->status===200);
$backend->snapshot=['invitations'=>[['id'=>$i]]];$r=send($router,$export);check($r->status===503 && $r->body()===''&&!in_array(['Content-Disposition','attachment; filename="celebritte-rsvp.csv"'],$r->headers(),true));
$wish=array_replace($base,['REQUEST_URI'=>$base['REQUEST_URI'].'/wishlist.csv']);
$backend->snapshot=['wishlist'=>[['id'=>$i,'title'=>'=1+1','description'=>'Regalo privado','quantity'=>1,'priority'=>3,'status'=>'desired','visibility'=>'private','link'=>'https://example.invalid/?secret=1']]];
$r=send($router,$wish);check($r->status===200&&str_contains($r->body(),'text:=1+1')&&!str_contains($r->body(),'secret=1'));
check(in_array(['Content-Disposition','attachment; filename="celebritte-wishlist.csv"'],$r->headers(),true)&&in_array(['Cache-Control','no-store'],$r->headers(),true));
$before=count($backend->calls);
foreach ([['REQUEST_METHOD'=>'POST',405],['HTTP_COOKIE'=>'',403],['HTTP_SEC_FETCH_SITE'=>'cross-site',403],['REQUEST_URI'=>$wish['REQUEST_URI'].'?x=1',404]] as $case) {$status=array_pop($case);check(send($router,array_replace($wish,$case))->status===$status);}
check(send($router,$wish,'x')->status===400&&count($backend->calls)===$before);
$quota->allow=false;check(send($router,$wish)->status===429&&count($backend->calls)===$before);$quota->allow=true;
$backend->snapshot=null;check(send($router,$wish)->status===404);
$backend->snapshot=['wishlist'=>[]];check(send($router,$wish)->status===200);
$backend->snapshot=['wishlist'=>[['id'=>$i]]];$r=send($router,$wish);check($r->status===503&&$r->body()===''&&!in_array(['Content-Disposition','attachment; filename="celebritte-wishlist.csv"'],$r->headers(),true));
echo "$n organizer router checks passed\n";
