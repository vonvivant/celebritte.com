<?php
declare(strict_types=1);
foreach (['Credentials','Registration','PasswordSession'] as $file) { require __DIR__.'/../src/Identity/'.$file.'.php'; }
foreach (['SessionTransport','AuthThrottle','IdentityGateway'] as $file) { require __DIR__.'/../src/Security/'.$file.'.php'; }
use Celebritte\Identity\{Credentials,PasswordSession,PasswordSessionStore};
use Celebritte\Security\{AuthThrottle,IdentityGateway,RateLimitStore,SessionTransport};
$n=0;
function checkGate(bool $ok): void { global $n; ++$n; if (!$ok) { throw new RuntimeException('FAIL gateway assertion '.$n); } }
final class GateTrace { public array $calls=[]; }
final class GateQuota implements RateLimitStore {
    public bool $allow=true,$fail=false;
    public function __construct(private GateTrace $trace) {}
    public function consume(array $rules): bool { $this->trace->calls[]='quota'; if ($this->fail) { throw new RuntimeException('private'); } return $this->allow; }
}
final class GateAccounts implements PasswordSessionStore {
    public bool $allow=true,$fail=false,$failRevoke=false; public ?string $digest=null;
    public function __construct(private GateTrace $trace,private string $hash) {}
    public function candidate(string $emailKey): ?array { $this->trace->calls[]='lookup'; return ['userId'=>str_repeat('a',32),'passwordHash'=>$this->hash]; }
    public function issue(string $userId,string $expectedHash,string $digest): bool { $this->trace->calls[]='issue'; if ($this->fail) { throw new RuntimeException('private'); } if ($this->allow) { $this->digest=$digest; } return $this->allow; }
    public function resolve(string $digest): ?string { throw new LogicException('unexpected lookup'); }
    public function revoke(string $digest): void { $this->trace->calls[]='revoke'; if ($this->failRevoke) { throw new RuntimeException('private'); } if ($digest===$this->digest) { $this->digest=null; } }
}
$pass='synthetic password'; $hash=Credentials::hashPassword($pass); $trace=new GateTrace(); $quota=new GateQuota($trace); $accounts=new GateAccounts($trace,$hash);
$transport=new SessionTransport(str_repeat('k',32)); $gate=new IdentityGateway($transport,new AuthThrottle($quota,str_repeat('q',32)),new PasswordSession($accounts,$hash));
$now=1700000000; $origin='https://celebritte.com'; $pre=SessionTransport::newPreauth(); $header=SessionTransport::PREAUTH.'='.$pre;
$csrf=$transport->csrf(SessionTransport::PREAUTH,$pre,'login',$now);
$args=[true,'POST',$origin,'same-origin',$header,$csrf,'192.0.2.1','a@example.com',$pass,$now];
foreach ([0=>false,1=>'GET',2=>'https://evil.example',3=>'cross-site',4=>'',5=>'bad',9=>$now+600] as $i=>$bad) {
    $a=$args; $a[$i]=$bad; $r=$gate->login(...$a); checkGate($r->status===403 && $r->cookies()===[] && $trace->calls===[]);
}
foreach ([$header.'; '.$header,$header.'; '.SessionTransport::SESSION.'=bad',$header."\n"] as $bad) {
    $a=$args; $a[4]=$bad; checkGate($gate->login(...$a)->status===403 && $trace->calls===[]);
}
$quota->allow=false; $r=$gate->login(...$args); checkGate($r->status===429 && $r->cookies()===[] && $trace->calls===['quota']);
$quota->fail=true; $trace->calls=[]; $r=$gate->login(...$args); checkGate($r->status===503 && $r->cookies()===[] && $trace->calls===['quota']);
$quota->fail=false; $quota->allow=true; $trace->calls=[]; $a=$args; $a[8]='wrong'; $r=$gate->login(...$a); checkGate($r->status===401 && $r->cookies()===[] && $trace->calls===['quota','lookup']);
$accounts->allow=false; $trace->calls=[]; $r=$gate->login(...$args); checkGate($r->status===401 && $r->cookies()===[] && $trace->calls===['quota','lookup','issue']);
$accounts->allow=true; $accounts->fail=true; $trace->calls=[]; $r=$gate->login(...$args); checkGate($r->status===503 && $r->cookies()===[] && $trace->calls===['quota','lookup','issue']);
$accounts->fail=false; $trace->calls=[]; $r=$gate->login(...$args); checkGate($r->status===204 && $trace->calls===['quota','lookup','issue']);
$c=$r->cookies(); checkGate(count($c)===2 && $c[1]===SessionTransport::clear(SessionTransport::PREAUTH));
$session=SessionTransport::readCookie(explode(';',$c[0])[0],SessionTransport::SESSION); checkGate($session!==null && $session!==$pre && Credentials::tokenDigest($session)===$accounts->digest);
checkGate(str_contains($c[0],'Max-Age=43140; Path=/; Secure; HttpOnly; SameSite=Lax'));
ob_start(); var_dump($r); $dump=ob_get_clean(); checkGate(!str_contains($dump,$session));
try { serialize($r); checkGate(false); } catch (LogicException) { checkGate(true); }
$logoutHeader=SessionTransport::SESSION.'='.$session; $logoutCsrf=$transport->csrf(SessionTransport::SESSION,$session,'logout',$now);
$logout=[true,'POST',$origin,'same-origin',$logoutHeader,$logoutCsrf,$now,'192.0.2.1']; $trace->calls=[];
foreach ([0=>false,1=>'GET',2=>null,3=>'cross-site',4=>$logoutHeader.'; '.$logoutHeader,5=>$csrf,6=>$now+600] as $i=>$bad) {
    $a=$logout; $a[$i]=$bad; $r=$gate->logout(...$a); checkGate($r->status===403 && $r->cookies()===[] && $trace->calls===[]);
}
$quota->allow=false; $r=$gate->logout(...$logout); checkGate($r->status===429 && $r->cookies()===[] && $accounts->digest!==null && $trace->calls===['quota']);
$quota->allow=true; $quota->fail=true; $trace->calls=[]; $r=$gate->logout(...$logout); checkGate($r->status===503 && $r->cookies()===[] && $accounts->digest!==null && $trace->calls===['quota']);
$quota->fail=false; $trace->calls=[];
$accounts->failRevoke=true; $r=$gate->logout(...$logout); checkGate($r->status===503 && $r->cookies()===[] && $accounts->digest!==null);
$accounts->failRevoke=false; $trace->calls=[]; $r=$gate->logout(...$logout); checkGate($r->status===204 && $accounts->digest===null && $trace->calls===['quota','revoke']);
checkGate($r->cookies()===[SessionTransport::clear(SessionTransport::SESSION),SessionTransport::clear(SessionTransport::PREAUTH)]);
checkGate($gate->logout(...$logout)->status===204);
echo "OK: $n identity gateway assertions\n";
