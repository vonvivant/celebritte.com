<?php
declare(strict_types=1);
foreach (['Credentials','Registration','PasswordSession','PdoPasswordSessionStore'] as $file) {
    require __DIR__.'/../src/Identity/'.$file.'.php';
}
use Celebritte\Identity\{Credentials,PasswordSession,PasswordSessionStore};
$n=0;
function checkSession(bool $ok): void { global $n; ++$n; if (!$ok) { throw new RuntimeException('FAIL session assertion '.$n); } }
final class FakePasswordStore implements PasswordSessionStore {
    public ?array $account=null;
    public bool $allow=true, $fail=false;
    public array $lookups=[], $issues=[], $reads=[], $revokes=[];
    public function candidate(string $emailKey): ?array { $this->lookups[]=$emailKey; return $this->account; }
    public function issue(string $userId,string $expectedHash,string $digest): bool {
        $this->issues[]=[$userId,$expectedHash,$digest];
        if ($this->fail) { throw new RuntimeException('Commit uncertain'); }
        return $this->allow;
    }
    public function resolve(string $digest): ?string { $this->reads[]=$digest; return $this->allow ? $this->account['userId'] : null; }
    public function revoke(string $digest): void { $this->revokes[]=$digest; $this->allow=false; }
}
$pass='synthetic correct password'; $hash=Credentials::hashPassword($pass); $dummy=Credentials::hashPassword('synthetic dummy password');
$id=str_repeat('a',32); $store=new FakePasswordStore(); $service=new PasswordSession($store,$dummy);
try { new PasswordSession($store,'invalid'); checkSession(false); } catch (InvalidArgumentException) { checkSession(true); }
checkSession($service->login('A@example.com',$pass)===null);
checkSession($service->login('A@example.com','synthetic dummy password')===null);
checkSession($store->lookups===['a@example.com','a@example.com'] && !$store->issues);
$store->account=['userId'=>$id,'passwordHash'=>$hash];
foreach ([['invalid',$pass],['a@example.com',str_repeat('a',1025)],['a@example.com',"bad\0pass"]] as [$email,$password]) { checkSession($service->login($email,$password)===null); }
checkSession(count($store->lookups)===2);
checkSession($service->login('a@example.com','wrong')===null && !$store->issues);
$store->account['passwordHash']='invalid'; checkSession($service->login('a@example.com','synthetic dummy password')===null && !$store->issues);
$store->account['passwordHash']=$hash;
$t=$service->login('a@example.com',$pass); checkSession(is_string($t) && strlen($t)===64);
checkSession($store->issues[0]===[$id,$hash,Credentials::tokenDigest($t)]);
$t2=$service->login('a@example.com',$pass); checkSession($t!==$t2 && count($store->issues)===2);
$store->allow=false; checkSession($service->login('a@example.com',$pass)===null && count($store->issues)===3);
$store->fail=true;
try { $service->login('a@example.com',$pass); checkSession(false); } catch (RuntimeException $e) { checkSession($e->getMessage()==='Commit uncertain'); }
$store->allow=true; checkSession($service->resolve($t)===$id); checkSession($store->reads===[Credentials::tokenDigest($t)]);
foreach (['','bad',str_repeat('A',64),$t."\n"] as $bad) { checkSession($service->resolve($bad)===null); $service->logout($bad); }
checkSession(count($store->reads)===1 && !$store->revokes);
$service->logout($t); checkSession($store->revokes===[Credentials::tokenDigest($t)]);
checkSession($service->resolve($t)===null);
$service->logout($t); checkSession(count($store->revokes)===2);
echo "OK: $n password session assertions (fake store; no database)\n";
