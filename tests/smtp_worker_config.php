<?php
declare(strict_types=1);
foreach (['Security/AuthThrottle','Security/FixedWindow','Security/FileRateLimitStore','Event/OrganizerOutboxWorker','Event/ImplicitTlsSmtpTransport','Event/QuotaLimitedOrganizerOutbox','Infrastructure/SmtpWorkerConfig'] as $file) require __DIR__.'/../src/'.$file.'.php';
use Celebritte\Event\{OrganizerOutboxStore,QuotaLimitedOrganizerOutbox};
use Celebritte\Infrastructure\SmtpWorkerConfig;
use Celebritte\Security\{RateLimitStore,FileRateLimitStore};
$n=0;
function check(bool $ok): void { global $n; if (!$ok) throw new RuntimeException('Assertion failed at '.($n+1)); ++$n; }
function rejected(callable $call): void { try { $call(); throw new LogicException('Expected rejection'); } catch (RuntimeException|InvalidArgumentException $ex) { check(true); } }
function privateFile(string $path,string $data): void { file_put_contents($path,$data); chmod($path,0600); }
$root=sys_get_temp_dir().'/celeb-worker-'.bin2hex(random_bytes(10)); mkdir($root,0700);
try {
    foreach (['web','app','private','private/quotas'] as $dir) mkdir($root.'/'.$dir,0700);
    $dir=$root.'/private'; $json=$dir.'/smtp.json';
    foreach (['worker.lock','quotas/quota.lock'] as $file) privateFile($dir.'/'.$file,'');
    privateFile($dir.'/quotas/quota.json','{"last":0,"buckets":[]}');
    $data=['enabled'=>false,'host'=>'smtp.example.invalid','port'=>465,'sender'=>'sender@example.invalid','username'=>'synthetic-user','password'=>'synthetic-password','timeoutSeconds'=>30,'batchLimit'=>10,'perMinute'=>10,'perQuarterHour'=>30];
    $load=static fn()=>SmtpWorkerConfig::load($dir,$root.'/web',$root.'/app');
    $put=static fn($v)=>privateFile($json,json_encode($v,JSON_THROW_ON_ERROR));
    $put($data); $config=$load(); check(!$config->enabled && $config->batchLimit===10 && $config->perMinute===10 && $config->perQuarterHour===30);
    $calls=0; rejected(fn()=>$config->exclusively(function() use (&$calls){++$calls;})); check($calls===0);
    $put(array_replace($data,['enabled'=>true])); $config=$load(); check($config->enabled);
    check($config->exclusively(fn()=>'ok')==='ok');
    check($config->exclusively(function() use ($config){rejected(fn()=>$config->exclusively(fn()=>false));return true;}));
    rejected(fn()=>$config->exclusively(fn()=>throw new RuntimeException('synthetic')));check($config->exclusively(fn()=>true));
    ob_start();var_dump($config,$config->transport());$debug=ob_get_clean();check(!str_contains($debug,'synthetic-password')&&!str_contains($debug,'synthetic-user'));
    foreach ([$config,$config->transport()] as $object) {try {serialize($object);throw new RuntimeException('Expected rejection');} catch (LogicException) {check(true);}}
    foreach (['enabled'=>1,'host'=>'tls://example.invalid','port'=>'465','sender'=>"a@example.invalid\r\n",'username'=>'','password'=>'','timeoutSeconds'=>46,'batchLimit'=>21,'perMinute'=>0,'perQuarterHour'=>9] as $key=>$bad) {$put(array_replace($data,[$key=>$bad]));rejected($load);}
    $put($data+['extra'=>true]);rejected($load);$missing=$data;unset($missing['enabled']);$put($missing);rejected($load);
    privateFile($json,'{');rejected($load);privateFile($json,str_repeat('x',8193));rejected($load);$put($data);
    chmod($json,0644);rejected($load);chmod($json,0600);
    rename($json,$dir.'/saved.json');symlink($dir.'/saved.json',$json);rejected($load);unlink($json);rename($dir.'/saved.json',$json);
    link($json,$dir.'/other.json');rejected($load);unlink($dir.'/other.json');
    chmod($dir,0755);rejected($load);chmod($dir,0700);
    chmod($dir.'/quotas',0755);rejected($load);chmod($dir.'/quotas',0700);
    chmod($dir.'/worker.lock',0644);rejected($load);chmod($dir.'/worker.lock',0600);
    rejected(fn()=>SmtpWorkerConfig::load($dir,$root.'/web',$root));
    rejected(fn()=>SmtpWorkerConfig::load($dir.'/../private',$root.'/web',$root.'/app'));
    check(!$load()->enabled);
    // Dedicated real file-backed quota survives reconstruction of the store; no SMTP here.
    $id=hash('sha256','celebritte-outbox-global-quarter-v1'); $quotaDir=$dir.'/quotas';
    $now=time(); $expiry=intdiv($now,900)*900+900;
    privateFile($quotaDir.'/quota.json',json_encode(['last'=>$now,'buckets'=>[$id=>[$expiry,30]]],JSON_THROW_ON_ERROR));
    // Avoid a flaky wall-clock boundary: verify the file-store budget with a stable quarter window.
    if ($expiry-$now<=1) { sleep(2); $now=time(); $expiry=intdiv($now,900)*900+900; privateFile($quotaDir.'/quota.json',json_encode(['last'=>$now,'buckets'=>[$id=>[$expiry,30]]],JSON_THROW_ON_ERROR)); }
    check(!(new FileRateLimitStore($quotaDir))->consume([[$id,30,900]]));
    check(!(new FileRateLimitStore($quotaDir))->consume([[$id,30,900]]));
    $saved=json_decode(file_get_contents($quotaDir.'/quota.json'),true,8,JSON_THROW_ON_ERROR);
    check($saved['buckets'][$id]===[$expiry,30]);
    check((fileperms($quotaDir.'/quota.json')&0777)===0600 && glob($quotaDir.'/quota-*.tmp')===[]);
} finally {
    if (is_dir($root)) { $items=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root,FilesystemIterator::SKIP_DOTS),RecursiveIteratorIterator::CHILD_FIRST);foreach ($items as $file) {if ($file->isDir()&&!$file->isLink()) rmdir($file->getPathname());else unlink($file->getPathname());} rmdir($root); }
}
final class QuotaFixture implements RateLimitStore {public array $rules=[];public bool $allow=true;public bool $fail=false;public function consume(array $rules): bool {$this->rules[]=$rules;if ($this->fail) throw new RuntimeException('quota unavailable');return $this->allow;}}
final class OutboxFixture implements OrganizerOutboxStore {
    public array $calls=[];
    public function claim(): ?array {$this->calls[]='claim';return ['synthetic'=>true];}
    public function eligible(string $key,int $generation,int $attempt): bool {$this->calls[]='eligible';return true;}
    public function complete(string $key,int $generation,int $attempt,string $result): bool {$this->calls[]='complete';return true;}
    public function quarantineExpired(): int {$this->calls[]='quarantine';return 3;}
}
$q=new QuotaFixture();$inner=new OutboxFixture();$store=new QuotaLimitedOrganizerOutbox($inner,$q,10,30);
check($store->claim()===['synthetic'=>true] && !$store->limited() && $inner->calls===['claim']);
check($q->rules[0]===[[hash('sha256','celebritte-outbox-global-minute-v1'),10,60],[hash('sha256','celebritte-outbox-global-quarter-v1'),30,900]]);
$q->allow=false;check($store->claim()===null && $store->limited());check($store->claim()===null && count($q->rules)===2 && $inner->calls===['claim']);
check($store->eligible('key',1,1)&&$store->complete('key',1,1,'accepted')&&$store->quarantineExpired()===3);
check($inner->calls===['claim','eligible','complete','quarantine']);
$q->fail=true;$other=new QuotaLimitedOrganizerOutbox($inner,$q,10,30);rejected(fn()=>$other->claim());check(count($inner->calls)===4);
foreach ([[0,30],[21,30],[10,9],[10,121]] as [$a,$b]) rejected(fn()=>new QuotaLimitedOrganizerOutbox($inner,$q,$a,$b));
echo "$n SMTP worker configuration and quota checks passed\n";
