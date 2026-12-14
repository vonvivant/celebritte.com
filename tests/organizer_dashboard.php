<?php
declare(strict_types=1);
foreach (['OrganizerAccess','RsvpSummary','GoalProgress','OrganizerMoneyGoals','EventSchedule','Wishlist','GuestInbox','OrganizerSettings','OrganizerDashboard'] as $class) require __DIR__.'/../src/Event/'.$class.'.php';
use Celebritte\Event\OrganizerAccess;
use Celebritte\Event\OrganizerDashboard;
$n=0;
function check(bool $ok): void { global $n; if (!$ok) throw new RuntimeException('Assertion failed'); ++$n; }
$a=str_repeat('a',32); $w=str_repeat('b',32); $e=str_repeat('c',32); $other=str_repeat('d',32);
$access=new OrganizerAccess($a,$w,$a,$w,$e,true,true,true,true,'DRAFT');
$scope=['workspaceId'=>$w,'eventId'=>$e];
$s=$scope+['guestTarget'=>5,'settings'=>['guestTarget'=>5,'shareWishes'=>true,'version'=>9007199254740993],'invitations'=>[$scope+['id'=>'i','capacity'=>3,'confirmed'=>2,'status'=>'confirmed','version'=>9007199254740993,'internal'=>'private']],
    'schedule'=>[$scope+['id'=>'s','title'=>'Recepción','start'=>'2026-12-10T22:00:00Z','end'=>'2026-12-10T23:00:00Z','visibility'=>'private','version'=>3]],
    'wishlist'=>[$scope+['id'=>'g','title'=>'Regalo','quantity'=>1,'priority'=>3,'status'=>'desired','version'=>4]],
    'inbox'=>[$scope+['id'=>'m','kind'=>'message','body'=>'Hola','moderation'=>'pending','read'=>false,'archived'=>false,'createdAt'=>1,'version'=>5,'sender'=>'secret']]];
$r=OrganizerDashboard::build($access,$w,$e,$s);
check($r['rsvp']['confirmed']===2);
check($r['invitations'] === [['id'=>'i','capacity'=>3,'confirmed'=>2,'status'=>'confirmed','version'=>'9007199254740993']]);
check($r['guestGoal']['basisPoints']===4000);
check($r['settings']===['guestTarget'=>5,'shareWishes'=>true,'version'=>'9007199254740993']);
check($r['schedule']['items'][0]['title']==='Recepción');
check($r['wishlist'][0]['visibility']==='private');
check($r['inbox']['unread']===1);
check($r['schedule']['items'][0]['version']==='3' && $r['wishlist'][0]['version']==='4' && $r['inbox']['items'][0]['version']==='5');
check(!isset($r['inbox']['items'][0]['sender'],$r['inbox']['items'][0]['workspaceId']));
check(OrganizerDashboard::build($access,$w,$other,[])===null);
check(OrganizerDashboard::build($access,$other,$e,[])===null);
$blocked=new OrganizerAccess($a,$w,$a,$w,$e,false,true,true,true,'DRAFT');
check(OrganizerDashboard::build($blocked,$w,$e,[])===null);
check(!array_key_exists('notifications',$r));
foreach ([['enabled'=>false,'version'=>'0'],['enabled'=>true,'version'=>'9007199254740993']] as $nchoice) {
    check(OrganizerDashboard::build($access,$w,$e,$s+['notifications'=>$nchoice])['notifications']===$nchoice);
}
$goals=['version'=>'1','fields'=>['currency'=>'ARS','fundTarget'=>100,'fundDeclared'=>30,'cardUnit'=>20,'cardQuantity'=>3,'cardDeclared'=>0,'cardBasis'=>'card'],'fundraising'=>['actual'=>999]];
check(OrganizerDashboard::build($access,$w,$e,$s+['moneyGoals'=>$goals])['moneyGoals']['fundraising']['actual']===30);
check(!isset($r['moneyGoals']));
$bad=[...array_map(fn($n)=>$s+['notifications'=>$n],[null,['enabled'=>true,'version'=>'0'],['enabled'=>1,'version'=>'1'],['enabled'=>true,'version'=>1],['enabled'=>false,'version'=>'1','email'=>'secret']]),array_replace($s,['settings'=>null]),array_replace($s,['settings'=>['guestTarget'=>6,'shareWishes'=>true,'version'=>1]]),
    array_replace($s,['settings'=>['guestTarget'=>5,'shareWishes'=>true,'version'=>'1']]),
    array_replace($s,['eventId'=>$other]),array_replace($s,['guestTarget'=>'5']),array_replace($s,['inbox'=>null])];
foreach (['invitations','schedule','wishlist','inbox'] as $key) {
    $x=$s; $x[$key][0]['eventId']=$other; $bad[]=$x;
    $x=$s; unset($x[$key][0]['workspaceId']); $bad[]=$x;
}
$x=$s; unset($x['invitations'][0]['version']); $bad[]=$x;
$x=$s; $x['invitations'][0]['version']=0; $bad[]=$x;
foreach (['schedule','wishlist','inbox'] as $key) { $x=$s; unset($x[$key][0]['version']); $bad[]=$x; }
foreach ($bad as $x) {
    try { OrganizerDashboard::build($access,$w,$e,$x); throw new RuntimeException('Expected rejection'); }
    catch (InvalidArgumentException $ex) { check(true); }
}
foreach ([true,false] as $suppressed) check(OrganizerDashboard::build($access,$w,$e,$s+['mailSuppressed'=>$suppressed])['mailSuppressed']===$suppressed);
check(!array_key_exists('mailSuppressed',$r));
foreach ([null,1,'1',[]] as $bad) {try {OrganizerDashboard::build($access,$w,$e,$s+['mailSuppressed'=>$bad]);throw new RuntimeException('Expected rejection');}catch(InvalidArgumentException){check(true);}}
echo "$n organizer dashboard checks passed\n";
