<?php
declare(strict_types=1);
namespace Celebritte\Sharing;

/** Caller owns authorization and must revalidate after this potentially expensive operation. */
interface ArtworkExporter
{
    public function render(#[\SensitiveParameter] string $html,string $preset,string $kind):string;
}

/** Separate opt-in; never infer private-export permission from the public adapter. */
interface PrivateArtworkExporter
{
    public function renderPrivate(#[\SensitiveParameter] string $html,string $preset,string $kind):string;
}

/** Optional isolated Unix lab adapter. No request-controlled executable, path, environment or shell. */
final readonly class ProcessArtworkExporter implements ArtworkExporter,PrivateArtworkExporter
{
    private const PRESETS=['portrait','square','postcard','print-landscape','print-portrait'];
    public const MAX_BYTES=16777216;

    public function __construct(private string $spool,private string $python,private string $chromium,private string $script=__DIR__.'/../../scripts/artwork-export.py')
    {
        if (realpath($spool)!==$spool||!is_dir($spool)||!self::privateMode($spool,0040000)) throw new \InvalidArgumentException('Private export directory required');
        foreach ([$python,$chromium] as $bin) if (!str_starts_with($bin,'/')||!is_file($bin)||!is_executable($bin)) throw new \InvalidArgumentException('Trusted executable required');
        if (!str_starts_with($script,'/')||!is_file($script)||!is_readable($script)||!is_executable('/usr/bin/timeout')||!function_exists('proc_open')) throw new \InvalidArgumentException('Export process unavailable');
        // Operator provisions the stable lock before enabling this adapter.
        if (!self::privateMode($spool.'/export.lock',0100000)) throw new \InvalidArgumentException('Private export lock required');
    }
    private static function privateMode(string $path,int $type):bool
    {
        clearstatcache(true,$path);$s=@lstat($path);
        return $s!==false&&($s['mode']&0170000)===$type&&($s['mode']&0077)===0&&($type!==0100000||$s['nlink']===1);
    }
    public function render(#[\SensitiveParameter] string $html,string $preset,string $kind):string
    {return $this->run($html,$preset,$kind,false);}
    public function renderPrivate(#[\SensitiveParameter] string $html,string $preset,string $kind):string
    {return $this->run($html,$preset,$kind,true);}
    private function run(#[\SensitiveParameter] string $html,string $preset,string $kind,bool $private):string
    {
        if ($private&&!in_array($preset,['portrait','square'],true)) throw new \InvalidArgumentException('Private digital preset required');
        if (!in_array($preset,self::PRESETS,true)||!in_array($kind,['pdf','png','jpg'],true)||$html===''||strlen($html)>4194304) throw new \InvalidArgumentException('Invalid export request');
        if (!self::privateMode($this->spool,0040000)||!self::privateMode($this->spool.'/export.lock',0100000)) throw new \RuntimeException('Export workspace unavailable');
        $lock=@fopen($this->spool.'/export.lock','r+b');
        if ($lock===false) throw new \RuntimeException('Export lock unavailable');
        $job=null;
        try {
            $opened=fstat($lock);$named=@lstat($this->spool.'/export.lock');
            if ($opened===false||$named===false||$opened['dev']!==$named['dev']||$opened['ino']!==$named['ino']||!self::privateMode($this->spool.'/export.lock',0100000)||!flock($lock,LOCK_EX|LOCK_NB)) throw new \RuntimeException('Export capacity unavailable');
            $candidate=$this->spool.'/job-'.bin2hex(random_bytes(16));
            if (!mkdir($candidate,0700)) throw new \RuntimeException('Export workspace unavailable');
            $job=$candidate;
            $source=$job.'/source.html';$target=$job.'/card.'.$kind;
            if (file_put_contents($source,$html,LOCK_EX)!==strlen($html)||!chmod($source,0600)) throw new \RuntimeException('Export input unavailable');
            // GNU timeout owns the child process group. No sandbox opt-out or ambient secrets.
            $command=['/usr/bin/timeout','--kill-after=2s','20s',$this->python,$this->script,$source,$target,'--preset',$preset,'--chromium',$this->chromium];
            if ($private) $command[]='--private-guest';
            $env=['PATH'=>'/usr/bin:/bin','HOME'=>$job,'TMPDIR'=>$job,'XDG_CACHE_HOME'=>$job,'LANG'=>'C.UTF-8','PYTHONNOUSERSITE'=>'1'];
            $process=proc_open($command,[0=>['file','/dev/null','r'],1=>['file','/dev/null','w'],2=>['file','/dev/null','w']],$pipes,$job,$env,['bypass_shell'=>true]);
            if (!is_resource($process)||proc_close($process)!==0||!self::privateMode($target,0100000)) throw new \RuntimeException('Artwork export failed');
            $size=filesize($target);if (!is_int($size)||$size<1||$size>self::MAX_BYTES) throw new \RuntimeException('Export size invalid');
            $data=file_get_contents($target,false,null,0,self::MAX_BYTES+1);
            if (!is_string($data)||strlen($data)!==$size) throw new \RuntimeException('Export output unavailable');
            return $data;
        } finally {
            try {if ($job!==null) self::removeTree($job);} finally {fclose($lock);}
        }
    }
    /** Only our fresh random job directory; never follow a symlink during cleanup. */
    private static function removeTree(string $dir):void
    {
        foreach (new \FilesystemIterator($dir,\FilesystemIterator::SKIP_DOTS) as $entry) {
            $path=$entry->getPathname();
            if (!$entry->isLink()&&$entry->isDir()) self::removeTree($path);
            elseif (!unlink($path)) throw new \RuntimeException('Export cleanup failed');
        }
        if (!rmdir($dir)) throw new \RuntimeException('Export cleanup failed');
    }
}
