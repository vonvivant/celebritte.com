<?php
declare(strict_types=1);
ob_start();
require_once __DIR__.'/../src/identity-runtime.php';
require_once __DIR__.'/../src/identity-runtime.php';
$loaderOutput=ob_get_clean();

use Celebritte\Http\{IdentityRouter,IdentityWire};
use Celebritte\Identity\{Credentials,PasswordSessionStore,PdoPasswordSessionStore};
use Celebritte\Infrastructure\{DatabaseConfig,IdentityConfig,IdentityBootstrap};
use Celebritte\Security\SessionTransport;

$n=0;
function checkBoot(bool $ok): void { global $n; ++$n; if (!$ok) { throw new RuntimeException('FAIL bootstrap assertion '.$n); } }
function putBoot(string $path,string $value): void { if (file_put_contents($path,$value)!==strlen($value) || !chmod($path,0600)) { throw new RuntimeException('Fixture write failed'); } }
function valuesBoot(IdentityWire $r,string $name): array { return array_values(array_map(fn($h)=>$h[1],array_filter($r->headers(),fn($h)=>$h[0]===$name))); }
function csrfBoot(IdentityWire $r): string { if (preg_match('/name="csrf" value="([0-9]+\.[0-9a-f]{64})"/',$r->body(),$m)!==1) { throw new RuntimeException('Missing CSRF'); } return $m[1]; }
function requestBoot(IdentityRouter $router,array $server,string $body=''): IdentityWire {
    $f=fopen('php://temp','w+b'); fwrite($f,$body); rewind($f);
    try { return $router->route($server,$f,'es',time()); } finally { fclose($f); }
}
function postBoot(IdentityRouter $router,array $server,array $fields,string $cookie): IdentityWire {
    $body=http_build_query($fields);
    return requestBoot($router,array_replace($server,['REQUEST_METHOD'=>'POST','CONTENT_TYPE'=>'application/x-www-form-urlencoded','CONTENT_LENGTH'=>(string)strlen($body),'HTTP_ORIGIN'=>'https://celebritte.com','HTTP_SEC_FETCH_SITE'=>'same-origin','HTTP_COOKIE'=>$cookie]),$body);
}
checkBoot($loaderOutput==='');
checkBoot(class_exists(PdoPasswordSessionStore::class,false) && interface_exists(PasswordSessionStore::class,false));
checkBoot(class_exists(\Celebritte\Identity\EmailKey::class,false) && class_exists(\Celebritte\Http\IdentityEmitter::class,false));
$base=sys_get_temp_dir().'/cele-bootstrap-'.bin2hex(random_bytes(12));
mkdir($base,0700); $web=$base.'/web'; $app=$base.'/app'; $dir=$base.'/private';
foreach ([$web,$app,$dir,$dir.'/quotas'] as $p) { mkdir($p,0700); }
$csrfKey=random_bytes(32); $quotaKey=random_bytes(32);
$pass='synthetic bootstrap password'; $dummy=Credentials::hashPassword(bin2hex(random_bytes(32)));
$initial='{"last":0,"buckets":[]}'; $statePath=$dir.'/quotas/quota.json';
$fixtures=['csrf.hex'=>bin2hex($csrfKey)."\n",'quota.hex'=>bin2hex($quotaKey)."\n",'dummy.hash'=>$dummy."\n",'quotas/quota.lock'=>'','quotas/quota.json'=>$initial];
try {
    foreach ($fixtures as $name=>$data) { putBoot($dir.'/'.$name,$data); }
    $config=IdentityConfig::load($dir,$web,$app);
    // Only the persistence of accounts/sessions is simulated; file quotas and the router are real.
    $store=new class(Credentials::hashPassword($pass),$statePath) implements PasswordSessionStore {
        public int $lookups=0,$issues=0,$revokes=0;
        public ?string $digest=null;
        public bool $failIssue=false;
        public function __construct(private string $hash,private string $quotaPath) {}
        public function candidate(string $emailKey): ?array {
            ++$this->lookups;
            $state=json_decode(file_get_contents($this->quotaPath),true,8,JSON_THROW_ON_ERROR);
            if (count($state['buckets'])<3) { throw new LogicException('Quota not persisted before lookup'); }
            return $emailKey==='owner@example.com'?['userId'=>str_repeat('a',32),'passwordHash'=>$this->hash]:null;
        }
        public function issue(string $userId,string $expectedHash,string $digest): bool {
            ++$this->issues; if ($this->failIssue) { throw new RuntimeException('private synthetic failure'); }
            if ($expectedHash!==$this->hash || $userId!==str_repeat('a',32)) { return false; }
            $this->digest=$digest; return true;
        }
        public function resolve(string $digest): ?string { return $digest===$this->digest?str_repeat('a',32):null; }
        public function revoke(string $digest): void { ++$this->revokes; if ($digest===$this->digest) { $this->digest=null; } }
    };
    $router=IdentityBootstrap::assemble($config,$store);
    $server=['HTTPS'=>'on','HTTP_HOST'=>'celebritte.com','REQUEST_URI'=>'/auth/login','REQUEST_METHOD'=>'GET','REMOTE_ADDR'=>'192.0.2.1','HTTP_SEC_FETCH_SITE'=>'none'];
    $r=requestBoot($router,$server); checkBoot($r->status===200 && count(valuesBoot($r,'Set-Cookie'))===1);
    $pre=explode(';',valuesBoot($r,'Set-Cookie')[0])[0]; $token=csrfBoot($r);
    checkBoot($store->lookups===0 && file_get_contents($statePath)===$initial);
    $fields=['email'=>'OWNER@example.com','password'=>$pass,'csrf'=>$token];
    $bad=$fields; $bad['csrf']='invalid'; $r=postBoot($router,$server,$bad,$pre);
    checkBoot($r->status===403 && valuesBoot($r,'Set-Cookie')===[]);
    checkBoot($store->lookups===0 && file_get_contents($statePath)===$initial);
    putBoot($statePath,'corrupt'); $r=postBoot($router,$server,$fields,$pre);
    checkBoot($r->status===503 && valuesBoot($r,'Set-Cookie')===[] && $store->lookups===0);
    checkBoot(file_get_contents($statePath)==='corrupt');
    putBoot($statePath,$initial); // Deliberate lab fixture repair only, never runtime behavior.
    $bad=$fields; $bad['password']='incorrect'; $r=postBoot($router,$server,$bad,$pre);
    checkBoot($r->status===400 && valuesBoot($r,'Set-Cookie')===[] && $store->lookups===1 && $store->issues===0);
    $state=json_decode(file_get_contents($statePath),true,8,JSON_THROW_ON_ERROR);
    $account=hash_hmac('sha256',"login:account\0owner@example.com",$quotaKey);
    checkBoot(count($state['buckets'])===3 && $state['buckets'][$account][1]===1);
    checkBoot(!str_contains(file_get_contents($statePath),'owner@example.com') && !str_contains(file_get_contents($statePath),'192.0.2.1'));
    // A new router uses the same provisioned keys and quota state.
    $router=IdentityBootstrap::assemble(IdentityConfig::load($dir,$web,$app),$store);
    $store->failIssue=true; $r=postBoot($router,$server,$fields,$pre);
    checkBoot($r->status===503 && valuesBoot($r,'Set-Cookie')===[] && $store->digest===null);
    $store->failIssue=false; $r=postBoot($router,$server,$fields,$pre);
    checkBoot($r->status===204 && $r->body()==='' && count(valuesBoot($r,'Set-Cookie'))===2);
    $pair=explode(';',valuesBoot($r,'Set-Cookie')[0])[0]; $session=SessionTransport::readCookie($pair,SessionTransport::SESSION);
    checkBoot($session!==null && $store->digest===Credentials::tokenDigest($session));
    checkBoot(valuesBoot($r,'Set-Cookie')[1]===SessionTransport::clear(SessionTransport::PREAUTH));
    checkBoot($store->lookups===3 && $store->issues===2);
    $logout=array_replace($server,['REQUEST_URI'=>'/auth/logout','HTTP_COOKIE'=>$pair]);
    $r=requestBoot($router,$logout); checkBoot($r->status===200 && $store->revokes===0 && !str_contains($r->body(),$session));
    $r=postBoot($router,$logout,['csrf'=>csrfBoot($r)],$pair);
    checkBoot($r->status===204 && $store->revokes===1 && $store->digest===null);
    $logoutState=json_decode(file_get_contents($statePath),true,8,JSON_THROW_ON_ERROR);
    $logoutBucket=hash_hmac('sha256',"logout:session\0".Credentials::tokenDigest($session),$quotaKey);
    checkBoot(($logoutState['buckets'][$logoutBucket][1]??null)===1);

    checkBoot(valuesBoot($r,'Set-Cookie')===[SessionTransport::clear(SessionTransport::SESSION),SessionTransport::clear(SessionTransport::PREAUTH)]);
    ob_start(); var_dump($router); $dump=ob_get_clean();
    checkBoot(!str_contains($dump,$dummy) && !str_contains($dump,$quotaKey) && !str_contains($dump,$csrfKey) && str_contains($dump,'[redacted]'));
    try { serialize($router); checkBoot(false); } catch (LogicException) { checkBoot(true); }
    if (!in_array('mysql',PDO::getAvailableDrivers(),true)) {
        $dbPath=$dir.'/db.json'; putBoot($dbPath,json_encode(['host'=>'localhost','port'=>3306,'database'=>'synthetic','user'=>'synthetic','password'=>'synthetic fixture']));
        try {
            $db=DatabaseConfig::load($dbPath,$web,$app);
            try { IdentityBootstrap::production($config,$db); checkBoot(false); } catch (RuntimeException $e) { checkBoot($e->getMessage()==='PDO MySQL unavailable'); }
        } finally { unlink($dbPath); }
    } else { echo "SKIP missing-driver test (PDO MySQL installed; no connection attempted)\n"; }
} finally {
    foreach (array_reverse(array_keys($fixtures)) as $name) { unlink($dir.'/'.$name); }
    rmdir($dir.'/quotas'); rmdir($dir); rmdir($web); rmdir($app); rmdir($base);
}
echo "OK: $n identity bootstrap assertions (real assembly, local quota, simulated session persistence)\n";
