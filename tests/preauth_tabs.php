<?php
declare(strict_types=1);
require __DIR__.'/../src/Security/SessionTransport.php';
require __DIR__.'/../src/Http/IdentityForm.php';
use Celebritte\Security\SessionTransport as T;
use Celebritte\Http\IdentityForm as F;
$n=0;
function ck(bool $v):void {global $n;if(!$v)throw new RuntimeException('Assertion '.($n+1));++$n;}
function cookie(F $r):string {foreach($r->headers() as [$k,$v])if($k==='Set-Cookie')return $v;throw new RuntimeException('Missing cookie');}
function token(F $r):string {if(!preg_match('/name="csrf" value="([0-9]+\.[0-9a-f]{64})"/',$r->body(),$m))throw new RuntimeException('Missing CSRF');return $m[1];}
$t=new T(str_repeat('k',32));$now=1800000000;
$s=['HTTPS'=>'on','HTTP_HOST'=>'celebritte.com','REQUEST_URI'=>'/auth/login','REQUEST_METHOD'=>'GET','REMOTE_ADDR'=>'192.0.2.1','HTTP_SEC_FETCH_SITE'=>'none'];
$a=F::render($s,$t,'es',$now);ck($a->status===200);$pair=explode(';',cookie($a))[0];$binding=T::readCookie($pair,T::PREAUTH);ck($binding!==null);
$b=F::render($s+['HTTP_COOKIE'=>$pair],$t,'en',$now+15);ck($b->status===200&&cookie($b)===cookie($a));ck(token($a)!==token($b));
$ok=fn(string $token,int $time,string $value):bool=>$t->permits('POST','https://celebritte.com','same-origin',T::PREAUTH,$value,'login',$token,$time);
ck($ok(token($a),$now+15,$binding));ck($ok(token($b),$now+15,$binding));ck(!$ok(token($a),$now+600,$binding));ck($ok(token($b),$now+600,$binding));ck(!$ok(token($b),$now+615,$binding));ck(!$ok(token($b),$now+15,T::newPreauth()));
ck(!str_contains($a->body(),$binding)&&!str_contains($b->body(),$binding));
foreach([$pair.'; '.$pair,T::PREAUTH.'=bad',T::SESSION.'='.T::newPreauth()] as $bad){$r=F::render($s+['HTTP_COOKIE'=>$bad],$t,'es',$now);ck($r->status===403&&$r->body()==='');ck(!in_array('Set-Cookie',array_column($r->headers(),0),true));}
$r=F::render(array_replace($s,['HTTP_COOKIE'=>$pair,'HTTP_SEC_FETCH_SITE'=>'cross-site']),$t,'es',$now);ck($r->status===403);
$c=F::render($s,$t,'pt',$now);ck(cookie($c)!==cookie($a));
echo "$n preauth tab checks passed\n";
