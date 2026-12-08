<?php
declare(strict_types=1);
require __DIR__.'/../src/Infrastructure/ReleaseLayout.php';
use Celebritte\Infrastructure\ReleaseLayout as L;
$n=0;
function ckLayout(bool $ok): void { global $n; ++$n; if (!$ok) { throw new RuntimeException('FAIL layout assertion '.$n); } }
function rejectLayout(callable $f): void { try { $f(); } catch (RuntimeException) { ckLayout(true); return; } ckLayout(false); }
function rmLayout(string $p): void { if (is_link($p)||!is_dir($p)) { unlink($p); return; } foreach (scandir($p) as $x) { if ($x!=='.'&&$x!=='..') { rmLayout($p.'/'.$x); } } rmdir($p); }
$base=sys_get_temp_dir().'/cele-layout-'.bin2hex(random_bytes(12)); mkdir($base,0700);
$app=$base.'/app'; $src=$app.'/public'; $web=$base.'/web';
foreach ([$app,$src,$web] as $p) { mkdir($p,0755); }
try {
    foreach (['.htaccess','index.php'] as $name) { foreach ([$src,$web] as $dir) { copy(__DIR__.'/../public/'.$name,$dir.'/'.$name); chmod($dir.'/'.$name,0644); } }
    L::verify($app,$src); ckLayout(true); L::verify($app,$web); ckLayout(true);
    foreach ([$app,$base,$app.'/missing',$web.'/',$web.'/../web'] as $bad) { rejectLayout(fn()=>L::verify($app,$bad)); }
    mkdir($app.'/other',0755); rejectLayout(fn()=>L::verify($app,$app.'/other'));
    symlink($web,$base.'/alias'); rejectLayout(fn()=>L::verify($app,$base.'/alias'));
    file_put_contents($web.'/db.json','synthetic'); rejectLayout(fn()=>L::verify($app,$web)); unlink($web.'/db.json');
    mkdir($web.'/uploads'); rejectLayout(fn()=>L::verify($app,$web)); rmdir($web.'/uploads');
    chmod($web,0777); rejectLayout(fn()=>L::verify($app,$web)); chmod($web,0755);
    foreach (['.htaccess','index.php'] as $name) {
        $p=$web.'/'.$name; $original=file_get_contents($p);
        chmod($p,0666); rejectLayout(fn()=>L::verify($app,$web)); chmod($p,0644);
        unlink($p); rejectLayout(fn()=>L::verify($app,$web));
        symlink($src.'/'.$name,$p); rejectLayout(fn()=>L::verify($app,$web)); unlink($p);
        link($src.'/'.$name,$p); rejectLayout(fn()=>L::verify($app,$web)); unlink($p);
        file_put_contents($p,'changed'); chmod($p,0644); rejectLayout(fn()=>L::verify($app,$web));
        file_put_contents($p,str_repeat('x',16385)); rejectLayout(fn()=>L::verify($app,$web));
        file_put_contents($p,$original); L::verify($app,$web); ckLayout(true);
    }
    file_put_contents($src.'/extra.php','synthetic'); rejectLayout(fn()=>L::verify($app,$web)); unlink($src.'/extra.php');
    L::verify($app,$web); ckLayout(true);
} finally { rmLayout($base); }
echo "OK: $n locked layout assertions\n";
