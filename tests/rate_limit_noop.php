<?php
declare(strict_types=1);
namespace Celebritte\Security {
    // This isolated test process substitutes the wall clock, not the monotonic lock clock.
    function time():int{return $GLOBALS['fixtureClock'];}
}
namespace {
    foreach (['AuthThrottle','FixedWindow','FileRateLimitStore'] as $file) require __DIR__.'/../src/Security/'.$file.'.php';
    use Celebritte\Security\FileRateLimitStore;
    $n=0;function ck(bool $ok):void{global $n;if(!$ok)throw new RuntimeException('Quota no-op assertion '.($n+1));++$n;}
    $dir=sys_get_temp_dir().'/cele-quota-noop-'.bin2hex(random_bytes(12));mkdir($dir,0700);
    $path=$dir.'/quota.json';$lock=$dir.'/quota.lock';
    file_put_contents($lock,'');chmod($lock,0600);
    file_put_contents($path,'{"last":0,"buckets":[]}');chmod($path,0600);
    $GLOBALS['fixtureClock']=1800000100;$a=str_repeat('a',64);$b=str_repeat('b',64);
    $store=new FileRateLimitStore($dir);
    try {
        ck($store->consume([[$a,1,900]]));
        clearstatcache(true,$path);$before=lstat($path);$saved=file_get_contents($path);
        ck(!$store->consume([[$a,1,900]]));
        clearstatcache(true,$path);$after=lstat($path);
        ck($before['ino']===$after['ino']&&file_get_contents($path)===$saved);
        ++$GLOBALS['fixtureClock'];
        ck(!$store->consume([[$a,1,900]]));
        $v=json_decode(file_get_contents($path),true,8,JSON_THROW_ON_ERROR);
        ck($v['last']===$GLOBALS['fixtureClock']&&$v['buckets'][$a][1]===1);
        ck(!$store->consume([[$b,2,900],[$a,1,900]]));
        $v=json_decode(file_get_contents($path),true,8,JSON_THROW_ON_ERROR);
        ck($v['buckets'][$b][1]===1&&$v['buckets'][$a][1]===1);
        --$GLOBALS['fixtureClock'];$saved=file_get_contents($path);
        try{$store->consume([[$a,1,900]]);throw new LogicException('Expected clock rejection');}
        catch(RuntimeException $e){ck($e->getMessage()==='Invalid quota state');}
        ck(file_get_contents($path)===$saved&&count(glob($dir.'/*.tmp'))===0);
    } finally {foreach(glob($dir.'/*') as $file)unlink($file);rmdir($dir);}
    echo "$n quota no-op, clock and partial charge checks passed\n";
}
