<?php
declare(strict_types=1);
require __DIR__.'/../src/Identity/OidcProvider.php';
require __DIR__.'/../src/Identity/OidcJwt.php';
require __DIR__.'/../src/Identity/Registration.php';
use Celebritte\Identity\{OidcProvider as P,OidcJwt as J,OidcEncoding as E};
set_error_handler(static function(int $severity,string $message):never{throw new ErrorException($message,0,$severity);});
$n=0;function ck(bool $ok):void{global $n;if(!$ok)throw new RuntimeException('Assertion '.($n+1));++$n;}
function reject(callable $f):void{try{$f();}catch(InvalidArgumentException|LogicException|JsonException){ck(true);return;}ck(false);}
$key=openssl_pkey_new(['private_key_bits'=>2048,'private_key_type'=>OPENSSL_KEYTYPE_RSA]);$rsa=openssl_pkey_get_details($key)['rsa'];
$jwk=['kid'=>'fixture-key','kty'=>'RSA','use'=>'sig','alg'=>'RS256','n'=>E::encode($rsa['n']),'e'=>E::encode($rsa['e'])];$keys=['keys'=>[$jwk]];
$sign=function(array $claims,array $header=['alg'=>'RS256','kid'=>'fixture-key','typ'=>'JWT'])use($key):string{$input=E::encode(json_encode($header,JSON_THROW_ON_ERROR)).'.'.E::encode(json_encode($claims,JSON_THROW_ON_ERROR));if(!openssl_sign($input,$sig,$key,OPENSSL_ALGO_SHA256))throw new RuntimeException('Signing failed');return $input.'.'.E::encode($sig);};
$google=new P('google','google-fixture',str_repeat('s',20));$ms=new P('microsoft','ms-fixture',str_repeat('m',20),P::CONSUMER_TENANT);
$state=E::generate();$nonce=E::generate();$verifier=E::generate();$now=1800000000;$code='fixture-code';$access='fixture-access';
$url=$google->authorization($state,$nonce,$verifier);parse_str(parse_url($url,PHP_URL_QUERY),$q);ck($q['state']===$state&&$q['nonce']===$nonce&&$q['code_challenge']===E::encode(hash('sha256',$verifier,true))&&$q['code_challenge_method']==='S256'&&$q['scope']==='openid email'&&!str_contains($url,str_repeat('s',20)));
ck($ms->token==='https://login.microsoftonline.com/consumers/oauth2/v2.0/token');ck($ms->exchangeFields($code,$verifier)['code_verifier']===$verifier);
foreach(['common','organizations','https://evil.invalid'] as $tenant)reject(fn()=>new P('microsoft','ms',str_repeat('m',20),$tenant));reject(fn()=>new P('google','bad client',str_repeat('s',20)));reject(fn()=>serialize($google));reject(fn()=>E::decode('AB',2));reject(fn()=>E::randomToken('bad'));
$claims=['iss'=>$google->issuer,'sub'=>'subject-1','aud'=>$google->clientId,'iat'=>$now-10,'exp'=>$now+300,'nonce'=>$nonce,'email'=>'Fixture@Gmail.com','email_verified'=>true];
$verify=fn(array $c,?array $k=null,array $head=['alg'=>'RS256','kid'=>'fixture-key','typ'=>'JWT'])=>J::verify($google,$sign($c,$head),$k??$keys,$nonce,$now,$code,$access);
$i=$verify($claims);ck($i->authoritativeEmail&&$i->email==='fixture@gmail.com'&&$i->subject==='subject-1');ck($i->validUntil===$now+300);ck($verify(array_replace($claims,['iss'=>'accounts.google.com']))->issuer===$google->issuer);ck(!$verify(array_replace($claims,['email'=>'a@example.net']))->authoritativeEmail);ck($verify(array_replace($claims,['email'=>'a@example.net','hd'=>'example.net']))->authoritativeEmail);ck(!$verify(array_replace($claims,['email_verified'=>false]))->authoritativeEmail);ck(!$verify(array_replace($claims,['email_verified'=>'true']))->authoritativeEmail);ck($verify(array_replace($claims,['email'=>'bad']))->email===null);
foreach(['aud'=>'evil','iss'=>'https://evil.invalid','nonce'=>E::generate(),'exp'=>$now,'iat'=>$now+61,'nbf'=>$now+61,'sub'=>'','azp'=>'other','c_hash'=>'bad','at_hash'=>'bad'] as $k=>$v)reject(fn()=>$verify(array_replace($claims,[$k=>$v])));
ck($verify(array_replace($claims,['aud'=>[$google->clientId],'azp'=>$google->clientId,'c_hash'=>E::encode(substr(hash('sha256',$code,true),0,16)),'at_hash'=>E::encode(substr(hash('sha256',$access,true),0,16))]))->subject==='subject-1');
foreach([['alg'=>'none'],['alg'=>'HS256'],['kid'=>'missing'],['jku'=>'https://evil.invalid'],['crit'=>['unknown']]] as $patch)reject(fn()=>$verify($claims,null,array_replace(['alg'=>'RS256','kid'=>'fixture-key'],$patch)));
reject(fn()=>$verify($claims,['keys'=>[$jwk,$jwk]]));reject(fn()=>$verify($claims,['keys'=>[array_replace($jwk,['e'=>'Aw'])]]));
$jwt=$sign($claims);[$a,$b,$c]=explode('.',$jwt);$bytes=E::decode($c,512);$bytes[0]=$bytes[0]^"\x01";reject(fn()=>J::verify($google,$a.'.'.$b.'.'.E::encode($bytes),$keys,$nonce,$now,$code));
$mc=array_replace($claims,['iss'=>$ms->issuer,'aud'=>$ms->clientId,'tid'=>$ms->tenant,'ver'=>'2.0']);$mk=$jwk+['issuer'=>'https://login.microsoftonline.com/{tenantid}/v2.0'];$mv=fn(array $c,array $k)=>J::verify($ms,$sign($c),['keys'=>[$k]],$nonce,$now,$code);ck(!$mv($mc,$mk)->authoritativeEmail);ck($mv($mc,array_replace($mk,['issuer'=>$ms->issuer]))->issuer===$ms->issuer);reject(fn()=>$mv($mc,array_replace($mk,['issuer'=>'https://login.microsoftonline.com/aaaaaaaa-aaaa-aaaa-aaaa-aaaaaaaaaaaa/v2.0'])));reject(fn()=>$mv(array_replace($mc,['tid'=>'aaaaaaaa-aaaa-aaaa-aaaa-aaaaaaaaaaaa']),$mk));reject(fn()=>$mv(array_replace($mc,['ver'=>'1.0']),$mk));reject(fn()=>$mv($mc,$jwk));
echo "$n OIDC signature and authority checks passed\n";
