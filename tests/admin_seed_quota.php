<?php
declare(strict_types=1);
foreach(['Security/AuthThrottle.php','Security/FixedWindow.php','Admin/AdminSeedText.php','Admin/AdminThrottle.php'] as $file)require __DIR__.'/../src/'.$file;
use Celebritte\Admin\{AdminSeedText,AdminThrottle};
use Celebritte\Security\{RateLimitStore,FixedWindow};
set_error_handler(static function(int $severity,string $message):never{throw new ErrorException($message,0,$severity);});
final class MemoryQuota implements RateLimitStore {
 public int $now=1800000000;private array $state=['last'=>0,'buckets'=>[]];
 public function consume(array $rules):bool{[$this->state,$allowed]=FixedWindow::charge($this->state,$rules,$this->now);return $allowed;}
}
$n=0;function ck(bool $ok):void{global $n;if(!$ok)throw new RuntimeException('Assertion '.($n+1));++$n;}
function reject(callable $f):void{try{$f();}catch(InvalidArgumentException|LogicException){ck(true);return;}ck(false);}
$seed='12345678901234567890';$text='GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';ck(AdminSeedText::encode($seed)===$text);ck(AdminSeedText::decode($text)===$seed);
foreach([str_repeat("\0",20),str_repeat("\xff",20),random_bytes(20)] as $s)ck(AdminSeedText::decode(AdminSeedText::encode($s))===$s);
foreach(['',strtolower($text),$text.'=','0'.substr($text,1)] as $v)reject(fn()=>AdminSeedText::decode($v));reject(fn()=>AdminSeedText::encode('short'));
$store=new MemoryQuota();$q=new AdminThrottle($store,str_repeat('q',32));$base=str_repeat('b',32);$user=str_repeat('u',16);
for($i=0;$i<5;$i++)ck($q->allow('elevate','192.0.2.1',$base));ck(!$q->allow('elevate','::ffff:192.0.2.1',str_repeat('c',32)));ck($q->allow('read','192.0.2.1',$base));
for($i=0;$i<5;$i++)ck($q->account($user));ck(!$q->account($user));ck($q->account(str_repeat('v',16)));
for($i=0;$i<5;$i++)ck($q->allow('elevate','2001:db8:abcd:1::1',str_repeat('x',32)));ck(!$q->allow('elevate','2001:db8:abcd:1::2',str_repeat('y',32)));
$store->now+=900;ck($q->account($user));ck($q->allow('elevate','192.0.2.1',$base));reject(fn()=>$q->allow('bad','192.0.2.1',$base));reject(fn()=>$q->account('bad'));reject(fn()=>serialize($q));
echo "$n admin seed and real quota checks passed\n";
