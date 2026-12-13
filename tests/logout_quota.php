<?php
declare(strict_types=1);
require __DIR__.'/../src/Security/AuthThrottle.php';
use Celebritte\Security\{AuthThrottle,RateLimitStore};
final class LogoutQuotaSpy implements RateLimitStore {
    public array $rules=[];
    public bool $allow=true,$fail=false;
    public function consume(array $rules): bool { $this->rules=$rules; if ($this->fail) throw new RuntimeException('Store unavailable'); return $this->allow; }
}
$n=0;
function ck(bool $condition): void { global $n; if (!$condition) throw new RuntimeException('Assertion '.($n+1)); ++$n; }
$spy=new LogoutQuotaSpy();$key=str_repeat('k',32);$quota=new AuthThrottle($spy,$key);$digest=str_repeat('d',32);
ck($quota->allowLogout('192.0.2.1',$digest));$rules=$spy->rules;
ck(count($rules)===3 && array_slice($rules[0],1)===[120,60] && array_slice($rules[1],1)===[30,60] && array_slice($rules[2],1)===[10,60]);
ck($rules[0][0]===hash_hmac('sha256',"logout:global\0all",$key));
ck(!str_contains(json_encode($rules),$digest)&&!str_contains(json_encode($rules),'192.0.2.1'));
$quota->allowLogout('::ffff:192.0.2.1',$digest);ck($rules===$spy->rules);
$quota->allowLogout('192.0.2.2',$digest);ck($rules[0]===$spy->rules[0]&&$rules[1]!==$spy->rules[1]&&$rules[2]===$spy->rules[2]);
$quota->allowLogout('192.0.2.1',str_repeat('e',32));ck($rules[0]===$spy->rules[0]&&$rules[1]===$spy->rules[1]&&$rules[2]!==$spy->rules[2]);
$quota->allowLogout('2001:db8::1',$digest);$v6=$spy->rules;$quota->allowLogout('2001:db8::1234',$digest);ck($v6===$spy->rules);
$quota->allowLogout('2001:db8:0:1::1',$digest);ck($v6[1]!==$spy->rules[1]);
foreach ([['bad',$digest],['192.0.2.1','short']] as [$ip,$value]) { $before=$spy->rules;try{$quota->allowLogout($ip,$value);throw new LogicException('Expected rejection');}catch(InvalidArgumentException){ck($spy->rules===$before);} }
$spy->allow=false;ck(!$quota->allowLogout('192.0.2.1',$digest));$spy->fail=true;try{$quota->allowLogout('192.0.2.1',$digest);throw new LogicException('Expected failure');}catch(RuntimeException){ck(true);}
ob_start();var_dump($quota);$dump=ob_get_clean();ck(!str_contains($dump,$key));
try{serialize($quota);throw new RuntimeException('Expected rejection');}catch(LogicException){ck(true);}
echo "$n logout quota checks passed\n";
