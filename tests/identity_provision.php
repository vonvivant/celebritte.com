<?php
declare(strict_types=1);
require_once __DIR__.'/../src/identity-runtime.php';
require_once __DIR__.'/../src/Infrastructure/IdentityProvisioner.php';
use Celebritte\Infrastructure\{IdentityProvisioner,IdentityConfig};
use Celebritte\Identity\Credentials;
$n=0;
function checkProvision(bool $ok): void { global $n; ++$n; if (!$ok) { throw new RuntimeException('FAIL provision assertion '.$n); } }
function rejectProvision(callable $fn): void { try { $fn(); } catch (RuntimeException) { checkProvision(true); return; } checkProvision(false); }
function removeProvision(string $p): void { if (is_link($p) || !is_dir($p)) { unlink($p); return; } foreach (scandir($p) as $name) { if ($name!=='.' && $name!=='..') { removeProvision($p.'/'.$name); } } rmdir($p); }
$base=sys_get_temp_dir().'/cele-provision-'.bin2hex(random_bytes(12)); mkdir($base,0700);
$web=$base.'/web'; $app=$base.'/app'; $parent=$base.'/private'; $dest=$parent.'/identity';
foreach ([$web,$app,$parent] as $p) { mkdir($p,0700); }
try {
    foreach ([$web.'/identity',$app.'/identity',$parent.'/../identity',$parent.'/bad.name',$parent.'/missing/identity',$parent] as $bad) {
        rejectProvision(fn()=>IdentityProvisioner::create($bad,$web,$app));
    }
    checkProvision(!file_exists($web.'/identity') && !file_exists($app.'/identity'));
    chmod($parent,0755); rejectProvision(fn()=>IdentityProvisioner::create($dest,$web,$app)); chmod($parent,0700);
    checkProvision(!file_exists($dest));
    symlink($parent,$base.'/alias'); rejectProvision(fn()=>IdentityProvisioner::create($base.'/alias/identity',$web,$app));
    symlink($base.'/missing',$dest); rejectProvision(fn()=>IdentityProvisioner::create($dest,$web,$app)); checkProvision(is_link($dest)); unlink($dest);
    $mask=umask(); IdentityProvisioner::create($dest,$web,$app); checkProvision(umask()===$mask);
    $c=IdentityConfig::load($dest,$web,$app);
    checkProvision(strlen($c->csrfKey())===32 && strlen($c->quotaKey())===32 && $c->csrfKey()!==$c->quotaKey());
    checkProvision(!Credentials::needsRehash($c->dummyHash()));
    foreach ([$dest,$dest.'/quotas'] as $p) { checkProvision((fileperms($p)&0777)===0700); }
    $paths=['csrf.hex','quota.hex','dummy.hash','quotas/quota.lock','quotas/quota.json']; $before=[];
    foreach ($paths as $p) { checkProvision((fileperms($dest.'/'.$p)&0777)===0600); $before[$p]=hash_file('sha256',$dest.'/'.$p); }
    checkProvision(file_get_contents($dest.'/quotas/quota.json')==='{"last":0,"buckets":[]}');
    checkProvision(filesize($dest.'/quotas/quota.lock')===0);
    rejectProvision(fn()=>IdentityProvisioner::create($dest,$web,$app));
    foreach ($before as $p=>$digest) { checkProvision(hash_file('sha256',$dest.'/'.$p)===$digest); }
    $partial=$parent.'/partial'; mkdir($partial,0700); file_put_contents($partial.'/marker','retain');
    rejectProvision(fn()=>IdentityProvisioner::create($partial,$web,$app)); checkProvision(file_get_contents($partial.'/marker')==='retain');
    $other=$parent.'/other'; IdentityProvisioner::create($other,$web,$app); $d=IdentityConfig::load($other,$web,$app);
    checkProvision($c->csrfKey()!==$d->csrfKey() && $c->quotaKey()!==$d->quotaKey() && $c->dummyHash()!==$d->dummyHash());
} finally { removeProvision($base); }
echo "OK: $n identity provisioning assertions\n";
