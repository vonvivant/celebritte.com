<?php
declare(strict_types=1);
require __DIR__.'/../src/Http/IdentityPost.php';
use Celebritte\Http\{IdentityPost,RequestRejected};
$n=0;
function checkPost(bool $ok): void { global $n; ++$n; if (!$ok) { throw new RuntimeException('FAIL identity post assertion '.$n); } }
function rejectedPost(array $server,string $body,int $status): void {
    try { IdentityPost::parse($server,$body); } catch (RequestRejected $e) { checkPost($e->status===$status && $e->getMessage()==='Identity request rejected'); return; }
    checkPost(false);
}
$body='email=A%2Btag%40example.com&password=synthetic+password%26%3D&csrf=1700000600.'.str_repeat('a',64);
$s=['HTTPS'=>'on','HTTP_HOST'=>'celebritte.com','REQUEST_URI'=>'/auth/login','REQUEST_METHOD'=>'POST','CONTENT_TYPE'=>'application/x-www-form-urlencoded','CONTENT_LENGTH'=>(string)strlen($body),'REMOTE_ADDR'=>'192.0.2.1','HTTP_ORIGIN'=>'https://celebritte.com','HTTP_SEC_FETCH_SITE'=>'same-origin','HTTP_COOKIE'=>'__Host-celebritte_preauth='.str_repeat('b',64)];
$p=IdentityPost::parse($s,$body); checkPost($p->action==='login');
ob_start(); var_dump($p); $dump=ob_get_clean(); checkPost(!str_contains($dump,'example.com') && !str_contains($dump,'synthetic') && !str_contains($dump,str_repeat('b',64)));
try { serialize($p); checkPost(false); } catch (LogicException) { checkPost(true); }
foreach (['HTTPS'=>['off',true,'1',null], 'HTTP_HOST'=>['CELEBRITTE.COM','celebritte.com:443','evil.example','celebritte.com,evil.example',null]] as $field=>$values) {
    foreach ($values as $value) { $a=$s; $a[$field]=$value; rejectedPost($a,$body,403); }
}
foreach (['HTTP_FORWARDED','HTTP_X_FORWARDED_FOR','HTTP_X_FORWARDED_PROTO','HTTP_X_REAL_IP','HTTP_X_HTTP_METHOD_OVERRIDE','HTTP_X_METHOD_OVERRIDE','HTTP_TRANSFER_ENCODING','HTTP_CONTENT_ENCODING','CONTENT_ENCODING'] as $field) { $a=$s; $a[$field]=''; rejectedPost($a,$body,400); }
foreach (['/auth/login?x=1','/auth/login/','/auth/%6cogin','/AUTH/login','/auth/../auth/login','https://celebritte.com/auth/login','/admin','/auth/register',null] as $uri) { $a=$s; $a['REQUEST_URI']=$uri; rejectedPost($a,$body,404); }
foreach (['GET','HEAD','PUT','post','DELETE',null] as $method) { $a=$s; $a['REQUEST_METHOD']=$method; rejectedPost($a,$body,405); }
foreach (['application/json','multipart/form-data','application/x-www-form-urlencoded; charset=UTF-8',null] as $type) { $a=$s; $a['CONTENT_TYPE']=$type; rejectedPost($a,$body,415); }
$a=$s; unset($a['CONTENT_LENGTH']); rejectedPost($a,$body,411);
foreach (['','-1','01','1.0','1,1',' 1','1 ',123,'99999999999'] as $length) { $a=$s; $a['CONTENT_LENGTH']=$length; rejectedPost($a,$body,400); }
$a=$s; $a['CONTENT_LENGTH']='8193'; rejectedPost($a,$body,413);
$a=$s; rejectedPost($a,str_repeat('a',8193),413);
$a=$s; $a['CONTENT_LENGTH']='0'; rejectedPost($a,$body,400);
foreach (['invalid','192.0.2.1,192.0.2.2','192.0.2.1:443',null] as $ip) { $a=$s; $a['REMOTE_ADDR']=$ip; rejectedPost($a,$body,400); }
$a=$s; $a['REMOTE_ADDR']='2001:db8::1'; checkPost(IdentityPost::parse($a,$body)->action==='login');
foreach (['HTTP_ORIGIN','HTTP_SEC_FETCH_SITE','HTTP_COOKIE'] as $header) {
    foreach ([['bad'],"a\r\nb",'a,b',"a\0b"] as $value) { $a=$s; $a[$header]=$value; rejectedPost($a,$body,400); }
    $a=$s; unset($a[$header]); checkPost(IdentityPost::parse($a,$body)->action==='login'); // Missing security headers are denied by gateway, not parser.
}
foreach (['HTTP_ORIGIN'=>257,'HTTP_SEC_FETCH_SITE'=>33,'HTTP_COOKIE'=>8193] as $header=>$length) { $a=$s; $a[$header]=str_repeat('x',$length); rejectedPost($a,$body,400); }
foreach (['','email=a&password=b','email=a&password=b&csrf=c&email=d','email=a&password=b&csrf=c&admin=1','email[]=a&password=b&csrf=c','%65mail=a&password=b&csrf=c','email=a&password=%&csrf=c','email=a&password=%0&csrf=c','email=a&password=%GG&csrf=c','email=a&password=%00&csrf=c','email=a&password=b&csrf=c&','email=a&&password=b&csrf=c','email=a&password&csrf=c','email='.str_repeat('x',255).'&password=b&csrf=c','email=a&password='.str_repeat('x',1025).'&csrf=c','email=a&password=b&csrf='.str_repeat('x',86)] as $invalid) {
    $a=$s; $a['CONTENT_LENGTH']=(string)strlen($invalid); rejectedPost($a,$invalid,400);
}
$a=$s; $a['REQUEST_URI']='/auth/logout'; $logout='csrf=abc'; $a['CONTENT_LENGTH']=(string)strlen($logout); checkPost(IdentityPost::parse($a,$logout)->action==='logout');
foreach (['csrf=a&csrf=b','csrf=a&email=b','csrf[]=a','csrf',''] as $invalid) { $a['CONTENT_LENGTH']=(string)strlen($invalid); rejectedPost($a,$invalid,400); }
echo "OK: $n identity post assertions (server context fixtures; no HTTP server)\n";
