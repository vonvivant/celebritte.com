<?php
declare(strict_types=1);
foreach (['Identity/Credentials','Identity/Registration','Identity/PasswordSession','Security/AuthThrottle','Security/SessionTransport','Security/IdentityGateway','Http/IdentityPost','Http/IdentityResponse','Http/IdentityForm'] as $file) { require __DIR__.'/../src/'.$file.'.php'; }
use Celebritte\Identity\{Credentials,PasswordSession,PasswordSessionStore};
use Celebritte\Security\{AuthThrottle,RateLimitStore,SessionTransport,IdentityGateway};
use Celebritte\Http\{IdentityForm,IdentityHttp};
$n=0;
function checkForm(bool $ok): void { global $n; ++$n; if (!$ok) { throw new RuntimeException('FAIL form assertion '.$n); } }
function valuesForm(array $headers,string $name): array { return array_values(array_map(fn($h)=>$h[1],array_filter($headers,fn($h)=>$h[0]===$name))); }
function tokenForm(IdentityForm $r): string { if (preg_match('/name="csrf" value="([0-9]+\.[0-9a-f]{64})"/',$r->body(),$m)!==1) { throw new RuntimeException('Missing CSRF'); } return $m[1]; }
function safeForm(IdentityForm $r,int $status,int $cookies): void {
    checkForm($r->status===$status);
    checkForm(valuesForm($r->headers(),'Cache-Control')===['no-store'] && valuesForm($r->headers(),'X-Robots-Tag')===['noindex, nofollow']);
    checkForm(valuesForm($r->headers(),'Referrer-Policy')===['no-referrer'] && valuesForm($r->headers(),'X-Content-Type-Options')===['nosniff']);
    checkForm(valuesForm($r->headers(),'Content-Security-Policy')===["default-src 'none'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'"]);
    checkForm(valuesForm($r->headers(),'Content-Length')===[(string)strlen($r->body())]);
    checkForm(count(valuesForm($r->headers(),'Set-Cookie'))===$cookies);
    checkForm(valuesForm($r->headers(),'Allow')===($status===405?['GET']:[]));
    checkForm($status===200 ? valuesForm($r->headers(),'Content-Type')===['text/html; charset=UTF-8'] && $r->body()!=='' : $r->body()==='' && valuesForm($r->headers(),'Content-Type')===[]);
}
$t=new SessionTransport(str_repeat('k',32)); $now=1700000000;
$s=['HTTPS'=>'on','HTTP_HOST'=>'celebritte.com','REQUEST_URI'=>'/auth/login','REQUEST_METHOD'=>'GET','REMOTE_ADDR'=>'192.0.2.1','HTTP_SEC_FETCH_SITE'=>'none'];
foreach (['es'=>'Iniciar sesión','en'=>'Sign in','pt'=>'Entrar'] as $lang=>$title) {
    $r=IdentityForm::render($s,$t,$lang,$now); safeForm($r,200,1);
    $cookie=valuesForm($r->headers(),'Set-Cookie')[0]; $pair=explode(';',$cookie)[0]; $binding=SessionTransport::readCookie($pair,SessionTransport::PREAUTH); $csrf=tokenForm($r);
    checkForm($binding!==null && $cookie===SessionTransport::cookie(SessionTransport::PREAUTH,$binding,600));
    checkForm($t->permits('POST','https://celebritte.com','same-origin',SessionTransport::PREAUTH,$binding,'login',$csrf,$now));
    checkForm(str_contains($r->body(),'lang="'.$lang.'"') && str_contains($r->body(),$title));
    checkForm(str_contains($r->body(),'method="post" action="/auth/login"') && str_contains($r->body(),'type="password" autocomplete="current-password"'));
    checkForm(!str_contains($r->body(),$binding) && !str_contains($r->body(),'<script'));
}
$old=$binding; $firstCsrf=tokenForm($r); $a=$s; $a['HTTP_COOKIE']=$pair; $r=IdentityForm::render($a,$t,'es',$now+1); safeForm($r,200,1); $pair=explode(';',valuesForm($r->headers(),'Set-Cookie')[0])[0]; $binding=SessionTransport::readCookie($pair,SessionTransport::PREAUTH); checkForm($binding===$old);
checkForm($t->permits('POST','https://celebritte.com','same-origin',SessionTransport::PREAUTH,$old,'login',$firstCsrf,$now+1));
checkForm($t->permits('POST','https://celebritte.com','same-origin',SessionTransport::PREAUTH,$old,'login',tokenForm($r),$now+1));
checkForm(!$t->permits('POST','https://celebritte.com','same-origin',SessionTransport::PREAUTH,$old,'login',$firstCsrf,$now+600));
checkForm(!$t->permits('POST','https://celebritte.com','same-origin',SessionTransport::PREAUTH,SessionTransport::newPreauth(),'login',tokenForm($r),$now+1));
foreach (['HTTPS'=>['off',403],'HTTP_HOST'=>['evil.example',403],'REQUEST_URI'=>['/auth/login?x=1',404],'REQUEST_METHOD'=>['POST',405],'CONTENT_LENGTH'=>['1',400],'CONTENT_TYPE'=>['application/json',400],'REMOTE_ADDR'=>['invalid',400],'HTTP_SEC_FETCH_SITE'=>['cross-site',403],'HTTP_ORIGIN'=>['https://evil.example',403],'HTTP_COOKIE'=>["bad\n",400],'HTTP_X_FORWARDED_PROTO'=>['https',400],'HTTP_TRANSFER_ENCODING'=>['chunked',400]] as $key=>[$bad,$status]) { $a=$s; $a[$key]=$bad; safeForm(IdentityForm::render($a,$t,'es',$now),$status,0); }
safeForm(IdentityForm::render($s,$t,'<script>',$now),400,0);
safeForm(IdentityForm::render($s,$t,'es',0),503,0);
foreach ([SessionTransport::SESSION.'=bad',SessionTransport::PREAUTH.'=bad',$pair.'; '.$pair] as $bad) { $a=$s; $a['HTTP_COOKIE']=$bad; safeForm(IdentityForm::render($a,$t,'es',$now),403,0); }
ob_start(); var_dump($r); $dump=ob_get_clean(); checkForm(!str_contains($dump,tokenForm($r)) && !str_contains($dump,$binding)); try { serialize($r); checkForm(false); } catch (LogicException) { checkForm(true); }
// Round trip through the actual POST parser/gateway, using isolated in-memory stores.
$quota=new class implements RateLimitStore { public int $calls=0; public function consume(array $rules): bool { ++$this->calls; return true; } };
$pass='synthetic password +&=';
$accounts=new class(Credentials::hashPassword($pass)) implements PasswordSessionStore {
    public ?string $digest=null; public int $lookups=0,$revokes=0;
    public function __construct(private string $hash) {}
    public function candidate(string $emailKey): ?array { ++$this->lookups; return ['userId'=>str_repeat('a',32),'passwordHash'=>$this->hash]; }
    public function issue(string $userId,string $expectedHash,string $digest): bool { $this->digest=$digest; return true; }
    public function resolve(string $digest): ?string { throw new LogicException('unexpected lookup'); }
    public function revoke(string $digest): void { ++$this->revokes; if ($digest===$this->digest) { $this->digest=null; } }
};
$http=new IdentityHttp(new IdentityGateway($t,new AuthThrottle($quota,str_repeat('q',32)),new PasswordSession($accounts,Credentials::hashPassword('synthetic dummy password'))));
function postForm(IdentityHttp $http,array $server,array $fields,string $cookie,int $now): \Celebritte\Http\IdentityResponse {
    $body=http_build_query($fields); $server['REQUEST_METHOD']='POST'; $server['CONTENT_TYPE']='application/x-www-form-urlencoded'; $server['CONTENT_LENGTH']=(string)strlen($body); $server['HTTP_COOKIE']=$cookie; $server['HTTP_ORIGIN']='https://celebritte.com'; $server['HTTP_SEC_FETCH_SITE']='same-origin'; $stream=fopen('php://temp','w+b'); fwrite($stream,$body); rewind($stream); try { return $http->handle($server,$stream,$now); } finally { fclose($stream); }
}
$fields=['email'=>'a@example.com','password'=>$pass,'csrf'=>tokenForm($r)];
checkForm(postForm($http,$s,$fields,SessionTransport::PREAUTH.'='.SessionTransport::newPreauth(),$now+1)->status===403 && $quota->calls===0 && $accounts->lookups===0);
$p=postForm($http,$s,$fields,$pair,$now+1); checkForm($p->status===204 && $quota->calls===1 && $accounts->lookups===1);
$sessionPair=explode(';',valuesForm($p->headers(),'Set-Cookie')[0])[0]; $session=SessionTransport::readCookie($sessionPair,SessionTransport::SESSION); checkForm($session!==null && $session!==$binding && $accounts->digest===Credentials::tokenDigest($session));
$a=$s; $a['REQUEST_URI']='/auth/logout'; safeForm(IdentityForm::render($a,$t,'es',$now),403,0); $a['HTTP_COOKIE']=$sessionPair.'; '.$sessionPair; safeForm(IdentityForm::render($a,$t,'es',$now),403,0); $a['HTTP_COOKIE']=$sessionPair;
foreach (['es'=>'Cerrar sesión','en'=>'Sign out','pt'=>'Sair'] as $lang=>$title) { $r=IdentityForm::render($a,$t,$lang,$now); safeForm($r,200,0); checkForm(str_contains($r->body(),$title) && str_contains($r->body(),'action="/auth/logout"') && !str_contains($r->body(),'name="password"')); checkForm($accounts->revokes===0 && $accounts->digest!==null && !str_contains($r->body(),$session)); }
$p=postForm($http,$a,['csrf'=>tokenForm($r)],$sessionPair,$now); checkForm($p->status===204 && $accounts->revokes===1 && $accounts->digest===null); checkForm(valuesForm($p->headers(),'Set-Cookie')===[SessionTransport::clear(SessionTransport::SESSION),SessionTransport::clear(SessionTransport::PREAUTH)]);
echo "OK: $n identity form assertions (local descriptors and POST round trip; fake stores)\n";
