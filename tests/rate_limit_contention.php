<?php
declare(strict_types=1);
foreach (['AuthThrottle','FixedWindow','FileRateLimitStore'] as $file) require __DIR__.'/../src/Security/'.$file.'.php';
use Celebritte\Security\FileRateLimitStore;
if (!function_exists('pcntl_fork')) throw new RuntimeException('pcntl required for contention QA');
$n=0;function ck(bool $ok):void{global $n;if(!$ok)throw new RuntimeException('Contention assertion '.($n+1));++$n;}
$dir=sys_get_temp_dir().'/cele-quota-contention-'.bin2hex(random_bytes(12));mkdir($dir,0700);
$lock=$dir.'/quota.lock';$path=$dir.'/quota.json';$initial='{"last":0,"buckets":[]}';
file_put_contents($lock,'');chmod($lock,0600);file_put_contents($path,$initial);chmod($path,0600);
$rules=[[str_repeat('a',64),2,900]];$store=new FileRateLimitStore($dir);
try {
    // A second process retains the stable lock beyond the old 100 ms budget.
    $pair=stream_socket_pair(STREAM_PF_UNIX,STREAM_SOCK_STREAM,STREAM_IPPROTO_IP);
    if ($pair===false) throw new RuntimeException('Socket pair unavailable');
    $pid=pcntl_fork();if($pid===-1)throw new RuntimeException('Fork failed');
    if ($pid===0) {
        fclose($pair[0]);$h=fopen($lock,'rb');
        if (!$h||!flock($h,LOCK_EX)||fwrite($pair[1],'R')!==1) exit(2);
        stream_set_timeout($pair[1],5);
        if (fread($pair[1],1)!=='G') exit(3);
        usleep(300000);flock($h,LOCK_UN);fclose($h);fclose($pair[1]);exit(0);
    }
    fclose($pair[1]);stream_set_timeout($pair[0],5);
    try {
        ck(fread($pair[0],1)==='R');ck(fwrite($pair[0],'G')===1);
        ck($store->consume($rules));
        ck(json_decode(file_get_contents($path),true,8,JSON_THROW_ON_ERROR)['buckets'][$rules[0][0]][1]===1);
    } finally {fclose($pair[0]);$wait=pcntl_waitpid($pid,$status);ck($wait===$pid&&pcntl_wifexited($status)&&pcntl_wexitstatus($status)===0);}
    // Never bypass a permanently held lock; failed acquisition must not mutate state.
    $saved=file_get_contents($path);$h=fopen($lock,'rb');ck(flock($h,LOCK_EX));
    try {
        try {$store->consume($rules);throw new LogicException('Expected lock rejection');}
        catch (RuntimeException $e) {ck($e->getMessage()==='Quota lock unavailable');}
        ck(file_get_contents($path)===$saved);
    } finally {flock($h,LOCK_UN);fclose($h);}
    ck($store->consume([[str_repeat('b',64),1,900]]));
} finally {foreach(glob($dir.'/*') as $file)unlink($file);rmdir($dir);}
echo "$n quota contention and fail-closed checks passed\n";
