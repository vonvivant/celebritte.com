<?php
declare(strict_types=1);
namespace Celebritte\Infrastructure;

/** Read-only inventory for the locked release, not a deployment or activation gate. */
final class ReleaseLayout
{
    public static function verify(string $appRoot,string $webRoot): void
    {
        clearstatcache();
        if (realpath($appRoot)!==$appRoot || realpath($webRoot)!==$webRoot || !is_dir($appRoot) || !is_dir($webRoot)) {
            throw new \RuntimeException('Canonical directories required');
        }
        $source=$appRoot.'/public';
        if (realpath($source)!==$source || ($webRoot!==$source &&
            (self::within($webRoot,$appRoot) || self::within($appRoot,$webRoot)))) {
            throw new \RuntimeException('Unexpected public root relationship');
        }
        foreach (array_unique([$source,$webRoot]) as $dir) {
            $stat=@lstat($dir);
            if ($stat===false || ($stat['mode']&0170000)!==0040000 || ($stat['mode']&0022)!==0) {
                throw new \RuntimeException('Unsafe public directory');
            }
            $names=@scandir($dir);
            if ($names!==['.','..','.htaccess','index.php']) { throw new \RuntimeException('Unexpected public inventory'); }
        }
        foreach (['.htaccess','index.php'] as $name) {
            // Hash both opened files; do not follow final symlinks or accept hardlinks.
            $expected=self::digest($source.'/'.$name);
            if (!hash_equals($expected,self::digest($webRoot.'/'.$name))) { throw new \RuntimeException('Public file differs from release source'); }
        }
        // This checks a snapshot only. Operator must verify the actual server document root,
        // ACLs, parent directories, server rules and provenance of the source release.
    }
    private static function within(string $path,string $root): bool
    { return $path===$root || str_starts_with($path,rtrim($root,'/').'/'); }

    private static function digest(string $path): string
    {
        clearstatcache(true,$path);
        $before=@lstat($path);
        if ($before===false || ($before['mode']&0170000)!==0100000 || ($before['mode']&0022)!==0 || $before['nlink']!==1 || $before['size']>16384) {
            throw new \RuntimeException('Unsafe public file');
        }
        $handle=@fopen($path,'rb');
        if ($handle===false) { throw new \RuntimeException('Public file unavailable'); }
        try {
            $stat=fstat($handle);
            if ($stat===false || $stat['dev']!==$before['dev'] || $stat['ino']!==$before['ino'] || ($stat['mode']&0170000)!==0100000 || ($stat['mode']&0022)!==0 || $stat['nlink']!==1) {
                throw new \RuntimeException('Public file changed');
            }
            $bytes=stream_get_contents($handle,16385);
            if ($bytes===false || strlen($bytes)>16384 || $bytes==='') { throw new \RuntimeException('Invalid public file size'); }
            return hash('sha256',$bytes);
        } finally { fclose($handle); }
    }
}
