<?php
declare(strict_types=1);
require __DIR__.'/../src/Admin/AdminSecurity.php';
use Celebritte\Admin\{AdminPolicy,AdminTotp,AdminSeedVault};
set_error_handler(static function(int $severity,string $message):never{throw new ErrorException($message,0,$severity);});
$n=0;function ck(bool $ok):void{global $n;if(!$ok)throw new RuntimeException('Assertion '.($n+1));++$n;}
function rejects(callable $f):void{try{$f();}catch(InvalidArgumentException|RuntimeException|LogicException){ck(true);return;}ck(false);}
$seed='12345678901234567890';
foreach([59=>'287082',1111111109=>'081804',1111111111=>'050471',1234567890=>'005924',2000000000=>'279037',20000000000=>'353130'] as $time=>$expected)ck(AdminTotp::code($seed,intdiv($time,30))===$expected);
$now=1800000000;$counter=intdiv($now,30);$code=AdminTotp::code($seed,$counter);
ck(AdminTotp::accept($seed,$code,$now,-1)===$counter);ck(AdminTotp::accept($seed,$code,$now,$counter)===null);ck(AdminTotp::accept($seed,$code,$now,$counter+1)===null);
ck(AdminTotp::accept($seed,AdminTotp::code($seed,$counter-1),$now,-1)===$counter-1);ck(AdminTotp::accept($seed,AdminTotp::code($seed,$counter+1),$now,-1)===$counter+1);ck(AdminTotp::accept($seed,AdminTotp::code($seed,$counter+2),$now,-1)===null);
foreach(['','12345','1234567','abcdef','123456\n'] as $bad)ck(AdminTotp::accept($seed,$bad,$now,-1)===null);
ck(AdminTotp::accept('bad',$code,$now,-1)===null);ck(AdminTotp::accept($seed,$code,0,-1)===null);rejects(fn()=>AdminTotp::code($seed,-1));
foreach(['prices.read','prices.write','audit.read','catalog.write','cms.write','support.read','ops.read'] as $p)ck(AdminPolicy::permits('SUPERADMIN',$p));
ck(AdminPolicy::permits('FINANCE','prices.write'));ck(!AdminPolicy::permits('FINANCE','audit.read'));ck(!AdminPolicy::permits('OWNER','prices.write'));ck(!AdminPolicy::permits('SUPERADMIN','unknown'));ck(!AdminPolicy::permits('SUPPORT','prices.write'));
$u=str_repeat('a',32);$vault=new AdminSeedVault(str_repeat('k',32));$sealed=$vault->seal($u,$seed);ck(strlen($sealed)===60&&$vault->open($u,$sealed)===$seed);ck($vault->seal($u,$seed)!==$sealed);rejects(fn()=>$vault->open(str_repeat('b',32),$sealed));rejects(fn()=>$vault->open($u,substr_replace($sealed,$sealed[30]^"\x01",30,1)));rejects(fn()=>$vault->open($u,'x'));rejects(fn()=>serialize($vault));rejects(fn()=>new AdminSeedVault(str_repeat("\0",32)));rejects(fn()=>$vault->seal('bad',$seed));
echo "$n admin security checks passed\n";
