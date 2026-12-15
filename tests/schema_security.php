<?php
declare(strict_types=1);
require __DIR__.'/../src/Infrastructure/SchemaSecurity.php';
use Celebritte\Infrastructure\SchemaSecurity as S;
$n=0;
function ckSecurity(bool $ok): void { global $n; ++$n; if (!$ok) { throw new RuntimeException('FAIL security assertion '.$n); } }
function rejectSecurity(callable $f): void { try { $f(); } catch (RuntimeException) { ckSecurity(true); return; } ckSecurity(false); }
$objects=['triggers'=>0,'routines'=>'0','events'=>0,'views'=>'0'];
$session=['foreign_keys'=>1,'checks'=>'1','unique_keys'=>1];
S::objects($objects); ckSecurity(true); S::session($session); ckSecurity(true);
foreach ($objects as $key=>$v) {
    foreach ([1,'1',null,false,-1,'00'] as $bad) { $r=$objects; $r[$key]=$bad; rejectSecurity(fn()=>S::objects($r)); }
    $r=$objects; unset($r[$key]); rejectSecurity(fn()=>S::objects($r));
}
rejectSecurity(fn()=>S::objects($objects+['other'=>0]));
foreach ($session as $key=>$v) {
    foreach ([0,'0',null,true,2,'01'] as $bad) { $r=$session; $r[$key]=$bad; rejectSecurity(fn()=>S::session($r)); }
    $r=$session; unset($r[$key]); rejectSecurity(fn()=>S::session($r));
}
rejectSecurity(fn()=>S::session($session+['other'=>1]));
$db='cele_lab'; $account='login_user@localhost'; $who=' TO `login_user`@`localhost`';
$usage='GRANT USAGE ON *.*'.$who;
$users='GRANT SELECT ON `cele_lab`.`users`'.$who;
$sessions='GRANT SELECT, INSERT, UPDATE ON `cele_lab`.`sessions`'.$who;
$grants=[$usage,$users,$sessions];
$verify=fn($g)=>S::loginGrants($db,$account,null,$g);
$verify($grants); ckSecurity(true); $verify(array_reverse($grants)); ckSecurity(true); $verify([$users,$sessions]); ckSecurity(true);
$verify([$usage." IDENTIFIED BY PASSWORD '*".str_repeat('A',40)."'",$users,$sessions]); ckSecurity(true);
$verify([$usage,$users,'GRANT UPDATE, SELECT, INSERT ON `cele_lab`.`sessions`'.$who]); ckSecurity(true);
foreach (['ALL PRIVILEGES','SELECT, DELETE','SELECT, UPDATE','SELECT, SELECT','SELECT (id)'] as $priv) { rejectSecurity(fn()=>$verify([$usage,'GRANT '.$priv.' ON `cele_lab`.`users`'.$who,$sessions])); }
foreach (['ALL PRIVILEGES','SELECT, UPDATE','SELECT, INSERT, UPDATE, DELETE','SELECT, INSERT, UPDATE, UPDATE'] as $priv) { rejectSecurity(fn()=>$verify([$usage,$users,'GRANT '.$priv.' ON `cele_lab`.`sessions`'.$who])); }
foreach (['GRANT SELECT ON *.*','GRANT SELECT ON `cele_lab`.*','GRANT SELECT ON `other`.`users`','GRANT SELECT ON `cele_lab`.`identity_tokens`','GRANT `some_role`','GRANT PROXY ON `x`@`localhost`'] as $grant) { rejectSecurity(fn()=>$verify([$grant.$who,$users,$sessions])); }
foreach ([' WITH GRANT OPTION',' WITH ADMIN OPTION',"\n",' REQUIRE SSL',' IDENTIFIED BY PASSWORD \'bad\''] as $suffix) { rejectSecurity(fn()=>$verify([$usage.$suffix,$users,$sessions])); }
foreach ([[],[$users],[$sessions],[$users,$users,$sessions],[$usage,$usage,$users,$sessions],[$usage,$users,$sessions,'extra'],[1=>$users,2=>$sessions],[$usage,null,$sessions]] as $bad) { rejectSecurity(fn()=>$verify($bad)); }
foreach (['login_user@%','login_user@remote','login_user@localhost@other','bad-name@localhost'] as $bad) { rejectSecurity(fn()=>S::loginGrants($db,$bad,null,$grants)); }
foreach (['role_a','NONE','',false] as $role) { rejectSecurity(fn()=>S::loginGrants($db,$account,$role,$grants)); }
rejectSecurity(fn()=>S::loginGrants('bad-db',$account,null,$grants));
rejectSecurity(fn()=>$verify([$usage,str_replace('login_user','other',$users),$sessions]));
$remote=array_map(fn($g)=>str_replace('`localhost`','`127.0.0.1`',$g),$grants);
S::loginGrants($db,'login_user@127.0.0.1',null,$remote); ckSecurity(true);
$reader=[$usage];
$reader[]='GRANT SELECT (`user_id`, `workspace_id`, `slug`) ON `cele_lab`.`profiles`'.$who;
$reader[]='GRANT SELECT (`id`, `state`, `email_verified_at`, `locale`) ON `cele_lab`.`users`'.$who;
$reader[]='GRANT SELECT (`workspace_id`, `id`, `owner_user_id`, `slug`, `lifecycle`, `visibility`, `index_opt_in`, `policy_version`) ON `cele_lab`.`events`'.$who;
$reader[]='GRANT SELECT (`workspace_id`, `user_id`, `role`, `state`) ON `cele_lab`.`memberships`'.$who;
$reader[]='GRANT SELECT (`workspace_id`, `event_id`, `revision_id`) ON `cele_lab`.`event_publications`'.$who;
$reader[]='GRANT SELECT (`workspace_id`, `event_id`, `id`, `schema_version`, `payload_json`, `payload_hash`) ON `cele_lab`.`event_revisions`'.$who;
$reader[]='GRANT SELECT (`workspace_id`, `event_id`, `order_id`, `expires_at`, `revoked_at`, `granted_at`) ON `cele_lab`.`billing_entitlements`'.$who;
$reader[]='GRANT SELECT (`id`, `workspace_id`, `event_id`, `merchant`, `environment`, `state`, `total_minor`, `owner_user_id`) ON `cele_lab`.`billing_orders`'.$who;
$reader[]='GRANT SELECT (`order_id`, `merchant`, `environment`, `observed_status`, `refunded_minor`) ON `cele_lab`.`billing_payment_bindings`'.$who;
$reader[]='GRANT SELECT (`order_id`, `workspace_id`, `event_id`, `owner_user_id`) ON `cele_lab`.`billing_free_grants`'.$who;
$read=fn($g)=>S::publicationReaderGrants($db,$account,null,$g);
$read($reader);ckSecurity(true);$read(array_reverse($reader));ckSecurity(true);
$plain=array_map(fn($g)=>preg_replace_callback('/SELECT \(([^)]+)\)/',fn($m)=>'SELECT ('.str_replace(chr(96),'',$m[1]).')',$g),$reader);$read($plain);ckSecurity(true);
foreach([array_slice($reader,1),[...$reader,$users],array_replace($reader,[1=>$users]),array_replace($reader,[1=>str_replace('slug','password_hash',$reader[1])]),array_replace($reader,[1=>$reader[1].' WITH GRANT OPTION']),array_replace($reader,[2=>$reader[1]]),array_replace($reader,[1=>str_replace('SELECT (','UPDATE (',$reader[1])]),array_replace($reader,[1=>str_replace('slug','slug, slug',$reader[1])])] as $bad)rejectSecurity(fn()=>$read($bad));
rejectSecurity(fn()=>S::publicationReaderGrants($db,$account,'role_a',$reader));
echo "OK: $n schema security assertions (synthetic metadata and grants)\n";
