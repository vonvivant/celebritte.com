<?php
declare(strict_types=1);

// Loopback-only fixture. Never copy this file or its synthetic account into a public deployment.
use Celebritte\Http\{IdentityEmitter,IdentityWire};
use Celebritte\Identity\{Credentials,PasswordSessionStore};
use Celebritte\Infrastructure\{IdentityBootstrap,IdentityConfig};

$root=getenv('CELEBRITTE_HTTP_LAB');
if ($root===false || $root==='' || realpath($root)!==$root || !is_dir($root) || (fileperms($root)&0777)!==0700) { exit(1); }
if (PHP_SAPI!=='cli' && (PHP_SAPI!=='cli-server' || ($_SERVER['REMOTE_ADDR']??'')!=='127.0.0.1' || ($_SERVER['DOCUMENT_ROOT']??'')!==$root.'/web')) { exit(1); }
require_once __DIR__.'/../../src/identity-runtime.php';

function labWrite(string $path,string $value): void
{
    if (file_put_contents($path,$value,LOCK_EX)!==strlen($value) || !chmod($path,0600)) { throw new RuntimeException('Lab write failed'); }
}
if (PHP_SAPI==='cli') {
    if (($argv[1]??'')!=='init' || count($argv)!==2) { exit(1); }
    umask(0077);
    foreach (['web','private','private/quotas'] as $dir) { if (!mkdir($root.'/'.$dir,0700)) { exit(1); } }
    labWrite($root.'/private/csrf.hex',bin2hex(random_bytes(32))."\n");
    labWrite($root.'/private/quota.hex',bin2hex(random_bytes(32))."\n");
    labWrite($root.'/private/dummy.hash',Credentials::hashPassword(bin2hex(random_bytes(32)))."\n");
    labWrite($root.'/private/quotas/quota.lock','');
    labWrite($root.'/private/quotas/quota.json','{"last":0,"buckets":[]}');
    labWrite($root.'/account.hash',Credentials::hashPassword('synthetic lab password'));
    labWrite($root.'/session.digest','');
    exit;
}

// Sequential test persistence across PHP requests, not a transactional session store.
final class LabSessionStore implements PasswordSessionStore
{
    public function __construct(private readonly string $root) {}
    public function candidate(string $emailKey): ?array
    {
        $state=json_decode(file_get_contents($this->root.'/private/quotas/quota.json'),true,8,JSON_THROW_ON_ERROR);
        if (count($state['buckets'])<3) { throw new RuntimeException('Quota not persisted'); }
        return $emailKey==='owner@example.com'?['userId'=>str_repeat('a',32),'passwordHash'=>file_get_contents($this->root.'/account.hash')]:null;
    }
    public function issue(string $userId,string $expectedHash,string $digest): bool
    {
        if ($userId!==str_repeat('a',32) || !hash_equals(file_get_contents($this->root.'/account.hash'),$expectedHash)) { return false; }
        labWrite($this->root.'/session.digest',bin2hex($digest)); return true;
    }
    public function resolve(string $digest): ?string
    { return hash_equals(file_get_contents($this->root.'/session.digest'),bin2hex($digest))?str_repeat('a',32):null; }
    public function revoke(string $digest): void
    { if ($this->resolve($digest)!==null) { labWrite($this->root.'/session.digest',''); } }
}
try {
    $config=IdentityConfig::load($root.'/private',$root.'/web',dirname(__DIR__,2));
    $router=IdentityBootstrap::assemble($config,new LabSessionStore($root));
    // Only TLS is synthetic: method, URI, Host, origin, peer, body and cookies come from HTTP.
    $server=$_SERVER; $server['HTTPS']='on';
    $input=fopen('php://input','rb');
    try { $response=$router->route($server,$input,'es',time()); } finally { fclose($input); }
} catch (Throwable) { $response=IdentityWire::reject(503); }
IdentityEmitter::emit($response);
