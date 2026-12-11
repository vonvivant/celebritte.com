<?php
declare(strict_types=1);
namespace Celebritte\Infrastructure;

/** Offline authenticated backup of one explicit artifact, not a database snapshotter. */
final class BackupEnvelope
{
    private const MAGIC = "CELEBRITTE-BACKUP-1\n";
    public const MAX_BYTES = 16777216;

    /** The key is independent of application secrets; never store it with the backup. */
    public static function keygen(string $destination): void
    {
        self::publish($destination,random_bytes(SODIUM_CRYPTO_SECRETBOX_KEYBYTES));
    }

    public static function backup(string $keyPath,string $source,string $destination): void
    {
        $key=self::key($keyPath);
        try {
            $plain=self::read($source,self::MAX_BYTES);
            $nonce=random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
            // Bind the format/version inside the authenticated payload as well as outside it.
            $encrypted=sodium_crypto_secretbox(self::MAGIC.$plain,$nonce,$key);
            self::publish($destination,self::MAGIC.$nonce.$encrypted);
        } finally { sodium_memzero($key); }
    }

    /** Authenticate before creating any output. Restores never overwrite existing data. */
    public static function restore(string $keyPath,string $source,string $destination): void
    {
        $plain=self::decrypt($keyPath,$source);
        self::publish($destination,$plain);
    }

    /** A successful check proves authenticity, not SQL consistency or recovery completeness. */
    public static function verify(string $keyPath,string $source): void
    {
        self::decrypt($keyPath,$source);
    }

    private static function decrypt(string $keyPath,string $source): string
    {
        $key=self::key($keyPath);
        try {
            $header=strlen(self::MAGIC); $nonceSize=SODIUM_CRYPTO_SECRETBOX_NONCEBYTES;
            $minimum=2*$header+$nonceSize+SODIUM_CRYPTO_SECRETBOX_MACBYTES;
            $encoded=self::read($source,self::MAX_BYTES+$minimum);
            if (strlen($encoded)<$minimum || !str_starts_with($encoded,self::MAGIC)) throw new \RuntimeException('Unsupported backup');
            $plain=sodium_crypto_secretbox_open(substr($encoded,$header+$nonceSize),substr($encoded,$header,$nonceSize),$key);
            if ($plain===false || !str_starts_with($plain,self::MAGIC)) throw new \RuntimeException('Backup authentication failed');
            return substr($plain,$header);
        } finally { sodium_memzero($key); }
    }

    private static function key(string $path): string
    {
        $key=self::read($path,SODIUM_CRYPTO_SECRETBOX_KEYBYTES);
        if (strlen($key)!==SODIUM_CRYPTO_SECRETBOX_KEYBYTES) throw new \RuntimeException('Invalid backup key');
        return $key;
    }

    /** Restrict all input/output to canonical paths inside trusted private directories. */
    private static function parent(string $path): string
    {
        if ($path==='' || $path[0]!=='/' || str_contains($path,"\0") || basename($path)==='' || in_array(basename($path),['.','..'],true)) throw new \RuntimeException('Invalid artifact path');
        $parent=dirname($path);
        clearstatcache(true,$parent);
        if (realpath($parent)!==$parent || $path!==$parent.'/'.basename($path)) throw new \RuntimeException('Noncanonical artifact path');
        $stat=@lstat($parent);
        if ($stat===false || ($stat['mode']&0177777)!==0040700) throw new \RuntimeException('Private artifact directory required');
        return $parent;
    }

    private static function read(string $path,int $limit): string
    {
        self::parent($path);
        clearstatcache(true,$path);
        $before=@lstat($path);
        if ($before===false || !in_array($before['mode']&0177777,[0100400,0100600],true) || $before['nlink']!==1 || $before['size']>$limit) throw new \RuntimeException('Invalid private artifact');
        $stream=@fopen($path,'rb');
        if ($stream===false) throw new \RuntimeException('Artifact unavailable');
        try {
            $opened=fstat($stream);
            if ($opened===false || !self::same($before,$opened)) throw new \RuntimeException('Artifact changed');
            $data=stream_get_contents($stream,$limit+1);
            $after=fstat($stream);
            if ($data===false || strlen($data)>$limit || strlen($data)!==$before['size'] || $after===false || !self::same($opened,$after)) throw new \RuntimeException('Artifact changed or too large');
            return $data;
        } finally { fclose($stream); }
    }

    private static function same(array $a,array $b): bool
    {
        foreach (['dev','ino','uid','gid','mode','nlink','size','mtime','ctime'] as $field) if ($a[$field]!==$b[$field]) return false;
        return true;
    }

    /** Stage privately, flush, then publish by exclusive hard link; never rename over a destination. */
    private static function publish(string $path,#[\SensitiveParameter] string $data): void
    {
        $parent=self::parent($path);
        clearstatcache(true,$path);
        if (@lstat($path)!==false) throw new \RuntimeException('Destination exists');
        $temporary=$parent.'/.backup-'.bin2hex(random_bytes(16));
        $oldMask=umask(0077);
        try { $stream=@fopen($temporary,'xb'); } finally { umask($oldMask); }
        if ($stream===false) throw new \RuntimeException('Cannot stage artifact');
        try {
            $offset=0; $length=strlen($data);
            while ($offset<$length) {
                $written=fwrite($stream,substr($data,$offset,65536));
                if ($written===false || $written===0) throw new \RuntimeException('Artifact write failed');
                $offset+=$written;
            }
            if (!fflush($stream) || !fsync($stream)) throw new \RuntimeException('Artifact flush failed');
            if (!@link($temporary,$path)) throw new \RuntimeException('Exclusive publication failed');
        } finally { fclose($stream); @unlink($temporary); }
    }
}
