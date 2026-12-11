<?php
declare(strict_types=1);
namespace Celebritte\Infrastructure;

/** Offline authenticated backup of one explicit artifact, not a database snapshotter. */
final class BackupEnvelope
{
    private const MAGIC = "CELEBRITTE-BACKUP-1\n";
    public const MAX_BYTES = 16777216;
    private const STREAM_MAGIC = "CELEBRITTE-BACKUP-2\n";
    private const CHUNK = 65536;
    public const MAX_STREAM_BYTES = 1073741824;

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

    /** V2: fixed authenticated chunks, including a final short (possibly empty) record. */
    public static function backupStream(string $keyPath,string $source,string $destination): void
    {
        $key=self::key($keyPath);
        try {
            self::stage($destination,static function($out) use ($key,$source): void {
                self::source($source,self::MAX_STREAM_BYTES,static function($in,int $remaining) use ($key,$out): void {
                    [$state,$header]=sodium_crypto_secretstream_xchacha20poly1305_init_push($key);
                    try {
                        self::write($out,self::STREAM_MAGIC.$header);
                        while ($remaining>=self::CHUNK) {
                            $plain=self::exact($in,self::CHUNK); $remaining-=self::CHUNK;
                            self::write($out,sodium_crypto_secretstream_xchacha20poly1305_push($state,$plain,self::STREAM_MAGIC,SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_MESSAGE));
                        }
                        self::write($out,sodium_crypto_secretstream_xchacha20poly1305_push($state,self::exact($in,$remaining),self::STREAM_MAGIC,SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_FINAL));
                    } finally { sodium_memzero($state); }
                });
            });
        } finally { sodium_memzero($key); }
    }

    /** Plaintext staging is private and is published only after the final tag and EOF validate. */
    public static function restoreStream(string $keyPath,string $source,string $destination): void
    {
        self::stage($destination,static fn($out)=>self::decodeStream($keyPath,$source,$out));
    }

    /** Verification authenticates every frame without writing a plaintext artifact. */
    public static function verifyStream(string $keyPath,string $source): void
    {
        self::decodeStream($keyPath,$source,null);
    }

    private static function decodeStream(string $keyPath,string $source,mixed $out): void
    {
        $key=self::key($keyPath);
        try {
            $overhead=SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_ABYTES;
            $prefix=strlen(self::STREAM_MAGIC)+SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_HEADERBYTES;
            $limit=$prefix+self::MAX_STREAM_BYTES+(intdiv(self::MAX_STREAM_BYTES,self::CHUNK)+1)*$overhead;
            self::source($source,$limit,static function($in,int $size) use ($key,$out,$prefix,$overhead): void {
                if ($size<$prefix+$overhead || self::exact($in,strlen(self::STREAM_MAGIC))!==self::STREAM_MAGIC) throw new \RuntimeException('Unsupported streaming backup');
                $header=self::exact($in,SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_HEADERBYTES);
                $state=sodium_crypto_secretstream_xchacha20poly1305_init_pull($header,$key);
                try {
                    $remaining=$size-$prefix; $full=self::CHUNK+$overhead; $total=0;
                    // Full records must be MESSAGE; a short final record is mandatory even for exact multiples.
                    if ($remaining%$full<$overhead) throw new \RuntimeException('Invalid streaming frame length');
                    while ($remaining>0) {
                        $length=min($full,$remaining); $remaining-=$length;
                        $frame=sodium_crypto_secretstream_xchacha20poly1305_pull($state,self::exact($in,$length),self::STREAM_MAGIC);
                        $tag=$remaining===0?SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_FINAL:SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_MESSAGE;
                        if ($frame===false || $frame[1]!==$tag || strlen($frame[0])!==$length-$overhead) throw new \RuntimeException('Streaming backup authentication failed');
                        $total+=strlen($frame[0]);
                        if ($total>self::MAX_STREAM_BYTES) throw new \RuntimeException('Streaming artifact exceeds limit');
                        if ($out!==null) self::write($out,$frame[0]);
                    }
                } finally { sodium_memzero($state); }
            });
        } finally { sodium_memzero($key); }
    }

    /** Open one quiescent regular file and confirm exact consumption and identity before publication. */
    private static function source(string $path,int $limit,callable $consume): void
    {
        self::parent($path); clearstatcache(true,$path);
        $before=@lstat($path);
        if ($before===false || !in_array($before['mode']&0177777,[0100400,0100600],true) || $before['nlink']!==1 || $before['size']<0 || $before['size']>$limit) throw new \RuntimeException('Invalid private artifact');
        $in=@fopen($path,'rb');
        if ($in===false) throw new \RuntimeException('Artifact unavailable');
        try {
            $opened=fstat($in);
            if ($opened===false || !self::same($before,$opened)) throw new \RuntimeException('Artifact changed');
            $consume($in,$opened['size']);
            if (ftell($in)!==$opened['size'] || fread($in,1)!=='' || !feof($in)) throw new \RuntimeException('Artifact length changed');
            $after=fstat($in);
            if ($after===false || !self::same($opened,$after)) throw new \RuntimeException('Artifact changed');
        } finally { fclose($in); }
    }

    private static function exact(mixed $in,int $length): string
    {
        $data='';
        while (strlen($data)<$length) {
            $part=fread($in,$length-strlen($data));
            if ($part===false || $part==='') throw new \RuntimeException('Truncated artifact');
            $data.=$part;
        }
        return $data;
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

    private static function publish(string $path,#[\SensitiveParameter] string $data): void
    {
        self::stage($path,static fn($out)=>self::write($out,$data));
    }

    private static function write(mixed $out,#[\SensitiveParameter] string $data): void
    {
        $offset=0; $length=strlen($data);
        while ($offset<$length) {
            $written=fwrite($out,substr($data,$offset,65536));
            if ($written===false || $written===0) throw new \RuntimeException('Artifact write failed');
            $offset+=$written;
        }
    }

    /** Stage privately, flush, then publish by exclusive hard link; never rename over a destination. */
    private static function stage(string $path,callable $produce): void
    {
        $parent=self::parent($path);
        clearstatcache(true,$path);
        if (@lstat($path)!==false) throw new \RuntimeException('Destination exists');
        $temporary=$parent.'/.backup-'.bin2hex(random_bytes(16));
        $oldMask=umask(0077);
        try { $stream=@fopen($temporary,'xb'); } finally { umask($oldMask); }
        if ($stream===false) throw new \RuntimeException('Cannot stage artifact');
        try {
            $produce($stream);
            if (!fflush($stream) || !fsync($stream)) throw new \RuntimeException('Artifact flush failed');
            if (!@link($temporary,$path)) throw new \RuntimeException('Exclusive publication failed');
        } finally { fclose($stream); @unlink($temporary); }
    }
}
