<?php
declare(strict_types=1);
require __DIR__.'/../src/Studio/StudioPng.php';
use Celebritte\Studio\StudioPng;
set_error_handler(static function(int $severity,string $message):never{throw new ErrorException($message,0,$severity);});
$n=0;function ck(bool $ok):void{global $n;if(!$ok)throw new RuntimeException('Assertion '.($n+1));++$n;}
function reject(callable $f):void{try{$f();}catch(InvalidArgumentException){ck(true);return;}ck(false);}
function chunk(string $type,string $data):string{return pack('N',strlen($data)).$type.$data.hash('crc32b',$type.$data,true);}
function png(int $w=1,int $h=1,string $raw="\0\xff\0\0\xff",string $extra='',int $color=6,int $interlace=0,?string $deflate=null):string{return "\x89PNG\r\n\x1a\n".chunk('IHDR',pack('NNCCCCC',$w,$h,8,$color,0,0,$interlace)).$extra.chunk('IDAT',$deflate??gzcompress($raw)).chunk('IEND','');}
function uri(string $png):string{return 'data:image/png;base64,'.base64_encode($png);}
$p=uri(png());$canonical=StudioPng::inspect($p,true);ck($canonical['pixels']===1);ck(StudioPng::inspect($canonical['value'])===$canonical);ck(StudioPng::inspect('',true)===['value'=>'','pixels'=>0]);
$meta=uri(png(extra:chunk('tEXt',"Comment\0private metadata")));reject(fn()=>StudioPng::inspect($meta));ck(StudioPng::inspect($meta,true)===$canonical);
$rgb=uri(png(raw:"\0\xff\0\0",color:2));ck(StudioPng::inspect($rgb,true)['pixels']===1);
$split="\x89PNG\r\n\x1a\n".chunk('IHDR',pack('NNCCCCC',1,1,8,6,0,0,0));$z=gzcompress("\0\xff\0\0\xff");$split.=chunk('IDAT',substr($z,0,4)).chunk('IDAT',substr($z,4)).chunk('IEND','');ck(StudioPng::inspect(uri($split),true)===$canonical);reject(fn()=>StudioPng::inspect(uri($split)));
foreach([uri(png(extra:chunk('acTL',pack('NN',1,0)))),uri(png(extra:chunk('tRNS',"\0\0"))),uri(png(extra:chunk('ABCD','x'))),uri(png(w:2049)),uri(png(w:1025,h:1024)),uri(png(interlace:1)),uri(png(color:3)),uri(png(raw:"\5\xff\0\0\xff")),uri(png(raw:"\0\xff")),uri(png(raw:str_repeat('x',100000))),uri(png(deflate:$z.'hidden')),uri(png().'trailing'),uri(substr_replace(png(),'xxxx',29,4)), 'data:image/jpeg;base64,AAAA','https://example.org/image.png','data:image/png;base64,AAAA===',uri(str_repeat('x',524289))] as $bad)reject(fn()=>StudioPng::inspect($bad,true));
echo "$n Studio PNG checks passed\n";
