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
$columnGrants=[$usage];
$columnGrants[]='GRANT INSERT (`id`, `email_key`, `password_hash`, `locale`, `created_at`) ON `cele_lab`.`users`'.$who;
$columnGrants[]='GRANT INSERT (`id`, `created_at`) ON `cele_lab`.`workspaces`'.$who;
$columnGrants[]='GRANT INSERT (`workspace_id`, `user_id`, `role`, `state`, `created_at`) ON `cele_lab`.`memberships`'.$who;
$columnGrants[]='GRANT INSERT (`user_id`, `workspace_id`, `slug`, `created_at`) ON `cele_lab`.`profiles`'.$who;
$role='signup'; S::columnGrants($role,$db,$account,null,$columnGrants);ckSecurity(true);
S::columnGrants($role,$db,$account,null,array_reverse($columnGrants));ckSecurity(true);
foreach([array_slice($columnGrants,1),array_replace($columnGrants,[1=>$columnGrants[1].' WITH GRANT OPTION']),array_replace($columnGrants,[1=>$users]),array_replace($columnGrants,[1=>str_replace(' ON ',' , DELETE ON ',$columnGrants[1])])] as $bad)rejectSecurity(fn()=>S::columnGrants($role,$db,$account,null,$bad));
$columnGrants=[$usage];
$columnGrants[]='GRANT SELECT (`id`, `state`, `email_verified_at`), UPDATE (`email_verified_at`) ON `cele_lab`.`users`'.$who;
$columnGrants[]='GRANT SELECT (`token_digest`, `user_id`, `purpose`, `consumed_at`, `revoked_at`, `expires_at`), INSERT (`token_digest`, `user_id`, `purpose`, `created_at`, `expires_at`), UPDATE (`consumed_at`, `revoked_at`) ON `cele_lab`.`identity_tokens`'.$who;
$role='verify'; S::columnGrants($role,$db,$account,null,$columnGrants);ckSecurity(true);
S::columnGrants($role,$db,$account,null,array_reverse($columnGrants));ckSecurity(true);
foreach([array_slice($columnGrants,1),array_replace($columnGrants,[1=>$columnGrants[1].' WITH GRANT OPTION']),array_replace($columnGrants,[1=>$users]),array_replace($columnGrants,[1=>str_replace(' ON ',' , DELETE ON ',$columnGrants[1])])] as $bad)rejectSecurity(fn()=>S::columnGrants($role,$db,$account,null,$bad));
$columnGrants=[$usage];
$columnGrants[]='GRANT SELECT (`id`, `state`, `email_verified_at`, `password_hash`), UPDATE (`password_hash`) ON `cele_lab`.`users`'.$who;
$columnGrants[]='GRANT SELECT (`token_digest`, `user_id`, `purpose`, `consumed_at`, `revoked_at`, `expires_at`), INSERT (`token_digest`, `user_id`, `purpose`, `created_at`, `expires_at`), UPDATE (`consumed_at`, `revoked_at`) ON `cele_lab`.`identity_tokens`'.$who;
$columnGrants[]='GRANT SELECT (`user_id`, `revoked_at`), UPDATE (`revoked_at`) ON `cele_lab`.`sessions`'.$who;
$role='reset'; S::columnGrants($role,$db,$account,null,$columnGrants);ckSecurity(true);
S::columnGrants($role,$db,$account,null,array_reverse($columnGrants));ckSecurity(true);
foreach([array_slice($columnGrants,1),array_replace($columnGrants,[1=>$columnGrants[1].' WITH GRANT OPTION']),array_replace($columnGrants,[1=>$users]),array_replace($columnGrants,[1=>str_replace(' ON ',' , DELETE ON ',$columnGrants[1])])] as $bad)rejectSecurity(fn()=>S::columnGrants($role,$db,$account,null,$bad));
$columnGrants=[$usage];
$columnGrants[]='GRANT SELECT (`dedupe_key`, `workspace_id`, `event_id`, `occurrence_id`, `recipient_id`, `kind`, `locale`, `state`, `attempts`, `lease_generation`, `lease_until`, `available_at`, `created_at`), UPDATE (`state`, `attempts`, `lease_generation`, `lease_until`, `available_at`) ON `cele_lab`.`organizer_outbox`'.$who;
$columnGrants[]='GRANT SELECT (`id`, `workspace_id`, `owner_user_id`, `lifecycle`) ON `cele_lab`.`events`'.$who;
$columnGrants[]='GRANT SELECT (`id`, `email_key`, `email_verified_at`, `state`) ON `cele_lab`.`users`'.$who;
$columnGrants[]='GRANT SELECT (`workspace_id`, `user_id`, `role`, `state`) ON `cele_lab`.`memberships`'.$who;
$columnGrants[]='GRANT SELECT (`workspace_id`, `event_id`, `recipient_id`, `email_digest`, `verified_at`, `enabled`, `enabled_at`, `version`) ON `cele_lab`.`organizer_notification_consent`'.$who;
$columnGrants[]='GRANT SELECT (`email_digest`, `reason`, `blocked`, `version`, `changed_at`) ON `cele_lab`.`organizer_mail_suppression`'.$who;
$role='organizer_mail'; S::columnGrants($role,$db,$account,null,$columnGrants);ckSecurity(true);
S::columnGrants($role,$db,$account,null,array_reverse($columnGrants));ckSecurity(true);
foreach([array_slice($columnGrants,1),array_replace($columnGrants,[1=>$columnGrants[1].' WITH GRANT OPTION']),array_replace($columnGrants,[1=>$users]),array_replace($columnGrants,[1=>str_replace(' ON ',' , DELETE ON ',$columnGrants[1])])] as $bad)rejectSecurity(fn()=>S::columnGrants($role,$db,$account,null,$bad));

$materializer=[$usage];
$materializer[]='GRANT SELECT (id, workspace_id, owner_user_id, lifecycle) ON `cele_lab`.`events`'.$who;
$materializer[]='GRANT SELECT (id, email_key, email_verified_at, state) ON `cele_lab`.`users`'.$who;
$materializer[]='GRANT SELECT (workspace_id, user_id, role, state) ON `cele_lab`.`memberships`'.$who;
$materializer[]='GRANT SELECT (workspace_id, event_id, recipient_id, email_digest, verified_at, enabled, enabled_at, version) ON `cele_lab`.`organizer_remember_consent`'.$who;
$materializer[]='GRANT SELECT (workspace_id, event_id, rule_id, version, rule_json, created_at) ON `cele_lab`.`organizer_remember_rule_revisions`'.$who;
$materializer[]='GRANT SELECT (workspace_id, event_id, rule_id, ordinal, occurrence_id, rule_version, recipient_id, consent_version, planned_at, anchor_at, created_at), INSERT (workspace_id, event_id, rule_id, ordinal, occurrence_id, rule_version, recipient_id, consent_version, planned_at, anchor_at, created_at) ON `cele_lab`.`organizer_remember_occurrences`'.$who;
$materializer[]='GRANT SELECT (workspace_id, event_id, id, starts_at) ON `cele_lab`.`organizer_schedule`'.$who;
$matRole='remember_materialize';
S::columnGrants($matRole,$db,$account,null,$materializer);ckSecurity(true);
S::columnGrants($matRole,$db,$account,null,array_reverse($materializer));ckSecurity(true);
$timingRole='remember_materialize_timing';
$withTiming=[...$materializer,'GRANT SELECT (workspace_id, event_id, version, starts_at, time_zone) ON `cele_lab`.`organizer_event_timing_revisions`'.$who];
S::columnGrants($timingRole,$db,$account,null,$withTiming);ckSecurity(true);
rejectSecurity(fn()=>S::columnGrants($timingRole,$db,$account,null,$materializer));
rejectSecurity(fn()=>S::columnGrants($matRole,$db,$account,null,$withTiming));
foreach([array_slice($materializer,1),array_replace($materializer,[1=>$users]),array_replace($materializer,[1=>$materializer[1].' WITH GRANT OPTION']),array_replace($materializer,[2=>str_replace('email_key','password_hash',$materializer[2])]),array_replace($materializer,[6=>str_replace('INSERT (','UPDATE (',$materializer[6])]),array_replace($materializer,[6=>str_replace(', INSERT (',', DELETE (',$materializer[6])])] as $bad)rejectSecurity(fn()=>S::columnGrants($matRole,$db,$account,null,$bad));
rejectSecurity(fn()=>S::columnGrants($matRole,$db,$account,'role_a',$materializer));

$rememberDelivery=[$usage];
$rememberDelivery[]='GRANT SELECT (occurrence_id, dedupe_key, merchant, environment, locale, state, attempts, lease_generation, available_at, lease_until, created_at), INSERT (occurrence_id, dedupe_key, merchant, environment, locale, state, available_at, created_at), UPDATE (state, attempts, lease_generation, available_at, lease_until) ON `cele_lab`.`organizer_remember_delivery`'.$who;
$rememberDelivery[]='GRANT SELECT (workspace_id, event_id, rule_id, ordinal, occurrence_id, rule_version, recipient_id, consent_version, planned_at, anchor_at, created_at) ON `cele_lab`.`organizer_remember_occurrences`'.$who;
$rememberDelivery[]='GRANT SELECT (workspace_id, event_id, rule_id, version, rule_json, created_at) ON `cele_lab`.`organizer_remember_rule_revisions`'.$who;
$rememberDelivery[]='GRANT SELECT (email_digest, reason, blocked, version, changed_at) ON `cele_lab`.`organizer_mail_suppression`'.$who;
$rememberDelivery[]='GRANT SELECT (workspace_id, event_id, recipient_id, version, enabled, enabled_at, email_digest, verified_at) ON `cele_lab`.`organizer_remember_consent`'.$who;
$rememberDelivery[]='GRANT SELECT (workspace_id, event_id, id, starts_at, remember_changed_at) ON `cele_lab`.`organizer_schedule`'.$who;
$rememberDelivery[]='GRANT SELECT (workspace_id, id, owner_user_id, lifecycle, visibility, index_opt_in, policy_version) ON `cele_lab`.`events`'.$who;
$rememberDelivery[]='GRANT SELECT (id, email_key, locale, state, email_verified_at) ON `cele_lab`.`users`'.$who;
$rememberDelivery[]='GRANT SELECT (workspace_id, user_id, role, state) ON `cele_lab`.`memberships`'.$who;
$rememberDelivery[]='GRANT SELECT (workspace_id, event_id, revision_id, published_at) ON `cele_lab`.`event_publications`'.$who;
$rememberDelivery[]='GRANT SELECT (workspace_id, event_id, id) ON `cele_lab`.`event_revisions`'.$who;
$rememberDelivery[]='GRANT SELECT (workspace_id, event_id, order_id, granted_at, expires_at, revoked_at) ON `cele_lab`.`billing_entitlements`'.$who;
$rememberDelivery[]='GRANT SELECT (id, workspace_id, event_id, merchant, environment, state, total_minor, owner_user_id) ON `cele_lab`.`billing_orders`'.$who;
$rememberDelivery[]='GRANT SELECT (order_id, merchant, environment, observed_status, refunded_minor) ON `cele_lab`.`billing_payment_bindings`'.$who;
$rememberDelivery[]='GRANT SELECT (order_id, workspace_id, event_id, owner_user_id) ON `cele_lab`.`billing_free_grants`'.$who;
$rememberScan=[$usage];
$rememberScan[]='GRANT SELECT (merchant, environment, last_workspace_id, last_event_id, version), INSERT (merchant, environment, last_workspace_id, last_event_id, version, updated_at), UPDATE (last_workspace_id, last_event_id, version, updated_at) ON `cele_lab`.`organizer_remember_scan`'.$who;
$rememberScan[]='GRANT SELECT (workspace_id, event_id, enabled) ON `cele_lab`.`organizer_remember_consent`'.$who;
$rememberScan[]='GRANT SELECT (workspace_id, id, lifecycle) ON `cele_lab`.`events`'.$who;
$rememberScan[]='GRANT SELECT (workspace_id, event_id, occurrence_id) ON `cele_lab`.`organizer_remember_occurrences`'.$who;
$rememberScan[]='GRANT SELECT (occurrence_id, merchant, environment, state) ON `cele_lab`.`organizer_remember_delivery`'.$who;
$timingGrant='GRANT SELECT (workspace_id, event_id, version, starts_at, time_zone, created_at) ON `cele_lab`.`organizer_event_timing_revisions`'.$who;
$linkGrant='GRANT SELECT (token_digest, email_digest, issued_at, expires_at), INSERT (token_digest, email_digest, issued_at, expires_at) ON `cele_lab`.`organizer_mail_unsubscribe_tokens`'.$who;
foreach(['remember_delivery'=>$rememberDelivery,'remember_delivery_timing'=>[...$rememberDelivery,$timingGrant],'remember_delivery_links'=>[...$rememberDelivery,$linkGrant],'remember_delivery_timing_links'=>[...$rememberDelivery,$timingGrant,$linkGrant],'remember_scan'=>$rememberScan] as $service=>$fixture){
    S::columnGrants($service,$db,$account,null,$fixture);ckSecurity(true);
    S::columnGrants($service,$db,$account,null,array_reverse($fixture));ckSecurity(true);
    rejectSecurity(fn()=>S::columnGrants($service,$db,$account,null,array_slice($fixture,1)));
    rejectSecurity(fn()=>S::columnGrants($service,$db,$account,'role_a',$fixture));
    rejectSecurity(fn()=>S::columnGrants($service,$db,$account,null,array_replace($fixture,[1=>$fixture[1].' WITH GRANT OPTION'])));
}
rejectSecurity(fn()=>S::columnGrants('remember_delivery',$db,$account,null,[...$rememberDelivery,$timingGrant]));
rejectSecurity(fn()=>S::columnGrants('remember_delivery_links',$db,$account,null,$rememberDelivery));
rejectSecurity(fn()=>S::columnGrants('remember_scan',$db,$account,null,$rememberDelivery));
rejectSecurity(fn()=>S::columnGrants('remember_delivery',$db,$account,null,$rememberScan));
echo "OK: $n schema security assertions (synthetic metadata and grants)\n";
