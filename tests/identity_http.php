<?php
declare(strict_types=1);
foreach (['Identity/Credentials','Identity/Registration','Identity/PasswordSession','Security/AuthThrottle','Security/SessionTransport','Security/IdentityGateway','Http/IdentityPost','Http/IdentityResponse'] as $file) { require __DIR__.'/../src/'.$file.'.php'; }
use Celebritte\Identity\{Credentials,PasswordSession,PasswordSessionStore};
use Celebritte\Security\{AuthThrottle,RateLimitStore,SessionTransport,IdentityGateway,IdentityResult};
use Celebritte\Http\{IdentityHttp,IdentityResponse};
$n=0;
function checkHttp(bool $ok): void { global $n; ++$n; if (!$ok) { throw new RuntimeException('FAIL HTTP assertion '.$n); } }
final class HttpTrace { public array $calls=[]; }
final class HttpQuota implements RateLimitStore {
    public bool $allow=true,$fail=false;
    public function __construct(private HttpTrace $trace) {}
    public function consume(array $rules): bool { $this->trace->calls[]='quota'; if ($this->fail) { throw new RuntimeException('private detail'); } return $this->allow; }
}
final class HttpAccounts implements PasswordSessionStore {
    public ?string $digest=null; public bool $fail=false,$failRevoke=false;
    public function __construct(private HttpTrace $trace,private string $hash) {}
    public function candidate(string $emailKey): ?array { $this->trace->calls[]='lookup'; return ['userId'=>str_repeat('a',32),'passwordHash'=>$this->hash]; }
    public function issue(string $userId,string $expectedHash,string $digest): bool { $this->trace->calls[]='issue'; if ($this->fail) { throw new RuntimeException('private detail'); } $this->digest=$digest; return true; }
    public function resolve(string $digest): ?string { throw new LogicException('unexpected lookup'); }
    public function revoke(string $digest): void { $this->trace->calls[]='revoke'; if ($this->failRevoke) { throw new RuntimeException('private detail'); } if ($digest===$this->digest) { $this->digest=null; } }
}
function sendHttp(IdentityHttp $http,array $server,string $body,int $now): IdentityResponse {
    $stream=fopen('php://temp','w+b'); fwrite($stream,$body); rewind($stream);
    try { return $http->handle($server,$stream,$now); } finally { fclose($stream); }
}
function headerValues(IdentityResponse $r,string $name): array { return array_values(array_map(fn($h)=>$h[1],array_filter($r->headers(),fn($h)=>$h[0]===$name))); }
function safeHttp(IdentityResponse $r,int $status): void {
    checkHttp($r->status===$status);
    checkHttp(headerValues($r,'Cache-Control')===['no-store'] && headerValues($r,'Content-Length')===($status===204?[]:['0']));
    checkHttp(headerValues($r,'X-Robots-Tag')===['noindex, nofollow'] && headerValues($r,'Referrer-Policy')===['no-referrer']);
    checkHttp(headerValues($r,'X-Content-Type-Options')===['nosniff'] && count(headerValues($r,'Content-Security-Policy'))===1);
    checkHttp(count(headerValues($r,'Set-Cookie'))===($status===204?2:0));
    checkHttp(headerValues($r,'Allow')===($status===405?['POST']:[]));
}
$trace=new HttpTrace(); $quota=new HttpQuota($trace); $password='synthetic password +&='; $hash=Credentials::hashPassword($password); $accounts=new HttpAccounts($trace,$hash);
$transport=new SessionTransport(str_repeat('k',32)); $http=new IdentityHttp(new IdentityGateway($transport,new AuthThrottle($quota,str_repeat('q',32)),new PasswordSession($accounts,$hash)));
$now=1700000000; $pre=SessionTransport::newPreauth(); $csrf=$transport->csrf(SessionTransport::PREAUTH,$pre,'login',$now);
$body=http_build_query(['email'=>'a@example.com','password'=>$password,'csrf'=>$csrf]);
$s=['HTTPS'=>'on','HTTP_HOST'=>'celebritte.com','REQUEST_URI'=>'/auth/login','REQUEST_METHOD'=>'POST','CONTENT_TYPE'=>'application/x-www-form-urlencoded','CONTENT_LENGTH'=>(string)strlen($body),'REMOTE_ADDR'=>'192.0.2.1','HTTP_ORIGIN'=>'https://celebritte.com','HTTP_SEC_FETCH_SITE'=>'same-origin','HTTP_COOKIE'=>SessionTransport::PREAUTH.'='.$pre];
foreach (['HTTPS'=>['off',403],'REQUEST_URI'=>['/auth/login?x=1',404],'REQUEST_METHOD'=>['GET',405],'CONTENT_TYPE'=>['application/json',415],'CONTENT_LENGTH'=>['1',400],'HTTP_ORIGIN'=>['https://evil.example',403],'HTTP_COOKIE'=>['',403]] as $field=>[$bad,$status]) {
    $a=$s; $a[$field]=$bad; safeHttp(sendHttp($http,$a,$body,$now),$status); checkHttp($trace->calls===[]);
}
$a=$s; unset($a['CONTENT_LENGTH']); safeHttp(sendHttp($http,$a,$body,$now),411);
$stream=fopen('php://temp','w+b'); fwrite($stream,str_repeat('x',100000)); rewind($stream); safeHttp($http->handle($s,$stream,$now),413); checkHttp(ftell($stream)===8193); fclose($stream);
safeHttp($http->handle($s,null,$now),503); checkHttp($trace->calls===[]);
$quota->allow=false; safeHttp(sendHttp($http,$s,$body,$now),429); checkHttp($trace->calls===['quota']);
$quota->allow=true; $quota->fail=true; $trace->calls=[]; safeHttp(sendHttp($http,$s,$body,$now),503); checkHttp($trace->calls===['quota']);
$quota->fail=false; $trace->calls=[]; $wrong=http_build_query(['email'=>'a@example.com','password'=>'wrong','csrf'=>$csrf]); $a=$s; $a['CONTENT_LENGTH']=(string)strlen($wrong); safeHttp(sendHttp($http,$a,$wrong,$now),401); checkHttp($trace->calls===['quota','lookup']);
$accounts->fail=true; $trace->calls=[]; safeHttp(sendHttp($http,$s,$body,$now),503); checkHttp($trace->calls===['quota','lookup','issue']);
$accounts->fail=false; $trace->calls=[]; $r=sendHttp($http,$s,$body,$now); safeHttp($r,204); checkHttp($trace->calls===['quota','lookup','issue']);
$c=headerValues($r,'Set-Cookie'); $bearer=SessionTransport::readCookie(explode(';',$c[0])[0],SessionTransport::SESSION); checkHttp($bearer!==null && $accounts->digest===Credentials::tokenDigest($bearer)); checkHttp($c[1]===SessionTransport::clear(SessionTransport::PREAUTH));
ob_start(); var_dump($r); $dump=ob_get_clean(); checkHttp(!str_contains($dump,$bearer)); try { serialize($r); checkHttp(false); } catch (LogicException) { checkHttp(true); }
$logout=http_build_query(['csrf'=>$transport->csrf(SessionTransport::SESSION,$bearer,'logout',$now)]); $s['REQUEST_URI']='/auth/logout'; $s['CONTENT_LENGTH']=(string)strlen($logout); $s['HTTP_COOKIE']=SessionTransport::SESSION.'='.$bearer;
$quota->allow=false; $trace->calls=[]; safeHttp(sendHttp($http,$s,$logout,$now),429); checkHttp($accounts->digest!==null && $trace->calls===['quota']);
$quota->allow=true; $quota->fail=true; $trace->calls=[]; safeHttp(sendHttp($http,$s,$logout,$now),503); checkHttp($accounts->digest!==null && $trace->calls===['quota']);
$quota->fail=false;
$accounts->failRevoke=true; $trace->calls=[]; safeHttp(sendHttp($http,$s,$logout,$now),503); checkHttp($accounts->digest!==null && $trace->calls===['quota','revoke']);
$accounts->failRevoke=false; $trace->calls=[]; $r=sendHttp($http,$s,$logout,$now); safeHttp($r,204); checkHttp($accounts->digest===null && $trace->calls===['quota','revoke']); checkHttp(headerValues($r,'Set-Cookie')===[SessionTransport::clear(SessionTransport::SESSION),SessionTransport::clear(SessionTransport::PREAUTH)]);
foreach ([new IdentityResult(200),new IdentityResult(204),new IdentityResult(401,$c),new IdentityResult(204,[$c[0],$c[0]]),new IdentityResult(204,["bad\r\nX: evil",$c[1]]),new IdentityResult(204,[str_replace('Secure; ','',$c[0]),$c[1]]),new IdentityResult(204,[str_replace('43140','99999',$c[0]),$c[1]])] as $bad) { safeHttp(IdentityResponse::fromResult($bad),503); }
echo "OK: $n identity HTTP assertions (stream and real gateway; fake stores)\n";
