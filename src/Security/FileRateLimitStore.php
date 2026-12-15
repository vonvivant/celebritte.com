<?php
declare(strict_types=1);
namespace Celebritte\Security;

/** Single-host adapter. Private, preprovisioned directory; all workers share one stable lock. */
final class FileRateLimitStore implements RateLimitStore
{
    public function __construct(private readonly string $directory) {}

    public function consume(array $rules): bool
    {
        // Trusted deployment must also verify real parents, ownership, ACLs and local filesystem semantics.
        clearstatcache();
        if (!is_dir($this->directory) || is_link($this->directory) || (fileperms($this->directory)&0077)!==0) {
            throw new \RuntimeException('Private quota directory required');
        }
        $lockPath=$this->directory.'/quota.lock'; $statePath=$this->directory.'/quota.json';
        $lock=$this->openPrivate($lockPath);
        $held=false; $tmp=null;
        try {
            // Bound contention with a monotonic deadline; fsync can exceed the former 100 ms budget.
            $deadline=hrtime(true)+1000000000;
            do {
                if (flock($lock,LOCK_EX|LOCK_NB)) { $held=true; break; }
                $remaining=$deadline-hrtime(true);
                if ($remaining<=0) break;
                usleep((int)min(5000,max(1,intdiv($remaining,1000))));
            } while (hrtime(true)<$deadline);
            if (!$held) { throw new \RuntimeException('Quota lock unavailable'); }
            $file=$this->openPrivate($statePath);
            try { $raw=stream_get_contents($file,1048577); }
            finally { fclose($file); }
            if ($raw===false || strlen($raw)>1048576) { throw new \RuntimeException('Invalid quota file'); }
            try { $state=json_decode($raw,true,8,JSON_THROW_ON_ERROR); }
            catch (\JsonException) { throw new \RuntimeException('Invalid quota file'); }
            if (!is_array($state)) { throw new \RuntimeException('Invalid quota file'); }
            [$next,$allowed]=FixedWindow::charge($state,$rules,time());
            // An exhausted first budget in the same second may leave the entire state unchanged.
            // Avoid an unnecessary fsync while retaining the stable lock and clock high-water mark.
            if ($next===$state) return $allowed;
            $json=json_encode($next,JSON_THROW_ON_ERROR);
            // Separate stable lock: replace state atomically, never truncate the last good state.
            $tmp=$this->directory.'/quota-'.bin2hex(random_bytes(16)).'.tmp';
            $handle=@fopen($tmp,'xb');
            if ($handle===false) { throw new \RuntimeException('Quota write unavailable'); }
            try {
                if (!chmod($tmp,0600) || fwrite($handle,$json)!==strlen($json) || !fflush($handle) || !fsync($handle)) {
                    throw new \RuntimeException('Quota write not confirmed');
                }
            } finally { fclose($handle); }
            if (!@rename($tmp,$statePath)) { throw new \RuntimeException('Quota replacement not confirmed'); }
            $tmp=null;
            return $allowed;
        } finally {
            if ($tmp!==null) { @unlink($tmp); }
            if ($held) { flock($lock,LOCK_UN); }
            fclose($lock);
        }
    }

    private function openPrivate(string $path)
    {
        clearstatcache(true,$path);
        if (is_link($path) || !is_file($path)) { throw new \RuntimeException('Quota file missing or unsafe'); }
        $handle=@fopen($path,'rb');
        if ($handle===false) { throw new \RuntimeException('Quota file unavailable'); }
        $stat=fstat($handle);
        if ($stat===false || ($stat['mode']&0170000)!==0100000 || ($stat['mode']&0077)!==0 || $stat['nlink']!==1) {
            fclose($handle); throw new \RuntimeException('Quota file permissions unsafe');
        }
        return $handle;
    }
}
