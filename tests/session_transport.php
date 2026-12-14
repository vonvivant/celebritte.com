<?php
declare(strict_types=1);
require __DIR__.'/../src/Security/SessionTransport.php';
use Celebritte\Security\SessionTransport as T;
$n=0;
function transportCheck(bool $ok): void { global $n; ++$n; if (!$ok) { throw new RuntimeException('FAIL transport assertion '.$n); } }
function transportReject(callable $f): void { try { $f(); } catch (InvalidArgumentException|LogicException) { transportCheck(true); return; } transportCheck(false); }
$key=str_repeat('k',32); $t=new T($key); $a=T::newPreauth(); $b=T::newPreauth(); $now=1800000000;
transportCheck(strlen($a)===64 && ctype_xdigit($a) && $a!==$b);
transportReject(fn()=>new T('short')); transportReject(fn()=>serialize($t));
ob_start(); var_dump($t); $dump=ob_get_clean(); transportCheck(!str_contains($dump,$key));
foreach ([T::SESSION=>43200,T::PREAUTH=>600] as $name=>$limit) {
    $cookie=T::cookie($name,$a,$limit);
    transportCheck(str_starts_with($cookie,$name.'='.$a.'; Max-Age='.$limit));
    transportCheck(str_contains($cookie,'; Path=/; Secure; HttpOnly; SameSite=') && !str_contains($cookie,'Domain='));
    transportCheck(str_ends_with($cookie,$name===T::SESSION?'Lax':'Strict'));
    transportCheck(str_contains(T::clear($name),$name.'=; Max-Age=0; Expires=Thu, 01 Jan 1970'));
    foreach ([0,-1,$limit+1] as $bad) { transportReject(fn()=>T::cookie($name,$a,$bad)); }
    foreach (['','x',str_repeat('A',64),$a."\r\nX: y",$a.'; Domain=evil.example'] as $bad) { transportReject(fn()=>T::cookie($name,$bad,10)); }
    transportCheck(T::readCookie('foo=abc; '.$name.'='.$a.'; other=x',$name)===$a);
    foreach (['',$name,$name.'='.$a.'; '.$name.'='.$b,$name.'='.$a.'; '.$name,$name.' ='.$a,$name.'='.$a.'%00',$name.'='.str_repeat('A',64),$name.'='.$a."\r\n",str_repeat('x',8193)] as $bad) { transportCheck(T::readCookie($bad,$name)===null); }
}
transportReject(fn()=>T::cookie('session',$a,10)); transportReject(fn()=>T::clear('session')); transportReject(fn()=>T::readCookie('','session'));
foreach ([T::PREAUTH=>['login','register','verify_issue','verify_consume','reset_request','reset_consume'],T::SESSION=>['logout','organizer_rsvp_update','organizer_content_update','organizer_remember_preview','owner_event_mutation','owner_guest_mutation','owner_studio_mutation','owner_publication_mutation','owner_published_timing','owner_invitation_delivery','owner_invitation_recovery','guest_invitation_consent','owner_billing_mutation','admin_elevate','oidc_link']] as $name=>$actions) {
    foreach ($actions as $action) {
        $token=$t->csrf($name,$a,$action,$now);
        $ok=fn(string $method='POST',?string $origin='https://celebritte.com',?string $site='same-origin',?string $cookie=null,?string $csrf=null,?int $time=null)=>$t->permits($method,$origin,$site,$name,$cookie??$a,$action,$csrf??$token,$time??$now);
        transportCheck($ok()); transportCheck($ok(site:null)); transportCheck($ok(time:$now+599));
        foreach (['GET','HEAD','OPTIONS','PUT','post'] as $method) { transportCheck(!$ok(method:$method)); }
        foreach ([null,'null','http://celebritte.com','https://celebritte.com.evil.test','https://www.celebritte.com','https://celebritte.com/','https://celebritte.com:443','https://evil.test https://celebritte.com'] as $origin) { transportCheck(!$ok(origin:$origin)); }
        foreach (['cross-site','same-site','none',''] as $site) { transportCheck(!$ok(site:$site)); }
        transportCheck(!$ok(cookie:$b)); transportCheck(!$ok(time:$now+600)); transportCheck(!$ok(time:$now-1));
        foreach (['',$token.'x','0.'.str_repeat('a',64),'9999999999999999999.'.str_repeat('a',64),substr($token,0,-1).($token[-1]==='a'?'b':'a')] as $bad) { transportCheck(!$ok(csrf:$bad)); }
        transportCheck(!(new T(str_repeat('z',32)))->permits('POST','https://celebritte.com',null,$name,$a,$action,$token,$now));
        foreach ($actions as $other) { if ($other!==$action) { transportCheck(!$t->permits('POST','https://celebritte.com',null,$name,$a,$other,$token,$now)); } }
        $opposite=$name===T::SESSION?T::PREAUTH:T::SESSION;
        transportCheck(!$t->permits('POST','https://celebritte.com',null,$opposite,$a,$name===T::SESSION?'login':'logout',$token,$now));
    }
}
transportReject(fn()=>$t->csrf(T::PREAUTH,$a,'logout',$now)); transportReject(fn()=>$t->csrf(T::SESSION,$a,'login',$now));
transportReject(fn()=>$t->csrf(T::SESSION,'bad','logout',$now)); transportReject(fn()=>$t->csrf(T::SESSION,$a,'logout',PHP_INT_MAX));
// The new owner operations are not valid for anonymous/admin or guest cookies.
foreach (['owner_published_timing','owner_invitation_delivery','owner_invitation_recovery','guest_invitation_consent'] as $action) {
    foreach ([T::PREAUTH,T::ADMIN,'__Host-celebritte_guest_'.str_repeat('a',32)] as $name) {
        transportReject(fn()=>$t->csrf($name,$a,$action,$now));
        transportCheck(!$t->permits('POST','https://celebritte.com','same-origin',$name,$a,$action,$t->csrf(T::SESSION,$a,$action,$now),$now));
    }
}
echo "OK: $n session transport assertions\n";
