<?php
declare(strict_types=1);
require __DIR__.'/../src/identity-mail-runtime.php';
use Celebritte\Identity\{Credentials,IdentityMailVault};
$n=0;function ck(bool $ok):void{global $n;if(!$ok)throw new RuntimeException('Assertion '.($n+1));++$n;}
function rejected(callable $f):void{try{$f();}catch(RuntimeException|InvalidArgumentException){ck(true);return;}ck(false);}
$key=random_bytes(32);$v=new IdentityMailVault($key);$token=Credentials::issueToken();$digest=Credentials::tokenDigest($token);$user=random_bytes(16);$email=hash('sha256','fixture@example.invalid',true);
foreach(['VERIFY_EMAIL','RESET_PASSWORD'] as $purpose)foreach(['es','en','pt'] as $locale){
    $sealed=$v->seal($token,$user,$purpose,$email,$locale);
    ck(strlen($sealed)===72&&!str_contains($sealed,$token)&&$sealed!==$v->seal($token,$user,$purpose,$email,$locale));
    ck($v->open($sealed,$digest,$user,$purpose,$email,$locale)===$token);
    rejected(fn()=>$v->open($sealed,random_bytes(32),$user,$purpose,$email,$locale));
    rejected(fn()=>$v->open($sealed,$digest,random_bytes(16),$purpose,$email,$locale));
    rejected(fn()=>$v->open($sealed,$digest,$user,$purpose,random_bytes(32),$locale));
    rejected(fn()=>$v->open($sealed,$digest,$user,$purpose==='VERIFY_EMAIL'?'RESET_PASSWORD':'VERIFY_EMAIL',$email,$locale));
    rejected(fn()=>$v->open($sealed,$digest,$user,$purpose,$email,$locale==='es'?'pt':'es'));
    $bad=$sealed;$bad[40]=chr(ord($bad[40])^1);rejected(fn()=>$v->open($bad,$digest,$user,$purpose,$email,$locale));
    rejected(fn()=>(new IdentityMailVault(random_bytes(32)))->open($sealed,$digest,$user,$purpose,$email,$locale));
}
rejected(fn()=>new IdentityMailVault(str_repeat("\0",32)));
rejected(fn()=>$v->seal('bad',$user,'VERIFY_EMAIL',$email,'es'));
ob_start();var_dump($v);$dump=ob_get_clean();ck(!str_contains($dump,$key)&&str_contains($dump,'[redacted]'));
echo "$n identity mail vault checks passed\n";
