<?php
declare(strict_types=1);
namespace Celebritte\Infrastructure;

use Celebritte\Event\ImplicitTlsSmtpTransport;

/** Fixed private CLI layout. Configuration is never derived from HTTP or command-line secrets. */
final readonly class SmtpWorkerConfig
{
    private function __construct(private string $directory,private int $owner,public bool $enabled,
        public int $batchLimit,public int $perMinute,public int $perQuarterHour,
        private ImplicitTlsSmtpTransport $transport) {}

    public static function load(string $directory,string $webRoot,string $appRoot): self
    {
        clearstatcache();
        $web=realpath($webRoot); $app=realpath($appRoot);
        if ($web===false || $app===false || !is_dir($web) || !is_dir($app)) throw new \RuntimeException('Invalid application roots');
        foreach ([$web,$app] as $root) if (self::within($directory,$root) || self::within($root,$directory)) throw new \RuntimeException('Worker configuration overlaps application roots');
        $owner=self::privateDirectory($directory);
        if (self::privateDirectory($directory.'/quotas')!==$owner || !is_writable($directory.'/quotas')) throw new \RuntimeException('Invalid worker quota directory');
        $handle=self::open($directory.'/smtp.json',$owner,8192);
        try {
            $before=fstat($handle); $raw=stream_get_contents($handle,8193); $after=fstat($handle);
            if ($before===false || $after===false || $raw===false || strlen($raw)!==$before['size'] || strlen($raw)>8192 || !self::same($before,$after)) throw new \RuntimeException('Worker configuration changed');
            try { $data=json_decode($raw,true,8,JSON_THROW_ON_ERROR); } catch (\JsonException) { throw new \RuntimeException('Invalid worker JSON'); }
        } finally { fclose($handle); }
        $keys=['enabled','host','port','sender','username','password','timeoutSeconds','batchLimit','perMinute','perQuarterHour'];
        if (!is_array($data) || count($data)!==count($keys) || array_diff($keys,array_keys($data)) || !is_bool($data['enabled'])
            || !is_string($data['host']) || !is_int($data['port']) || !is_string($data['sender']) || !is_string($data['username']) || !is_string($data['password'])
            || !is_int($data['timeoutSeconds']) || !is_int($data['batchLimit']) || $data['batchLimit']<1 || $data['batchLimit']>20
            || !is_int($data['perMinute']) || $data['perMinute']<1 || $data['perMinute']>20
            || !is_int($data['perQuarterHour']) || $data['perQuarterHour']<$data['perMinute'] || $data['perQuarterHour']>120) throw new \RuntimeException('Invalid worker configuration');
        // Use the system CA store; no per-request CA or insecure mode.
        $transport=new ImplicitTlsSmtpTransport($data['host'],$data['port'],$data['sender'],$data['username'],$data['password'],null,$data['timeoutSeconds']);
        foreach (['worker.lock','quotas/quota.lock','quotas/quota.json'] as $file) fclose(self::open($directory.'/'.$file,$owner,1048576));
        return new self($directory,$owner,$data['enabled'],$data['batchLimit'],$data['perMinute'],$data['perQuarterHour'],$transport);
    }

    /** Nonblocking stable lock across the complete batch; no lock-file replacement or cleanup. */
    public function exclusively(callable $run): mixed
    {
        if (!$this->enabled) throw new \RuntimeException('Worker disabled');
        if (self::privateDirectory($this->directory)!==$this->owner) throw new \RuntimeException('Worker directory changed');
        $lock=self::open($this->directory.'/worker.lock',$this->owner,1048576); $held=false;
        try {
            if (!flock($lock,LOCK_EX|LOCK_NB)) throw new \RuntimeException('Worker already running');
            $held=true; return $run();
        } finally { if ($held) flock($lock,LOCK_UN); fclose($lock); }
    }
    public function transport(): ImplicitTlsSmtpTransport { return $this->transport; }
    public function quotaDirectory(): string { return $this->directory.'/quotas'; }
    public function __debugInfo(): array { return ['worker'=>'[redacted]']; }
    public function __serialize(): array { throw new \LogicException('Worker configuration cannot be serialized'); }
    private static function within(string $path,string $root): bool { return $path===$root || str_starts_with($path,rtrim($root,'/').'/'); }
    private static function privateDirectory(string $path): int
    {
        clearstatcache(true,$path); $stat=@lstat($path);
        if ($stat===false || realpath($path)!==$path || ($stat['mode']&0177777)!==0040700) throw new \RuntimeException('Private worker directory required');
        return $stat['uid'];
    }
    private static function same(array $a,array $b): bool
    {
        foreach (['dev','ino','uid','gid','mode','nlink','size','mtime','ctime'] as $field) if ($a[$field]!==$b[$field]) return false;
        return true;
    }
    private static function open(string $path,int $owner,int $max)
    {
        clearstatcache(true,$path); $before=@lstat($path);
        if ($before===false || $before['uid']!==$owner || $before['nlink']!==1 || !in_array($before['mode']&0177777,[0100400,0100600],true) || $before['size']>$max) throw new \RuntimeException('Unsafe worker file');
        $handle=@fopen($path,'rb'); if ($handle===false) throw new \RuntimeException('Worker file unavailable');
        $opened=fstat($handle);
        if ($opened===false || !self::same($before,$opened)) { fclose($handle); throw new \RuntimeException('Worker file changed'); }
        return $handle;
    }
}
