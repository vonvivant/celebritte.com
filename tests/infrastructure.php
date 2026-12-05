<?php
declare(strict_types=1);
require __DIR__ . '/../src/Infrastructure/DatabaseConfig.php';
require __DIR__ . '/../src/Infrastructure/MigrationPlan.php';
use Celebritte\Infrastructure\{DatabaseConfig, MigrationPlan};
$count = 0;
function ensure(bool $ok): void { global $count; ++$count; if (!$ok) { throw new RuntimeException('Assertion failed: ' . $count); } }
function rejected(callable $fn): void { try { $fn(); } catch (RuntimeException|LogicException) { ensure(true); return; } ensure(false); }
$root = sys_get_temp_dir() . '/cele-test-' . bin2hex(random_bytes(12));
mkdir($root, 0700); mkdir("$root/web", 0700); mkdir("$root/app", 0700); mkdir("$root/sql", 0700);
$file = "$root/config.json";
$data = ['host'=>'localhost','port'=>3306,'database'=>'test_db','user'=>'test_user','password'=>'synthetic-only-secret'];
function writePrivate(string $file, array $data): void { file_put_contents($file, json_encode($data, JSON_THROW_ON_ERROR)); chmod($file, 0600); clearstatcache(); }
function loadPrivate(string $file): DatabaseConfig { global $root; return DatabaseConfig::load($file, "$root/web", "$root/app"); }
try {
    writePrivate($file,$data); $config=loadPrivate($file);
    ensure($config->host==='localhost' && $config->port===3306 && $config->database==='test_db');
    ob_start(); var_dump($config); $dump=ob_get_clean(); ensure(!str_contains($dump,$data['password']) && !str_contains($dump,$data['user']));
    rejected(fn()=>serialize($config));
    foreach (['host'=>['remote.example','localhost;dbname=evil',null],'port'=>[0,65536,'3306'],'database'=>['bad;name','',str_repeat('a',65)],'user'=>['','bad;name',null],'password'=>['',"bad\0password",str_repeat('a',1025)]] as $key=>$values) {
        foreach ($values as $value) { writePrivate($file,array_replace($data,[$key=>$value])); rejected(fn()=>loadPrivate($file)); }
    }
    writePrivate($file,$data+['extra'=>true]); rejected(fn()=>loadPrivate($file));
    $missing=$data; unset($missing['password']); writePrivate($file,$missing); rejected(fn()=>loadPrivate($file));
    writePrivate($file,$data); chmod($file,0644); clearstatcache(); rejected(fn()=>loadPrivate($file));
    chmod($file,0600); clearstatcache(); symlink($file,"$root/link.json"); rejected(fn()=>loadPrivate("$root/link.json"));
    foreach (['web','app'] as $dir) { writePrivate("$root/$dir/config.json",$data); rejected(fn()=>loadPrivate("$root/$dir/config.json")); }
    file_put_contents($file,'{'); rejected(fn()=>loadPrivate($file));
    file_put_contents($file,str_repeat('x',16385)); rejected(fn()=>loadPrivate($file));
    writePrivate($file,$data); if (!in_array('mysql',PDO::getAvailableDrivers(),true)) { rejected(fn()=>loadPrivate($file)->connect()); }
    $dir="$root/sql"; rejected(fn()=>MigrationPlan::inventory($dir));
    file_put_contents("$dir/001_first.sql",'SELECT 1;'); file_put_contents("$dir/002_second.sql",'SELECT 2;');
    $inventory=MigrationPlan::inventory($dir); ensure(count($inventory)===2); ensure(MigrationPlan::pending($inventory,[])===$inventory);
    $row=['name'=>'001_first.sql','sha256'=>$inventory['001_first.sql'],'state'=>'APPLIED'];
    ensure(array_keys(MigrationPlan::pending($inventory,[$row]))===['002_second.sql']);
    $second=['name'=>'002_second.sql','sha256'=>$inventory['002_second.sql'],'state'=>'APPLIED']; ensure(MigrationPlan::pending($inventory,[$row,$second])===[]);
    foreach ([[$second],[array_replace($row,['state'=>'APPLYING'])],[array_replace($row,['state'=>'FAILED'])],[array_replace($row,['sha256'=>str_repeat('0',64)])],[$row,$row],[$row,$second,$second]] as $ledger) { rejected(fn()=>MigrationPlan::pending($inventory,$ledger)); }
    file_put_contents("$dir/004_gap.sql",'SELECT 4;'); rejected(fn()=>MigrationPlan::inventory($dir)); unlink("$dir/004_gap.sql");
    symlink("$dir/001_first.sql","$dir/003_link.sql"); rejected(fn()=>MigrationPlan::inventory($dir)); unlink("$dir/003_link.sql");
    file_put_contents("$dir/001_first.sql",'SELECT 9;'); rejected(fn()=>MigrationPlan::pending(MigrationPlan::inventory($dir),[$row]));
    echo "OK: $count infrastructure assertions\n";
} finally {
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root,FilesystemIterator::SKIP_DOTS),RecursiveIteratorIterator::CHILD_FIRST) as $item) { if ($item->isLink() || !$item->isDir()) { unlink($item->getPathname()); } else { rmdir($item->getPathname()); } } rmdir($root);
}
