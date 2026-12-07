<?php
declare(strict_types=1);
require __DIR__.'/../src/Identity/Credentials.php';
require __DIR__.'/../src/Infrastructure/IdentityConfig.php';
use Celebritte\Identity\Credentials;
use Celebritte\Infrastructure\IdentityConfig;
$n=0;
function checkConfig(bool $ok): void { global $n; ++$n; if (!$ok) { throw new RuntimeException('FAIL identity configuration assertion '.$n); } }
function rejectsConfig(callable $fn): void { try { $fn(); } catch (RuntimeException) { checkConfig(true); return; } checkConfig(false); }
$base=sys_get_temp_dir().'/cele-config-'.bin2hex(random_bytes(12));
mkdir($base,0700); $web=$base.'/web'; $app=$base.'/app'; $dir=$base.'/private';
foreach ([$web,$app,$dir,$dir.'/quotas'] as $path) { mkdir($path,0700); }
$csrf=bin2hex(random_bytes(32))."\n"; $quota=bin2hex(random_bytes(32))."\n";
$dummy=Credentials::hashPassword(bin2hex(random_bytes(32)))."\n";
$fixture=['csrf.hex'=>$csrf,'quota.hex'=>$quota,'dummy.hash'=>$dummy,'quotas/quota.lock'=>'','quotas/quota.json'=>'{"last":0,"buckets":[]}'];
function writeConfig(string $path,string $value): void { file_put_contents($path,$value); chmod($path,0600); }
foreach ($fixture as $name=>$value) { writeConfig($dir.'/'.$name,$value); }
$load=fn()=>IdentityConfig::load($dir,$web,$app);
try {
    $config=$load();
    checkConfig($config->csrfKey()===hex2bin(trim($csrf)) && $config->quotaKey()===hex2bin(trim($quota)));
    checkConfig($config->dummyHash()===trim($dummy) && $config->quotaDirectory()===$dir.'/quotas');
    checkConfig(!Credentials::needsRehash($config->dummyHash()));
    ob_start(); var_dump($config); $dump=ob_get_clean();
    checkConfig(!str_contains($dump,trim($dummy)) && !str_contains($dump,$config->csrfKey()) && !str_contains($dump,$dir));
    try { serialize($config); checkConfig(false); } catch (LogicException) { checkConfig(true); }
    foreach ([$dir.'/',$dir.'/../private',$web,$app,$base,$dir.'/missing'] as $bad) { rejectsConfig(fn()=>IdentityConfig::load($bad,$web,$app)); }
    rejectsConfig(fn()=>IdentityConfig::load($dir,$dir.'/quotas',$app));
    rejectsConfig(fn()=>IdentityConfig::load($dir,$web,$dir.'/quotas'));
    chmod($dir,0755); rejectsConfig($load); chmod($dir,0700);
    chmod($dir.'/quotas',0750); rejectsConfig($load); chmod($dir.'/quotas',0700);
    foreach (['csrf.hex','quota.hex','dummy.hash','quotas/quota.lock','quotas/quota.json'] as $name) {
        $path=$dir.'/'.$name;
        chmod($path,0644); rejectsConfig($load); chmod($path,0600);
        rename($path,$path.'.saved'); rejectsConfig($load);
        symlink($path.'.saved',$path); rejectsConfig($load); unlink($path);
        link($path.'.saved',$path); rejectsConfig($load); unlink($path); rename($path.'.saved',$path);
    }
    foreach (['',str_repeat('0',64)."\n",str_repeat('A',64)."\n",trim($csrf),$csrf."\n",$quota] as $bad) {
        writeConfig($dir.'/csrf.hex',$bad); rejectsConfig($load);
    }
    writeConfig($dir.'/csrf.hex',$csrf);
    foreach (['bad',str_replace('m=65536','m=32768',$dummy),str_repeat('x',257),trim($dummy)] as $bad) {
        writeConfig($dir.'/dummy.hash',$bad); rejectsConfig($load);
    }
    writeConfig($dir.'/dummy.hash',$dummy);
    chmod($dir.'/csrf.hex',0400); checkConfig($load()->csrfKey()===$config->csrfKey());
    // Loader never resets or repairs quota state; actual state validation happens at consumption.
    writeConfig($dir.'/quotas/quota.json','corrupt'); $load(); checkConfig(file_get_contents($dir.'/quotas/quota.json')==='corrupt');
    writeConfig($dir.'/quotas/quota.json',str_repeat('x',1048577)); rejectsConfig($load);
    writeConfig($dir.'/quotas/quota.json',$fixture['quotas/quota.json']);
    symlink($dir,$base.'/alias'); rejectsConfig(fn()=>IdentityConfig::load($base.'/alias',$web,$app)); unlink($base.'/alias');
    checkConfig($load()->dummyHash()===$config->dummyHash());
} finally {
    foreach (array_reverse(array_keys($fixture)) as $name) { unlink($dir.'/'.$name); }
    rmdir($dir.'/quotas'); rmdir($dir); rmdir($web); rmdir($app); rmdir($base);
}
echo "OK: $n identity configuration assertions\n";
