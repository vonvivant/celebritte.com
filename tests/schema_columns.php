<?php
declare(strict_types=1);
require __DIR__.'/../src/Infrastructure/SchemaColumns.php';
use Celebritte\Infrastructure\SchemaColumns as C;
$n=0;
function ckCol(bool $ok): void { global $n; ++$n; if (!$ok) { throw new RuntimeException('FAIL column assertion '.$n); } }
function rejectCol(callable $f): void { try { $f(); } catch (RuntimeException) { ckCol(true); return; } ckCol(false); }
// Independent compact metadata fixture transcribed from 001 and the ledger DDL.
$spec=[
'users'=>'id:b16 email_key:v254 password_hash:a255? email_verified_at:dt? state:EACTIVE,SUSPENDED,DELETED=ACTIVE locale:Ees,en,pt=es created_at:dt',
'identities'=>'user_id:b16 issuer:v255 subject:v255 created_at:dt',
'workspaces'=>'id:b16 created_at:dt',
'memberships'=>'workspace_id:b16 user_id:b16 role:EOWNER,COLLABORATOR state:EACTIVE,REVOKED=ACTIVE created_at:dt',
'profiles'=>'user_id:b16 workspace_id:b16 slug:a30 public_opt_in:bool created_at:dt',
'events'=>'id:b16 workspace_id:b16 owner_user_id:b16 slug:a80 title:u200 lifecycle:EDRAFT,PUBLISHED,UNPUBLISHED,ARCHIVED,SUSPENDED=DRAFT visibility:EPUBLIC,PRIVATE,INVITE_ONLY=PRIVATE index_opt_in:bool policy_version:big created_at:dt',
'event_members'=>'workspace_id:b16 event_id:b16 user_id:b16 role:EEDITOR,GUEST_MANAGER,CHECKIN state:EACTIVE,REVOKED=ACTIVE',
'sessions'=>'token_digest:b32 user_id:b16 created_at:dt expires_at:dt revoked_at:dt?',
'identity_tokens'=>'token_digest:b32 user_id:b16 purpose:EVERIFY_EMAIL,RESET_PASSWORD created_at:dt expires_at:dt consumed_at:dt? revoked_at:dt?',
'celebritte_schema_ledger'=>'name:a128 sha256:c64 state:EAPPLYING,APPLIED,FAILED started_at:dt finished_at:dt?',
];
$rows=[]; $indexes=[];
foreach ($spec as $table=>$fields) foreach (explode(' ',$fields) as $entry) {
    [$name,$kind]=explode(':',$entry,2); $nullable=str_ends_with($kind,'?'); $kind=rtrim($kind,'?'); $default=$nullable?'NULL':null; $charset=null; $collation=null;
    if ($kind==='dt') { $type='datetime(6)'; }
    elseif ($kind==='bool') { $type='tinyint(1)'; $default='0'; }
    elseif ($kind==='big') { $type='bigint(20) unsigned'; $default='1'; }
    elseif ($kind[0]==='E') { $parts=explode('=',substr($kind,1)); $type="enum('".str_replace(',',"','",$parts[0])."')"; $default=isset($parts[1])?"'".$parts[1]."'":null; $charset='utf8mb4'; $collation=$table==='celebritte_schema_ledger'?'utf8mb4_general_ci':'utf8mb4_unicode_ci'; }
    else { $type=match($kind[0]) {'b'=>'binary','v'=>'varbinary','a','u'=>'varchar','c'=>'char'}.'('.substr($kind,1).')'; if (in_array($kind[0],['a','c'],true)) { $charset='ascii'; $collation='ascii_bin'; } elseif ($kind[0]==='u') { $charset='utf8mb4'; $collation='utf8mb4_unicode_ci'; } }
    $rows[]=['table_name'=>$table,'column_name'=>$name,'column_type'=>$type,'nullable'=>$nullable?'YES':'NO','column_default'=>$default,'charset'=>$charset,'collation'=>$collation,'extra'=>'','generation'=>null];
}
foreach (['identities'=>'user_id','memberships'=>'user_id','events'=>'workspace_id,owner_user_id','event_members'=>'workspace_id,user_id','sessions'=>'user_id,expires_at','identity_tokens'=>'user_id,purpose,expires_at'] as $table=>$cols) foreach (explode(',',$cols) as $i=>$col) { $indexes[]=['table_name'=>$table,'index_name'=>'idx_'.$table,'column_name'=>$col,'position'=>(string)($i+1),'prefix_length'=>null,'index_type'=>'BTREE','direction'=>'A']; }
$verify=fn($r,$i)=>C::verify($r,$i,'utf8mb4','utf8mb4_general_ci');
$verify($rows,$indexes); ckCol(true);
$verify(array_reverse($rows),array_reverse($indexes)); ckCol(true);
foreach ($rows as $i=>$row) {
    $bad=$rows; unset($bad[$i]); rejectCol(fn()=>$verify($bad,$indexes));
    foreach (['column_type'=>'text','nullable'=>$row['nullable']==='YES'?'NO':'YES','column_default'=>'unexpected','charset'=>'unexpected','collation'=>'unexpected','extra'=>'auto_increment','generation'=>'1'] as $field=>$value) { $bad=$rows; $bad[$i][$field]=$value; rejectCol(fn()=>$verify($bad,$indexes)); }
    $bad=$rows; unset($bad[$i]['column_default']); rejectCol(fn()=>$verify($bad,$indexes));
    if ($row['nullable']==='YES') { $good=$rows; $good[$i]['column_default']=null; $verify($good,$indexes); ckCol(true); }
}
rejectCol(fn()=>$verify([...$rows,$rows[0]],$indexes));
rejectCol(fn()=>$verify([...$rows,array_replace($rows[0],['column_name'=>'extra'])],$indexes));
foreach ($indexes as $i=>$row) {
    $bad=$indexes; unset($bad[$i]); rejectCol(fn()=>$verify($rows,$bad));
    foreach (['column_name'=>'unknown','position'=>64,'prefix_length'=>1,'index_type'=>'HASH','direction'=>'D','index_name'=>'PRIMARY'] as $field=>$value) { $bad=$indexes; $bad[$i][$field]=$value; rejectCol(fn()=>$verify($rows,$bad)); }
}
rejectCol(fn()=>$verify($rows,[...$indexes,$indexes[0]]));
rejectCol(fn()=>$verify($rows,[...$indexes,array_replace($indexes[0],['index_name'=>'extra'])]));
rejectCol(fn()=>C::verify($rows,$indexes,'ascii','ascii_bin'));
echo 'OK: '.$n.' schema column/index assertions ('.count($rows).' columns, synthetic metadata)'.PHP_EOL;
