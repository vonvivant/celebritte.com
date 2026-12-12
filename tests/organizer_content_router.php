<?php
declare(strict_types=1);
foreach (['Identity/Credentials','Security/AuthThrottle','Security/SessionTransport','Security/OrganizerThrottle','Event/GoalProgress','Event/OrganizerMoneyGoals','Event/EventSchedule','Event/Wishlist','Event/OrganizerSettings','Event/OrganizerOutboxWorker','Event/PdoOrganizerNotificationConsent','Event/PdoOrganizerContentWriter','Event/OrganizerBackend','Http/OrganizerRouter'] as $file) require __DIR__.'/../src/'.$file.'.php';
use Celebritte\Event\{OrganizerBackend,OrganizerContentBackend};
use Celebritte\Http\OrganizerRouter;
use Celebritte\Identity\Credentials;
use Celebritte\Security\{OrganizerThrottle,RateLimitStore,SessionTransport};
final class ContentQuota implements RateLimitStore
{
    public bool $allowed=true;
    public function consume(array $rules): bool { return $this->allowed; }
}
final class ContentFixture implements OrganizerBackend, OrganizerContentBackend
{
    public array $calls=[];
    public string $result='CREATED';
    public bool $fail=false;
    public function dashboard(string $digest,string $workspaceId,string $eventId): ?array { return ['fixture'=>true]; }
    public function rsvp(string $digest,string $workspaceId,string $eventId,string $invitationId,int $version,string $status,int $confirmed): string { throw new LogicException('Not expected'); }
    public function editContent(string $digest,string $workspaceId,string $eventId,string $id,string $kind,string $operation,int $version,array $fields): string { $this->calls[]=func_get_args(); if ($this->fail) throw new InvalidArgumentException('private details'); return $this->result; }
}
$n=0;
function check(bool $ok): void { global $n; if (!$ok) throw new RuntimeException('Assertion failed'); ++$n; }
function send(OrganizerRouter $r,array $s,string $body='',int $now=1000): \Celebritte\Http\OrganizerResponse { $f=fopen('php://temp','w+b'); fwrite($f,$body); rewind($f); try { return $r->route($s,$f,$now); } finally { fclose($f); } }
$w=str_repeat('b',32); $e=str_repeat('c',32); $i=str_repeat('d',32); $token=str_repeat('a',64); $digest=Credentials::tokenDigest($token);
$backend=new ContentFixture(); $quota=new ContentQuota(); $transport=new SessionTransport(str_repeat('k',32));
$r=new OrganizerRouter($backend,$transport,new OrganizerThrottle($quota,str_repeat('q',32)));
$base=['HTTPS'=>'on','HTTP_HOST'=>'celebritte.com','REQUEST_URI'=>"/organizer/$w/$e",'REQUEST_METHOD'=>'GET','REMOTE_ADDR'=>'127.0.0.1','HTTP_COOKIE'=>SessionTransport::SESSION.'='.$token,'HTTP_SEC_FETCH_SITE'=>'same-origin'];
$get=send($r,$base); $payload=json_decode($get->body(),true,512,JSON_THROW_ON_ERROR); $csrf=$payload['contentCsrf'];
check($get->status===200 && $csrf!==$payload['csrf']);
function post(OrganizerRouter $r,array $base,string $kind,string $id,array|string $fields,int $now=1000,array $overrides=[]): \Celebritte\Http\OrganizerResponse {
    $body=is_array($fields)?http_build_query($fields):$fields;
    $server=array_replace($base,['REQUEST_URI'=>$base['REQUEST_URI'].'/'.$kind.'/'.$id,'REQUEST_METHOD'=>'POST','HTTP_ORIGIN'=>'https://celebritte.com','CONTENT_TYPE'=>'application/x-www-form-urlencoded','CONTENT_LENGTH'=>(string)strlen($body)],$overrides);
    return send($r,$server,$body,$now);
}
$create=['csrf'=>$csrf,'op'=>'create','version'=>'0'];
$schedule=['title'=>'Recepción','start'=>'2027-01-01T18:00:00Z','end'=>'2027-01-01T19:00:00Z','visibility'=>'private'];
check(post($r,$base,'schedule',$i,$create+$schedule)->status===200);
check(end($backend->calls)===[$digest,$w,$e,$i,'schedule','create',0,$schedule]);
$gift=['title'=>'Libro','description'=>'','quantity'=>'2','priority'=>'3','status'=>'desired','visibility'=>'guests','link'=>''];
check(post($r,$base,'wishlist',$i,$create+$gift)->status===200);
check(end($backend->calls)[7]===array_replace($gift,['quantity'=>2,'priority'=>3,'link'=>null]));
$update=['csrf'=>$csrf,'op'=>'update','version'=>'9007199254740993'];
$moderation=['moderation'=>'approved','read'=>'1','archived'=>'0'];
check(post($r,$base,'inbox',$i,$update+$moderation)->status===200);
check(end($backend->calls)===[$digest,$w,$e,$i,'inbox','update',9007199254740993,['moderation'=>'approved','read'=>true,'archived'=>false]]);
$delete=['csrf'=>$csrf,'op'=>'delete','version'=>'1'];
check(post($r,$base,'schedule',$i,$delete)->status===200 && end($backend->calls)[7]===[]);
foreach (['CREATED'=>200,'UPDATED'=>200,'DELETED'=>200,'DENIED'=>404,'CONFLICT'=>409,'LIMIT'=>409,'unexpected'=>503] as $result=>$status) { $backend->result=$result; check(post($r,$base,'wishlist',$i,$delete)->status===$status); }
$backend->result='CREATED';
check(post($r,$base,'invitation',$i,$create+['capacity'=>'10'])->status===200);
check(end($backend->calls)===[$digest,$w,$e,$i,'invitation','create',0,['capacity'=>10]]);
check(post($r,$base,'invitation',$i,$create+['capacity'=>'1000001'])->status===400);
check(post($r,$base,'invitation',$i,$create+['capacity'=>'0'])->status===400);
check(post($r,$base,'invitation',$i,$create+['capacity'=>'01'])->status===400);
check(post($r,$base,'settings',$e,$create+['guestTarget'=>'','shareWishes'=>'0'])->status===200);
check(end($backend->calls)===[$digest,$w,$e,$e,'settings','create',0,['guestTarget'=>null,'shareWishes'=>false]]);
check(post($r,$base,'settings',$e,$update+['guestTarget'=>'1000000','shareWishes'=>'1'])->status===200);
check(end($backend->calls)===[$digest,$w,$e,$e,'settings','update',9007199254740993,['guestTarget'=>1000000,'shareWishes'=>true]]);
$beforeSettings=count($backend->calls);
foreach ([['guestTarget'=>'0','shareWishes'=>'1'],['guestTarget'=>'1000001','shareWishes'=>'0'],['guestTarget'=>'01','shareWishes'=>'1'],['guestTarget'=>'1','shareWishes'=>'2']] as $badSettings) check(post($r,$base,'settings',$e,$update+$badSettings)->status===400);
check(post($r,$base,'settings',$i,$update+['guestTarget'=>'1','shareWishes'=>'0'])->status===404);
check(post($r,$base,'settings',$e,$delete)->status===400 && count($backend->calls)===$beforeSettings);
check(post($r,$base,'notifications',$e,$create+['enabled'=>'1'])->status===200);
check(end($backend->calls)===[$digest,$w,$e,$e,'notifications','create',0,['enabled'=>true]]);
check(post($r,$base,'notifications',$e,$update+['enabled'=>'0'])->status===200);
check(end($backend->calls)===[$digest,$w,$e,$e,'notifications','update',9007199254740993,['enabled'=>false]]);
$money=['currency'=>'ARS','fundTarget'=>'1000','fundDeclared'=>'250','cardUnit'=>'300','cardQuantity'=>'2','cardDeclared'=>'100','cardBasis'=>'family'];
check(post($r,$base,'money-goals',$e,$create+$money)->status===200);
check(end($backend->calls)[7]===array_replace($money,['fundTarget'=>1000,'fundDeclared'=>250,'cardUnit'=>300,'cardQuantity'=>2,'cardDeclared'=>100]));
check(post($r,$base,'money-goals',$i,$create+$money)->status===404);
foreach (['currency'=>'ZZZ','fundTarget'=>'0','fundDeclared'=>'1.2','cardUnit'=>'1000000000001','cardQuantity'=>'1000001','cardBasis'=>'guest'] as $key=>$bad) check(post($r,$base,'money-goals',$e,$create+array_replace($money,[$key=>$bad]))->status===400);
check(post($r,$base,'money-goals',$e,$delete)->status===400);
$before=count($backend->calls);
foreach ([$create+['enabled'=>'2'],$create+['enabled'=>'true'],$create+['enabled'=>'1','email'=>'attacker@example.invalid'],$create,$delete] as $bad) check(post($r,$base,'notifications',$e,$bad)->status===400);
check(post($r,$base,'notifications',$i,$create+['enabled'=>'1'])->status===404);
check(post($r,$base,'notifications',$e,array_replace($create,['csrf'=>$payload['csrf']])+['enabled'=>'1'])->status===403);
check(count($backend->calls)===$before);
foreach ([array_replace($create,['csrf'=>$payload['csrf']])+$schedule,array_replace($create,['csrf'=>'bad'])+$schedule] as $bad) check(post($r,$base,'schedule',$i,$bad)->status===403);
check(post($r,$base,'schedule',$i,$create+$schedule,1600)->status===403);
foreach ([array_replace($create,['version'=>'1'])+$schedule,array_replace($update,['version'=>'0'])+$schedule,array_replace($update,['version'=>'999999999999999999'])+$schedule,$create+array_replace($schedule,['end'=>$schedule['start']]),$create+$schedule+['actorId'=>$i],$delete+$schedule,$create+array_diff_key($schedule,['title'=>true]),http_build_query($create+$schedule).'&title=duplicate',http_build_query($create+$schedule).'&title=%ZZ'] as $bad) check(post($r,$base,'schedule',$i,$bad)->status===400);
check(post($r,$base,'wishlist',$i,$create+array_replace($gift,['link'=>'javascript:alert(1)']))->status===400);
check(post($r,$base,'wishlist',$i,$create+array_replace($gift,['quantity'=>'10001']))->status===400);
check(post($r,$base,'inbox',$i,$update+array_replace($moderation,['read'=>'2']))->status===400);
check(post($r,$base,'inbox',$i,$delete)->status===400);
check(post($r,$base,'schedule',$i,$create+$schedule,1000,['CONTENT_LENGTH'=>'20001'])->status===413);
check(count($backend->calls)===$before);
$quota->allowed=false; check(post($r,$base,'schedule',$i,$create+$schedule)->status===429 && count($backend->calls)===$before);
$quota->allowed=true; $backend->fail=true; $failed=post($r,$base,'schedule',$i,$create+$schedule);
check($failed->status===503 && $failed->body()==='');
echo "$n organizer content router checks passed\n";
