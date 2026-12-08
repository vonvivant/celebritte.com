<?php
declare(strict_types=1);
require __DIR__.'/../src/Infrastructure/MariaDbLab.php';
use Celebritte\Infrastructure\MariaDbLab as L;
$n=0;
function ckLab(bool $ok): void { global $n; ++$n; if (!$ok) { throw new RuntimeException('FAIL lab guard assertion '.$n); } }
function rejectsLab(callable $f): void { try { $f(); } catch (RuntimeException) { ckLab(true); return; } ckLab(false); }
L::target('celebritte_lab_0123456789abcdef'); ckLab(true);
foreach (['celebritte','celebritte_lab_','celebritte_lab_0123456789abcde','celebritte_lab_0123456789abcdef0','celebritte_lab_0123456789abcdeF','celebritte_lab_0123456789abcdef' . "\n",'../celebritte_lab_0123456789abcdef'] as $bad) { rejectsLab(fn()=>L::target($bad)); }
$counts=array_fill_keys(['users','identities','workspaces','memberships','profiles','events','event_members','sessions','identity_tokens'],0);
L::emptyApplication($counts); ckLab(true);
L::emptyApplication(array_reverse(array_map(fn()=> '0',$counts),true)); ckLab(true);
foreach ($counts as $table=>$zero) {
    $bad=$counts; unset($bad[$table]); rejectsLab(fn()=>L::emptyApplication($bad));
    foreach ([1,'1',false,null,'00',-1] as $value) { $bad=$counts; $bad[$table]=$value; rejectsLab(fn()=>L::emptyApplication($bad)); }
}
rejectsLab(fn()=>L::emptyApplication($counts+['extra'=>0]));
function labError(mixed $code): never { $e=new PDOException('synthetic detail'); $e->errorInfo=['42000',$code,'synthetic detail']; throw $e; }
foreach ([1142,'1142'] as $code) { L::expectError(fn()=>labError($code),1142); ckLab(true); }
foreach ([1064,1452,null] as $code) { rejectsLab(fn()=>L::expectError(fn()=>labError($code),1142)); }
rejectsLab(fn()=>L::expectError(fn()=>true,1142));
echo "OK: $n lab guard assertions (no database)\n";
