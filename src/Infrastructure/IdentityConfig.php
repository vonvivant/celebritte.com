<?php
declare(strict_types=1);
namespace Celebritte\Infrastructure;

use Celebritte\Identity\Credentials;

/** Private fixed-layout configuration. Paths must come from trusted deployment, never HTTP. */
final readonly class IdentityConfig
{
    private function __construct(#[\SensitiveParameter] private string $csrf,
        #[\SensitiveParameter] private string $quota, #[\SensitiveParameter] private string $dummy,
        private string $quotaDirectory) {}

    public static function load(string $directory,string $webRoot,string $appRoot): self
    {
        clearstatcache();
        $web=realpath($webRoot); $app=realpath($appRoot); $dir=realpath($directory);
        if ($web===false || $app===false || !is_dir($web) || !is_dir($app) || $dir===false || $dir!==$directory) {
            throw new \RuntimeException('Invalid private identity location');
        }
        // Disjoint directories in both directions: private root cannot contain a public/app root.
        foreach ([$web,$app] as $root) {
            if (self::within($dir,$root) || self::within($root,$dir)) { throw new \RuntimeException('Identity location overlaps application roots'); }
        }
        $owner=self::privateDirectory($dir);
        $csrf=self::read($dir.'/csrf.hex',$owner,65);
        $quota=self::read($dir.'/quota.hex',$owner,65);
        if (preg_match('/\A[0-9a-f]{64}\n\z/D',$csrf)!==1 || preg_match('/\A[0-9a-f]{64}\n\z/D',$quota)!==1
            || hash_equals($csrf,$quota) || $csrf===str_repeat('0',64)."\n" || $quota===str_repeat('0',64)."\n") {
            throw new \RuntimeException('Invalid or reused identity keys');
        }
        $dummy=self::read($dir.'/dummy.hash',$owner,256);
        // Exact current Argon2id PHC shape; validate cost via Credentials, without hashing on boot.
        if (preg_match('~\A\$argon2id\$v=19\$m=65536,t=3,p=1\$[A-Za-z0-9+/]{22}\$[A-Za-z0-9+/]{43}\n\z~D',$dummy)!==1
            || Credentials::needsRehash(substr($dummy,0,-1))) { throw new \RuntimeException('Invalid dummy hash'); }
        $quotaDir=$dir.'/quotas';
        if (self::privateDirectory($quotaDir)!==$owner || !is_writable($quotaDir)) { throw new \RuntimeException('Invalid quota directory'); }
        // Existence and permissions only here; FileRateLimitStore validates state under its lock.
        self::inspect($quotaDir.'/quota.lock',$owner,1048576);
        self::inspect($quotaDir.'/quota.json',$owner,1048576);
        return new self(hex2bin(substr($csrf,0,-1)),hex2bin(substr($quota,0,-1)),substr($dummy,0,-1),$quotaDir);
    }

    private static function within(string $path,string $root): bool
    { return $path===$root || str_starts_with($path,rtrim($root,DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR); }

    private static function privateDirectory(string $path): int
    {
        $stat=@lstat($path);
        if ($stat===false || realpath($path)!==$path || ($stat['mode']&0170777)!==0040700) { throw new \RuntimeException('Unsafe private identity directory'); }
        return $stat['uid'];
    }

    private static function open(string $path,int $owner,int $max)
    {
        clearstatcache(true,$path);
        $before=@lstat($path);
        if ($before===false || ($before['mode']&0170000)!==0100000 || $before['nlink']!==1) { throw new \RuntimeException('Unsafe identity file'); }
        $handle=@fopen($path,'rb');
        if ($handle===false) { throw new \RuntimeException('Identity file unavailable'); }
        $stat=fstat($handle);
        if ($stat===false || $stat['dev']!==$before['dev'] || $stat['ino']!==$before['ino'] || $stat['uid']!==$owner
            || ($stat['mode']&0170000)!==0100000 || !in_array($stat['mode']&0777,[0400,0600],true) || $stat['nlink']!==1 || $stat['size']>$max) {
            fclose($handle); throw new \RuntimeException('Unsafe identity file metadata');
        }
        return $handle;
    }
    private static function inspect(string $path,int $owner,int $max): void { fclose(self::open($path,$owner,$max)); }
    private static function read(string $path,int $owner,int $max): string
    {
        $handle=self::open($path,$owner,$max);
        try { $raw=stream_get_contents($handle,$max+1); }
        finally { fclose($handle); }
        if ($raw===false || strlen($raw)>$max) { throw new \RuntimeException('Invalid identity file length'); }
        return $raw;
    }

    /** Only trusted assembly code may obtain these values. Do not log or serialize. */
    public function csrfKey(): string { return $this->csrf; }
    public function quotaKey(): string { return $this->quota; }
    public function dummyHash(): string { return $this->dummy; }
    public function quotaDirectory(): string { return $this->quotaDirectory; }
    public function __debugInfo(): array { return ['configuration'=>'[redacted]']; }
    public function __serialize(): array { throw new \LogicException('Identity configuration cannot be serialized'); }
}
