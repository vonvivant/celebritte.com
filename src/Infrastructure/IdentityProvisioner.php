<?php
declare(strict_types=1);
namespace Celebritte\Infrastructure;

use Celebritte\Identity\Credentials;

/** Offline, create-only installation. Never invoke from HTTP or repair live quota state. */
final class IdentityProvisioner
{
    public static function create(string $target,string $webRoot,string $appRoot): void
    {
        $web=realpath($webRoot); $app=realpath($appRoot); $parent=realpath(dirname($target));
        if ($web===false || $app===false || !is_dir($web) || !is_dir($app) || $parent===false
            || $parent!==dirname($target) || $target!==$parent.'/'.basename($target)
            || preg_match('/\A[a-zA-Z0-9][a-zA-Z0-9_-]{0,63}\z/D',basename($target))!==1) {
            throw new \RuntimeException('Invalid installation location');
        }
        foreach ([$web,$app] as $root) {
            if ($target===$root || str_starts_with($target,rtrim($root,'/').'/') || str_starts_with($root,$target.'/')) {
                throw new \RuntimeException('Installation overlaps application roots');
            }
        }
        clearstatcache();
        $stat=@lstat($parent);
        if ($stat===false || ($stat['mode']&0170777)!==0040700 || @lstat($target)!==false) {
            throw new \RuntimeException('Private parent and unused destination required');
        }
        // Trusted operator must verify parents, ACLs and effective UID before installation.
        $oldMask=umask(0077);
        try {
            // Exclusive directory creation arbitrates concurrent installers. Never reuse it.
            if (!@mkdir($target,0700)) { throw new \RuntimeException('Installation destination unavailable'); }
            if (!@mkdir($target.'/quotas',0700)) { throw new \RuntimeException('Installation incomplete'); }
            $csrf=random_bytes(32); $quota=random_bytes(32);
            self::write($target.'/csrf.hex',bin2hex($csrf)."\n");
            self::write($target.'/quota.hex',bin2hex($quota)."\n");
            self::write($target.'/dummy.hash',Credentials::hashPassword(bin2hex(random_bytes(32)))."\n");
            self::write($target.'/quotas/quota.lock','');
            self::write($target.'/quotas/quota.json','{"last":0,"buckets":[]}');
            // Validate with the actual runtime loader, without exposing its values.
            IdentityConfig::load($target,$web,$app);
        } catch (\Throwable) {
            // Leave an incomplete destination for offline inspection. Never delete or overwrite it.
            throw new \RuntimeException('Installation not confirmed; inspect destination offline');
        } finally { umask($oldMask); }
    }

    private static function write(string $path, #[\SensitiveParameter] string $value): void
    {
        $file=@fopen($path,'xb');
        if ($file===false) { throw new \RuntimeException('Installation file unavailable'); }
        try {
            if (!@chmod($path,0600) || fwrite($file,$value)!==strlen($value) || !fflush($file) || !fsync($file)) {
                throw new \RuntimeException('Installation write not confirmed');
            }
        } finally { fclose($file); }
    }
}
