<?php
declare(strict_types=1);
namespace Celebritte\Identity {
    final class Credentials { public static function tokenDigest(string $token): string { return hash('sha256',$token,true); } }
    final class PasswordSession { public int $revocations=0; public bool $fail=false; public function logout(string $token): void { ++$this->revocations; if ($this->fail) throw new \RuntimeException('private'); } }
}
namespace Celebritte\Security {
    final class SessionTransport {
        public const SESSION='session',PREAUTH='preauth';
        public static function readCookie(string $header,string $name): ?string { return $header==='valid'?str_repeat('a',64):null; }
        public function permits(string $method,?string $origin,?string $site,string $name,string $binding,string $action,string $csrf,int $now): bool {return $method==='POST'&&$csrf==='valid';}
        public static function clear(string $name): string { return 'clear-'.$name; }
    }
}
namespace {
    require __DIR__.'/../src/Security/AuthThrottle.php';require __DIR__.'/../src/Security/IdentityGateway.php';
    use Celebritte\Identity\PasswordSession;
    use Celebritte\Security\{AuthThrottle,RateLimitStore,IdentityGateway,SessionTransport};
    final class Spy implements RateLimitStore {public int $calls=0;public bool $allow=true,$fail=false;public function consume(array $rules): bool {++$this->calls;if($this->fail)throw new RuntimeException('private');return $this->allow;}}
    $q=new Spy();$s=new PasswordSession();$g=new IdentityGateway(new SessionTransport(),new AuthThrottle($q,str_repeat('k',32)),$s);$n=0;
    function ck(bool $v):void {global $n;if(!$v)throw new RuntimeException('Assertion '.($n+1));++$n;}
    $a=[true,'POST','https://celebritte.com','same-origin','valid','valid',1000,'192.0.2.1'];
    foreach([0=>false,1=>'GET',4=>'bad',5=>'bad'] as $i=>$bad){$x=$a;$x[$i]=$bad;$r=$g->logout(...$x);ck($r->status===403&&$r->cookies()===[]&&$q->calls===0&&$s->revocations===0);}
    $q->allow=false;$r=$g->logout(...$a);ck($r->status===429&&$r->cookies()===[]&&$s->revocations===0);
    $q->fail=true;$r=$g->logout(...$a);ck($r->status===503&&$r->cookies()===[]&&$s->revocations===0);
    $q->fail=false;$q->allow=true;$s->fail=true;$r=$g->logout(...$a);ck($r->status===503&&$r->cookies()===[]&&$s->revocations===1);
    $s->fail=false;$r=$g->logout(...$a);ck($r->status===204&&$r->cookies()===['clear-session','clear-preauth']&&$s->revocations===2);
    echo "$n isolated logout gateway checks passed\n";
}
