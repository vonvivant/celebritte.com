<?php
declare(strict_types=1);
require __DIR__.'/../src/billing-runtime.php';
use Celebritte\Infrastructure\MercadoPagoLabConfig;
$n=0;function ck(bool $ok):void{global $n;if(!$ok)throw new RuntimeException('Assertion '.($n+1));$n++;}
function reject(callable $f):void{try{$f();}catch(InvalidArgumentException|RuntimeException|LogicException){ck(true);return;}ck(false);}
$root=sys_get_temp_dir().'/celebritte-mp-'.bin2hex(random_bytes(8));
mkdir($root,0700);foreach(['app','web','private'] as $dir)mkdir($root.'/'.$dir,0700);
$app=$root.'/app';$web=$root.'/web';$private=$root.'/private';$file=$private.'/mercadopago.json';
$data=['enabled'=>true,'environment'=>'sandbox','merchant'=>'12345','accessToken'=>'TEST-'.str_repeat('a',32),'webhookSecret'=>str_repeat('b',64),'quotaKey'=>str_repeat('c',64),'batchLimit'=>5];
$write=static function(array $v)use($file):void{file_put_contents($file,json_encode($v,JSON_THROW_ON_ERROR));chmod($file,0600);};
$load=fn()=>MercadoPagoLabConfig::load($private,$web,$app);
try{
    $write($data);$c=$load();ck($c->enabled&&$c->merchant==='12345'&&$c->batchLimit===5);ck($c->quotaKey()===hex2bin($data['quotaKey']));ck($c->provider() instanceof \Celebritte\Billing\MercadoPago);ck($c->verifier() instanceof \Celebritte\Billing\MercadoPagoWebhook);reject(fn()=>serialize($c));
    $write(array_replace($data,['enabled'=>false]));$c=$load();ck(!$c->enabled);reject(fn()=>$c->provider());reject(fn()=>$c->verifier());reject(fn()=>$c->quotaKey());
    foreach(['environment'=>'production','accessToken'=>'APP_USR-'.str_repeat('a',32),'merchant'=>'abc','batchLimit'=>11,'quotaKey'=>str_repeat('0',64),'webhookSecret'=>str_repeat('c',64)] as $k=>$bad){$write(array_replace($data,[$k=>$bad]));reject($load);}
    $write($data+['extra'=>'x']);reject($load);$write($data);chmod($file,0644);reject($load);chmod($file,0600);
    chmod($private,0755);reject($load);chmod($private,0700);
    link($file,$private.'/hardlink');reject($load);unlink($private.'/hardlink');
    rename($file,$private.'/target');symlink($private.'/target',$file);reject($load);unlink($file);rename($private.'/target',$file);
    reject(fn()=>MercadoPagoLabConfig::load($app,$web,$app));reject(fn()=>MercadoPagoLabConfig::load($private.'/..',$web,$app));
}finally{if(is_file($file))unlink($file);foreach([$private,$web,$app,$root] as $d)rmdir($d);}
echo "$n Mercado Pago sandbox config checks passed\n";
