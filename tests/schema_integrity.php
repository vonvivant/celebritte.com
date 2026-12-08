<?php
declare(strict_types=1);
require __DIR__.'/../src/Infrastructure/SchemaIntegrity.php';
use Celebritte\Infrastructure\SchemaIntegrity as I;
$n=0;
function ckIntegrity(bool $ok): void { global $n; ++$n; if (!$ok) { throw new RuntimeException('FAIL integrity assertion '.$n); } }
function rejectIntegrity(callable $fn): void { try { $fn(); } catch (RuntimeException) { ckIntegrity(true); return; } ckIntegrity(false); }
$name='001_identity_tenancy.sql'; $sha='4468a4e35610721c22e2fa866ba0bbc98c9f58f9fdb4f19dccbe7cd3bfdd0a04';
$inventory=[$name=>$sha];
$ledger=[['name'=>$name,'sha256'=>$sha,'state'=>'APPLIED','started_at'=>'2024-02-29 23:59:59.000001','finished_at'=>'2024-03-01 00:00:00.000000']];
$checks=[['table_name'=>'sessions','constraint_name'=>'CONSTRAINT_1','check_clause'=>'`expires_at` > `created_at`'],['table_name'=>'identity_tokens','constraint_name'=>'CONSTRAINT_1','check_clause'=>'(expires_at>created_at)']];
I::verify($checks,$ledger,$inventory); ckIntegrity(true);
I::verify(array_reverse($checks),$ledger,$inventory); ckIntegrity(true);
foreach (['expires_at > created_at','(( `expires_at` > created_at ))',"(\nexpires_at\t>\r\n`created_at` )"] as $clause) { $good=$checks; $good[0]['check_clause']=$clause; I::verify($good,$ledger,$inventory); ckIntegrity(true); }
foreach (['expires_at >= created_at','created_at > expires_at','expires_at > created_at OR 1=1','expires_at > created_at -- comment','expires_at > created_at + 1','(expires_at > created_at','expires_at > created_at)','`expires_at > created_at`','expires_at > `created_at','expires_at > other.created_at','expires_at > created_at;','(expires_at) > (created_at)','',str_repeat(' ',257)] as $clause) { $bad=$checks; $bad[0]['check_clause']=$clause; rejectIntegrity(fn()=>I::verify($bad,$ledger,$inventory)); }
foreach ($checks as $i=>$r) {
    $bad=$checks; unset($bad[$i]); rejectIntegrity(fn()=>I::verify($bad,$ledger,$inventory));
    foreach (['table_name'=>'events','constraint_name'=>'','check_clause'=>null] as $field=>$value) { $bad=$checks; $bad[$i][$field]=$value; rejectIntegrity(fn()=>I::verify($bad,$ledger,$inventory)); }
}
rejectIntegrity(fn()=>I::verify([...$checks,$checks[0]],$ledger,$inventory));
rejectIntegrity(fn()=>I::verify([...$checks,array_replace($checks[0],['constraint_name'=>'different'])],$ledger,$inventory));
foreach ([[],[$name=>str_repeat('a',64)],[$name=>$sha,'002_next.sql'=>$sha],['other.sql'=>$sha]] as $bad) { rejectIntegrity(fn()=>I::verify($checks,$ledger,$bad)); }
foreach ([[],[$ledger[0],$ledger[0]],[1=>$ledger[0]]] as $bad) { rejectIntegrity(fn()=>I::verify($checks,$bad,$inventory)); }
foreach (['name'=>'002_other.sql','sha256'=>strtoupper($sha),'state'=>'APPLYING','started_at'=>null,'finished_at'=>null] as $field=>$value) { $bad=$ledger; $bad[0][$field]=$value; rejectIntegrity(fn()=>I::verify($checks,$bad,$inventory)); }
foreach (['FAILED','UNKNOWN'] as $state) { $bad=$ledger; $bad[0]['state']=$state; rejectIntegrity(fn()=>I::verify($checks,$bad,$inventory)); }
foreach (['0000-00-00 00:00:00.000000','2023-02-29 00:00:00.000000','2024-04-31 00:00:00.000000','2024-03-01 24:00:00.000000','2024-03-01 00:60:00.000000','2024-03-01 00:00:60.000000','2024-03-01 00:00:00','2024-02-29 23:59:59.000000'] as $ts) { $bad=$ledger; $bad[0]['finished_at']=$ts; rejectIntegrity(fn()=>I::verify($checks,$bad,$inventory)); }
$equal=$ledger; $equal[0]['finished_at']=$equal[0]['started_at']; I::verify($checks,$equal,$inventory); ckIntegrity(true);
echo "OK: $n schema integrity assertions (synthetic metadata and ledger)\n";
