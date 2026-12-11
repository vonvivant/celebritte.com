<?php
declare(strict_types=1);
require __DIR__.'/../src/Infrastructure/DatabaseConfig.php';
require __DIR__.'/../src/Infrastructure/PhpRuntime.php';
use Celebritte\Infrastructure\{DatabaseConfig,PhpRuntime};
$n=0;
function check(bool $ok): void { global $n; if (!$ok) throw new RuntimeException('Assertion failed'); ++$n; }
function reject(callable $operation): void {
    try { $operation(); } catch (RuntimeException $ex) { check(true); return; }
    throw new LogicException('Expected rejection');
}
$root=sys_get_temp_dir().'/cele-config-'.bin2hex(random_bytes(12));
mkdir($root,0700); foreach (['app','web','private'] as $dir) mkdir($root.'/'.$dir,0700);
$file=$root.'/private/config.json';
$payload=['host'=>'localhost','port'=>3306,'database'=>'test_db','user'=>'test_user','password'=>'synthetic-only-secret'];
try {
    file_put_contents($file,json_encode($payload,JSON_THROW_ON_ERROR)); chmod($file,0600);
    $load=static fn($path)=>DatabaseConfig::load($path,$root.'/web',$root.'/app');
    check($load($file)->database==='test_db');
    chmod($file,0400); check($load($file)->database==='test_db');
    foreach ([0644,0700,0000] as $mode) { chmod($file,$mode); reject(fn()=>$load($file)); }
    chmod($file,0600);
    link($file,$root.'/web/alias.json'); reject(fn()=>$load($file)); unlink($root.'/web/alias.json');
    symlink($file,$root.'/private/symlink.json'); reject(fn()=>$load($root.'/private/symlink.json'));
    symlink($root.'/private',$root.'/alias'); reject(fn()=>$load($root.'/alias/config.json'));
    reject(fn()=>$load($root.'/private/../private/config.json'));
    check($load($file)->database==='test_db');
    if (!PhpRuntime::supports(PHP_VERSION_ID,PHP_INT_SIZE)) {
        try { $load($file)->connect(); throw new LogicException('Unsupported runtime accepted'); }
        catch (RuntimeException $ex) { check($ex->getMessage()==='Celebritte requires 64-bit PHP 8.5.x'); }
    } elseif (!in_array('mysql',PDO::getAvailableDrivers(),true)) reject(fn()=>$load($file)->connect());
    echo "$n database config security checks passed; no database connection attempted\n";
} finally {
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root,FilesystemIterator::SKIP_DOTS),RecursiveIteratorIterator::CHILD_FIRST) as $item) {
        if ($item->isLink() || !$item->isDir()) unlink($item->getPathname()); else rmdir($item->getPathname());
    }
    rmdir($root);
}
