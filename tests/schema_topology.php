<?php
declare(strict_types=1);
require __DIR__.'/../src/Infrastructure/SchemaTopology.php';
use Celebritte\Infrastructure\SchemaTopology as T;
$n=0;
function ckTopology(bool $ok): void { global $n; ++$n; if (!$ok) { throw new RuntimeException('FAIL topology assertion '.$n); } }
function rejectsTopology(callable $f): void { try { $f(); } catch (RuntimeException) { ckTopology(true); return; } ckTopology(false); }
$keys=['celebritte_schema_ledger'=>[['name']],'users'=>[['id'],['email_key']],'identities'=>[['issuer','subject']],'workspaces'=>[['id']],'memberships'=>[['workspace_id','user_id']],'profiles'=>[['user_id'],['workspace_id'],['slug'],['workspace_id','user_id']],'events'=>[['id'],['workspace_id','slug'],['workspace_id','id']],'event_members'=>[['workspace_id','event_id','user_id']],'sessions'=>[['token_digest']],'identity_tokens'=>[['token_digest']]];
$tables=[]; $unique=[]; $foreign=[];
foreach ($keys as $t=>$indexes) {
    $tables[]=['table_name'=>$t,'table_type'=>'BASE TABLE','engine'=>'InnoDB','collation'=>$t==='celebritte_schema_ledger'?'utf8mb4_general_ci':'utf8mb4_unicode_ci'];
    foreach ($indexes as $i=>$cols) foreach ($cols as $p=>$col) { $unique[]=['table_name'=>$t,'index_name'=>$i===0?'PRIMARY':'uq_'.$i,'column_name'=>$col,'position'=>(string)($p+1),'prefix_length'=>null,'index_type'=>'BTREE','direction'=>'A']; }
}
foreach ([['identities','users',['user_id'],['id']],['memberships','workspaces',['workspace_id'],['id']],['memberships','users',['user_id'],['id']],['profiles','memberships',['workspace_id','user_id'],['workspace_id','user_id']],['events','memberships',['workspace_id','owner_user_id'],['workspace_id','user_id']],['event_members','events',['workspace_id','event_id'],['workspace_id','id']],['event_members','memberships',['workspace_id','user_id'],['workspace_id','user_id']],['sessions','users',['user_id'],['id']],['identity_tokens','users',['user_id'],['id']]] as $i=>[$t,$ref,$cols,$refs]) {
    foreach ($cols as $p=>$col) { $foreign[]=['table_name'=>$t,'constraint_name'=>'fk_'.$i,'column_name'=>$col,'position'=>$p+1,'referenced_table'=>$ref,'referenced_column'=>$refs[$p],'local_schema'=>'1','update_rule'=>'RESTRICT','delete_rule'=>'NO ACTION']; }
}
T::verify($tables,$unique,$foreign); ckTopology(true);
T::verify(array_reverse($tables),array_reverse($unique),array_reverse($foreign)); ckTopology(true);
foreach ($tables as $i=>$row) {
    $bad=$tables; unset($bad[$i]); rejectsTopology(fn()=>T::verify($bad,$unique,$foreign));
    $bad=$tables; $bad[$i]['engine']='MyISAM'; rejectsTopology(fn()=>T::verify($bad,$unique,$foreign));
    $bad=$tables; $bad[$i]['table_type']='VIEW'; rejectsTopology(fn()=>T::verify($bad,$unique,$foreign));
    if ($row['table_name']!=='celebritte_schema_ledger') { $bad=$tables; $bad[$i]['collation']='utf8mb4_general_ci'; rejectsTopology(fn()=>T::verify($bad,$unique,$foreign)); }
}
foreach ([$tables[0],array_replace($tables[0],['table_name'=>'unexpected'])] as $extra) { rejectsTopology(fn()=>T::verify([...$tables,$extra],$unique,$foreign)); }
foreach ($unique as $i=>$row) {
    $bad=$unique; unset($bad[$i]); rejectsTopology(fn()=>T::verify($tables,$bad,$foreign));
    foreach (['column_name'=>'wrong','prefix_length'=>4,'direction'=>'D','index_type'=>'HASH','position'=>64] as $field=>$value) { $bad=$unique; $bad[$i][$field]=$value; rejectsTopology(fn()=>T::verify($tables,$bad,$foreign)); }
}
rejectsTopology(fn()=>T::verify($tables,[...$unique,$unique[0]],$foreign));
rejectsTopology(fn()=>T::verify($tables,[...$unique,array_replace($unique[0],['index_name'=>'another'])],$foreign));
foreach ($foreign as $i=>$row) {
    $bad=$foreign; unset($bad[$i]); rejectsTopology(fn()=>T::verify($tables,$unique,$bad));
    foreach (['referenced_column'=>'wrong','column_name'=>'wrong','local_schema'=>0,'delete_rule'=>'CASCADE','update_rule'=>'CASCADE','position'=>64] as $field=>$value) { $bad=$foreign; $bad[$i][$field]=$value; rejectsTopology(fn()=>T::verify($tables,$unique,$bad)); }
}
rejectsTopology(fn()=>T::verify($tables,$unique,[...$foreign,$foreign[0]]));
rejectsTopology(fn()=>T::verify($tables,$unique,[...$foreign,array_replace($foreign[0],['constraint_name'=>'another'])]));
echo "OK: $n schema topology assertions (synthetic metadata)\n";
