<?php
declare(strict_types=1);
require __DIR__.'/../src/Identity/Registration.php';
foreach (['AuthThrottle','FixedWindow','FileRateLimitStore'] as $file) { require __DIR__.'/../src/Security/'.$file.'.php'; }
use Celebritte\Security\{AuthThrottle,FixedWindow,FileRateLimitStore,RateLimitStore};
$n=0;
function checkQuota(bool $ok): void { global $n; ++$n; if (!$ok) { throw new RuntimeException('FAIL quota assertion '.$n); } }
function rejectsQuota(callable $fn,string $type=RuntimeException::class): void { try { $fn(); } catch (Throwable $e) { checkQuota($e instanceof $type); return; } checkQuota(false); }
final class QuotaSpy implements RateLimitStore {
    public array $rules=[];
    public function consume(array $rules): bool { $this->rules=$rules; return true; }
}
$spy=new QuotaSpy(); $gate=new AuthThrottle($spy,str_repeat('k',32));
rejectsQuota(fn()=>new AuthThrottle($spy,'short'),InvalidArgumentException::class);
rejectsQuota(fn()=>$gate->allow('unknown','192.0.2.1'),InvalidArgumentException::class);
rejectsQuota(fn()=>$gate->allow('login','not-an-ip'),InvalidArgumentException::class);
foreach (['login'=>[20,8],'register'=>[8,4],'reset_request'=>[8,3],'verify_issue'=>[8,3],'reset_consume'=>[15,null],'verify_consume'=>[15,null]] as $action=>[$ip,$account]) {
    checkQuota($gate->allow($action,'192.0.2.1','A@example.com'));
    checkQuota(array_slice($spy->rules[0],1)===[120,60] && array_slice($spy->rules[1],1)===[$ip,900]);
    checkQuota($account===null ? count($spy->rules)===2 : array_slice($spy->rules[2],1)===[$account,900]);
}
$gate->allow('login','192.0.2.1','A@example.com'); $rules=$spy->rules;
$gate->allow('login','::ffff:192.0.2.1','a@example.com'); checkQuota($spy->rules===$rules);
$gate->allow('login','192.0.2.2','a@example.com'); checkQuota($spy->rules[1]!==$rules[1] && $spy->rules[2]===$rules[2]);
$gate->allow('login','2001:db8::1','bad'); $v6=$spy->rules;
$gate->allow('login','2001:db8::abcd','different-bad'); checkQuota($spy->rules===$v6);
$gate->allow('login','2001:db8:0:1::1','bad'); checkQuota($spy->rules[1]!==$v6[1]);
$gate->allow('register','192.0.2.1','a@example.com'); checkQuota($spy->rules[0]===$rules[0] && $spy->rules[1]!==$rules[1] && $spy->rules[2]!==$rules[2]);
checkQuota(!str_contains(json_encode($rules),'example.com') && !str_contains(json_encode($rules),'192.0.2.1'));
$a=str_repeat('a',64); $b=str_repeat('b',64); $c=str_repeat('c',64); $empty=['last'=>0,'buckets'=>[]];
$state=$empty;
for ($i=1;$i<=5;++$i) { [$state,$ok]=FixedWindow::charge($state,[[$a,3,60],[$b,2,900]],100); checkQuota($ok===($i<=2)); }
checkQuota($state['buckets'][$a]===[120,3] && $state['buckets'][$b]===[900,2]);
[$state,$ok]=FixedWindow::charge($state,[[$a,3,60],[$b,2,900]],120); checkQuota(!$ok && $state['buckets'][$a]===[180,1]);
[$state,$ok]=FixedWindow::charge($state,[[$a,3,60],[$b,2,900]],900); checkQuota($ok && $state['buckets'][$b]===[1800,1]);
rejectsQuota(fn()=>FixedWindow::charge($state,[[$a,3,60]],899));
foreach ([[[$a,0,60]],[[$a,3,61]],[[$a,3,60],[$a,3,60]],[['bad',3,60]],[]] as $bad) { rejectsQuota(fn()=>FixedWindow::charge($empty,$bad,100)); }
foreach ([['last'=>0,'buckets'=>[$a=>[901,1]]],['last'=>0,'buckets'=>[$a=>[60,-1]]],['last'=>0,'buckets'=>['bad'=>[60,1]]],['last'=>0,'buckets'=>[$a=>[60,1,2]]]] as $bad) { rejectsQuota(fn()=>FixedWindow::charge($bad,[[$a,3,60]],100)); }
[$state,$ok]=FixedWindow::charge($empty,[[$a,3,60],[$b,3,900],[$c,3,900]],100,2); checkQuota(!$ok && count($state['buckets'])===2);
[$state,$ok]=FixedWindow::charge($state,[[$c,3,900]],900,2); checkQuota($ok && count($state['buckets'])===1);
// Real file operations with private synthetic fixtures. No external DB or network.
$dir=sys_get_temp_dir().'/cele-quota-'.bin2hex(random_bytes(12)); mkdir($dir,0700);
$lock=$dir.'/quota.lock'; $path=$dir.'/quota.json';
function initQuota(string $lock,string $path): void { file_put_contents($lock,''); chmod($lock,0600); file_put_contents($path,'{"last":0,"buckets":[]}'); chmod($path,0600); }
try {
    $store=new FileRateLimitStore($dir); rejectsQuota(fn()=>$store->consume([[$a,2,900]])); initQuota($lock,$path);
    checkQuota($store->consume([[$a,2,900]])); checkQuota((new FileRateLimitStore($dir))->consume([[$a,2,900]])); checkQuota(!$store->consume([[$a,2,900]]));
    checkQuota((fileperms($path)&0777)===0600 && count(glob($dir.'/*.tmp'))===0);
    $saved=file_get_contents($path); file_put_contents($path,'broken'); rejectsQuota(fn()=>$store->consume([[$a,2,900]])); checkQuota(file_get_contents($path)==='broken'); file_put_contents($path,$saved);
    chmod($path,0644); rejectsQuota(fn()=>$store->consume([[$a,2,900]])); chmod($path,0600);
    chmod($dir,0755); rejectsQuota(fn()=>$store->consume([[$a,2,900]])); chmod($dir,0700);
    $h=fopen($lock,'rb'); flock($h,LOCK_EX); rejectsQuota(fn()=>$store->consume([[$a,2,900]])); flock($h,LOCK_UN); fclose($h);
    rename($path,$path.'.bak'); symlink($path.'.bak',$path); rejectsQuota(fn()=>$store->consume([[$a,2,900]])); unlink($path); rename($path.'.bak',$path);
    initQuota($lock,$path);
    // A timed-out acquisition never charged a quota. Retry ONLY that exact pre-charge failure
    // in this synthetic stress test, not in HTTP authentication or after an uncertain write.
    if (!function_exists('pcntl_fork')) throw new RuntimeException('Parallel quota QA requires pcntl');
    // Bound the wait for a fresh window; never silently skip near the boundary.
    $remaining=900-time()%900;
    if ($remaining<=20) sleep($remaining+1);
    $pids=[];$codes=[];$forkFailed=false;
    try {
        for ($i=0;$i<16;++$i) {
            $pid=pcntl_fork();
            if ($pid===-1) {$forkFailed=true;break;}
            if ($pid===0) {
                for ($attempt=0;$attempt<5;++$attempt) {
                    try {exit((new FileRateLimitStore($dir))->consume([[$a,8,900]])?10:11);}
                    catch (Throwable $e) {
                        if ($e instanceof RuntimeException && $e->getMessage()==='Quota lock unavailable' && $attempt<4) {usleep(10000*($i+1));continue;}
                        fwrite(STDERR,'Synthetic quota child failed: '.$e->getMessage().PHP_EOL);exit(12);
                    }
                }
                exit(12);
            }
            $pids[]=$pid;
        }
    } finally {
        // Reap every started worker BEFORE assertions or deletion of shared fixture files.
        foreach ($pids as $pid) {
            do {$wait=pcntl_waitpid($pid,$status);} while ($wait===-1 && pcntl_get_last_error()===PCNTL_EINTR);
            $codes[]=($wait===$pid && pcntl_wifexited($status))?pcntl_wexitstatus($status):null;
        }
    }
    checkQuota(!$forkFailed && count($codes)===16);
    $yes=0;$no=0;
    foreach ($codes as $code) {checkQuota(in_array($code,[10,11],true));$yes+=(int)($code===10);$no+=(int)($code===11);}
    checkQuota($yes===8 && $no===8);
    $persisted=json_decode(file_get_contents($path),true,8,JSON_THROW_ON_ERROR);
    checkQuota($persisted['buckets'][$a][1]===8 && count(glob($dir.'/*.tmp'))===0);
    echo "Parallel quota: $yes allowed, $no denied\n";
} finally { foreach (glob($dir.'/*') as $file) { unlink($file); } rmdir($dir); }
echo "OK: $n rate limit assertions\n";
