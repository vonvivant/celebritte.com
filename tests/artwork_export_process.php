<?php
declare(strict_types=1);
require __DIR__.'/../src/Sharing/ArtworkExporter.php';
use Celebritte\Sharing\ProcessArtworkExporter;
$n=0;function ck(bool $ok):void{global $n;if(!$ok)throw new RuntimeException('Assertion '.($n+1));++$n;}
function reject(callable $op):void{try{$op();}catch(RuntimeException|InvalidArgumentException){ck(true);return;}ck(false);}
$root=realpath(sys_get_temp_dir()).'/cele-export-'.bin2hex(random_bytes(12));mkdir($root,0700);
$lockPath=$root.'/export.lock';$script=__DIR__.'/fixtures/artwork_export_process.py';
$python=getenv('PYTHON_BIN')?:'/usr/bin/python3';$chromium=getenv('CHROMIUM_PATH')?:'/usr/bin/chromium';
try{
    reject(fn()=>new ProcessArtworkExporter($root,$python,$chromium,$script));
    touch($lockPath);chmod($lockPath,0600);
    $x=new ProcessArtworkExporter($root,$python,$chromium,$script);
    putenv('CELEBRITTE_EXPORT_SECRET=synthetic-sentinel');
    ck($x->render('ok','portrait','png')==='fixture:portrait:png');
    ck($x->render('ok','print-landscape','pdf')==='fixture:print-landscape:pdf');
    ck($x->renderPrivate('ok','square','pdf')==='private:square:pdf');
    reject(fn()=>$x->renderPrivate('ok','postcard','pdf'));
    foreach([['ok','bad','png'],['ok','square','svg'],['','square','png']] as [$data,$preset,$kind])reject(fn()=>$x->render($data,$preset,$kind));
    foreach(['fail','missing','oversize','symlink','world-readable'] as $mode){reject(fn()=>$x->render($mode,'square','jpg'));ck(scandir($root)===['.','..','export.lock']);}
    $lock=fopen($lockPath,'r+b');flock($lock,LOCK_EX);try{reject(fn()=>$x->render('ok','square','png'));}finally{fclose($lock);}
    ck(scandir($root)===['.','..','export.lock']);ck($x->render('ok','square','jpg')==='fixture:square:jpg');
    chmod($lockPath,0644);reject(fn()=>$x->render('ok','square','png'));chmod($lockPath,0600);
    ck(scandir($root)===['.','..','export.lock']);
}finally{putenv('CELEBRITTE_EXPORT_SECRET');if(is_file($lockPath))unlink($lockPath);rmdir($root);}
echo "$n export process checks passed (synthetic child)\n";
