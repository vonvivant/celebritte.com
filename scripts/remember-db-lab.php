<?php
declare(strict_types=1);

// MUTATING disposable exercise. Never run on a shared/production database. Synthetic rows retained.
if (PHP_SAPI!=='cli') { http_response_code(404); exit(1); }
ini_set('display_errors','0'); ini_set('log_errors','0'); ini_set('zend.exception_ignore_args','1');
if ($argc!==4 || ($argv[1]??'')!=='--disposable') {
    fwrite(STDERR,"Usage: remember-db-lab.php --disposable DB_CONFIG WEB_ROOT\n"); exit(2);
}
use Celebritte\Infrastructure\{DatabaseConfig,MariaDbLab,MigrationPlan,PdoSchemaTopology,PdoSchemaColumns,PdoSchemaIntegrity,PdoSchemaSecurity};
use Celebritte\Event\{PdoRememberRules,PdoRememberConsent,PdoRememberMaterializer,PdoRememberDelivery,PdoRememberScan,PdoOrganizerMailSuppression,RememberRule,RememberOccurrence};

$n=0;
function expect(bool $ok):void { global $n;if (!$ok) throw new RuntimeException('Lab assertion failed');++$n; }
function writeRow(PDO $db,string $sql,#[\SensitiveParameter] array $params):void
{ $s=$db->prepare($sql); expect($s->execute($params)&&$s->rowCount()===1); }

$root=dirname(__DIR__);$stage='load';$db=null;$second=null;$held=false;$lock=null;$ok=false;
try {
    require_once $root.'/src/identity-runtime.php';
    require_once $root.'/src/publication-runtime.php';
    require_once $root.'/src/organizer-runtime.php';
    foreach (['MariaDbLab','MigrationPlan','SchemaTopology','PdoSchemaTopology','SchemaColumns','PdoSchemaColumns','SchemaIntegrity','PdoSchemaIntegrity','SchemaSecurity','PdoSchemaSecurity'] as $class)
        require_once $root.'/src/Infrastructure/'.$class.'.php';
    $config=DatabaseConfig::load($argv[2],$argv[3],$root); MariaDbLab::target($config->database);
    $stage='connect';$db=$config->connect();
    expect($db->query('SELECT DATABASE()')->fetchColumn()===$config->database&&str_contains((string)$db->query('SELECT VERSION()')->fetchColumn(),'MariaDB'));
    $stage='lock';$lock='cele:'.substr(hash('sha256',$config->database),0,58);
    $s=$db->prepare('SELECT GET_LOCK(?,0)');expect($s->execute([$lock])&&(int)$s->fetchColumn()===1);$held=true;
    $stage='base-audit';PdoSchemaSecurity::objects($db);PdoSchemaTopology::verify($db);PdoSchemaColumns::verify($db);
    PdoSchemaIntegrity::verify($db,MigrationPlan::inventory($root.'/database/migrations'));
    $counts=[];foreach(MariaDbLab::TABLES as $table)$counts[$table]=$db->query('SELECT COUNT(*) FROM '.$table)->fetchColumn();
    MariaDbLab::emptyApplication($counts);
    $stage='draft-preflight';$ddl=[];
    // Verify every input before the first implicit DDL commit. No retries or destructive cleanup.
    foreach ([
        ['002_organizer.sql','f981299ced7096161ad4b7f9d17fa1d488607cd3',['organizer_settings','organizer_invitations','organizer_schedule','organizer_wishlist','organizer_inbox','organizer_outbox']],
        ['003_organizer_notification_consent.sql','9ee1d349e4cf7488862c6b8a438ff82be3d3113c',['organizer_notification_consent']],
        ['004_organizer_money_goals.sql','0cd19f30c4e46fd080cd085d1c4e269fbcaad7b4',['organizer_money_goal_revisions']],
        ['005_billing_checkout.sql','43767aa8be1f28737f2a70ad23579588a7bea992',['billing_price_versions','billing_price_addons','billing_coupons','billing_orders']],
        ['006_billing_reconciliation.sql','5513058308627beeefcd34df20ba5033a29e1c7e',['billing_payment_bindings','billing_payment_ledger','billing_entitlements']],
        ['007_free_publication.sql','3278efcacc0a6cf970e58e970f62bd4bba27dc4b',['billing_free_policies','billing_free_grants']],
        ['008_event_revisions.sql','f37a3571cfad63bc6b846a2ee0d037dc5f920bcb',['event_revisions','event_publications','event_drafts']],
        ['018_event_timing.sql','a9449c2bde58e980948f901bd4a43acdb8880b4d',['organizer_event_timing_revisions']],
        ['019_remember_rules.sql','ae406d5516d2d43d272519f4da2aee91af829552',['organizer_remember_rule_revisions']],
        ['020_remember_consent.sql','951af0257f9f0199f690807574c4b1182cbf2575',['organizer_remember_consent']],
        ['021_remember_occurrences.sql','4372aa5ec815599c475d9e32d6f0a1a245bb0c50',['organizer_remember_occurrences']],
        ['022_remember_delivery.sql','4dc6de4193b92fe7a1675d611f65b41e7732ade2',['@schedule-alter','organizer_remember_delivery']],
        ['023_remember_scan.sql','c293e498d0d2cba905a0c0434ceb5143a5424ef6',['organizer_remember_scan']],
        ['024_organizer_mail_suppression.sql','e05b90bbaba9a6302c144fa9a8a830902966b84c',['organizer_mail_suppression']],
        ['025_organizer_mail_unsubscribe.sql','36c827c7515edd955fb0ddde21d5ee4d4cd51355',['organizer_mail_unsubscribe_tokens']],
    ] as [$name,$hash,$tables]) {
        $sql=file_get_contents($root.'/database/drafts/'.$name);
        expect(is_string($sql)&&sha1('blob '.strlen($sql)."\0".$sql)===$hash);
        $parts=array_map('trim',explode(';',(string)preg_replace('/^--[^\r\n]*(?:\r?\n|$)/m','',$sql)));
        expect(array_pop($parts)===''&&count($parts)===count($tables));
        foreach($parts as $i=>$part){
            $prefix=$tables[$i]==='@schedule-alter'?"ALTER TABLE organizer_schedule\n    ADD COLUMN remember_changed_at ":'CREATE TABLE '.$tables[$i].' (';
            expect(str_starts_with($part,$prefix));$ddl[]=$part;
        }
    }
    $stage='draft-ddl';foreach($ddl as $statement)expect($db->exec($statement)!==false);
    $stage='fixtures';$accounts=[];$now=(int)$db->query('SELECT UNIX_TIMESTAMP()')->fetchColumn();
    $price=random_bytes(16);
    writeRow($db,"INSERT INTO billing_price_versions (id,plan_code,market,currency,base_minor,tax_bps,duration_days,valid_from,valid_until) VALUES (?,'lab','AR','ARS',100,0,1,?,?)",[$price,$now-1,$now+3600]);
    foreach(['a','b'] as $name){
        [$u,$w,$e,$revision,$order]=array_map(static fn()=>random_bytes(16),range(1,5));$digest=random_bytes(32);
        writeRow($db,"INSERT INTO users (id,email_key,email_verified_at,state,locale,created_at) VALUES (?,?,UTC_TIMESTAMP(6),'ACTIVE','es',UTC_TIMESTAMP(6))",[$u,'lab-'.bin2hex($u).'@example.invalid']);
        writeRow($db,'INSERT INTO workspaces (id,created_at) VALUES (?,UTC_TIMESTAMP(6))',[$w]);
        writeRow($db,"INSERT INTO memberships (workspace_id,user_id,role,state,created_at) VALUES (?,?,'OWNER','ACTIVE',UTC_TIMESTAMP(6))",[$w,$u]);
        writeRow($db,"INSERT INTO events (id,workspace_id,owner_user_id,slug,title,lifecycle,visibility,created_at) VALUES (?,?,?,'lab','Evento sintético','PUBLISHED','PUBLIC',UTC_TIMESTAMP(6))",[$e,$w,$u]);
        writeRow($db,'INSERT INTO sessions (token_digest,user_id,created_at,expires_at) VALUES (?,?,UTC_TIMESTAMP(6),UTC_TIMESTAMP(6)+INTERVAL 1 HOUR)',[$digest,$u]);
        // Snapshot fixture only; does not exercise the Studio payload validator or payment reconciliation.
        $payload='{}';$hash=hash('sha256',$payload,true);
        writeRow($db,'INSERT INTO event_revisions (id,workspace_id,event_id,author_user_id,schema_version,payload_json,payload_hash,created_at) VALUES (?,?,?,?,1,?,?,?)',[$revision,$w,$e,$u,$payload,$hash,$now]);
        writeRow($db,'INSERT INTO event_publications (workspace_id,event_id,revision_id,published_at) VALUES (?,?,?,?)',[$w,$e,$revision,$now-600]);
        writeRow($db,"INSERT INTO billing_orders (id,workspace_id,event_id,owner_user_id,request_key,request_hash,price_version_id,merchant,environment,currency,total_minor,quote_json,quote_hash,state,created_at,quote_expires_at) VALUES (?,?,?,?,?,?,?,'lab','sandbox','ARS',100,?,?,'APPROVED',?,?)",[$order,$w,$e,$u,random_bytes(16),$hash,$price,$payload,$hash,$now,$now+1800]);
        writeRow($db,"INSERT INTO billing_payment_bindings (order_id,merchant,environment,payment_id,observed_at,observed_status,refunded_minor) VALUES (?,'lab','sandbox',?,?,'approved',0)",[$order,'synthetic-'.bin2hex($order),$now]);
        writeRow($db,'INSERT INTO billing_entitlements (order_id,workspace_id,event_id,granted_at,expires_at) VALUES (?,?,?,?,?)',[$order,$w,$e,$now,$now+3600]);
        $accounts[$name]=['digest'=>$digest,'w'=>bin2hex($w),'e'=>bin2hex($e),'user'=>bin2hex($u),'email'=>'lab-'.bin2hex($u).'@example.invalid','order'=>$order];
    }
    $stage='second-connection';$second=$config->connect();
    expect($second->query('SELECT DATABASE()')->fetchColumn()===$config->database&&$second->query('SELECT CONNECTION_ID()')->fetchColumn()!==$db->query('SELECT CONNECTION_ID()')->fetchColumn());
    PdoSchemaSecurity::objects($second);
    $a=$accounts['a'];$b=$accounts['b'];$w=$a['w'];$e=$a['e'];$d=$a['digest'];
    $scope=[hex2bin($w),hex2bin($e)];
    $stage='consent';$consent=new PdoRememberConsent($db);$consent2=new PdoRememberConsent($second);
    $rules=new PdoRememberRules($db,true);$rules2=new PdoRememberRules($second,true);
    $mat=new PdoRememberMaterializer($db,true);$mat2=new PdoRememberMaterializer($second,true);
    expect(!$mat->materializeEvent($w,$e)['authorized']);
    expect($consent2->edit($b['digest'],$w,$e,$e,'create',0,['enabled'=>true])==='DENIED');
    expect($consent->edit($d,$w,$e,$e,'create',0,['enabled'=>true])==='CREATED');
    expect($consent2->edit($d,$w,$e,$e,'create',0,['enabled'=>true])==='CONFLICT');
    // Backdate only the isolated fixture to exercise a due window without real-time sleeps.
    writeRow($db,'UPDATE organizer_remember_consent SET enabled_at=UTC_TIMESTAMP(6)-INTERVAL 300 SECOND WHERE workspace_id=? AND event_id=?',$scope);
    $stage='rules';$ids=[bin2hex(random_bytes(16)),bin2hex(random_bytes(16)),bin2hex(random_bytes(16))];
    $f=array_replace(array_fill_keys(array_keys(RememberRule::FIELDS),''),['label'=>'Synthetic rule','mode'=>'absolute','zone'=>'UTC','fold'=>'reject','local'=>gmdate('Y-m-d\TH:i:s',$now-120),'frequency'=>'once','interval'=>'1','count'=>'1']);
    foreach($ids as $id){
        expect($rules2->edit($b['digest'],$w,$e,$id,'create',0,$f)==='DENIED');
        expect($rules->edit($d,$w,$e,$id,'create',0,$f)==='CREATED');
        writeRow($db,'UPDATE organizer_remember_rule_revisions SET created_at=UTC_TIMESTAMP(6)-INTERVAL 300 SECOND WHERE workspace_id=? AND event_id=? AND rule_id=? AND version=1',[...$scope,hex2bin($id)]);
    }
    $legacyId=bin2hex(random_bytes(16));$legacy=array_replace($f,['zone'=>'Asia/Tokyo','local'=>'2000-01-01T00:00:00']);
    $legacyJson=json_encode($legacy,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
    writeRow($db,'INSERT INTO organizer_remember_rule_revisions (workspace_id,event_id,rule_id,version,actor_id,rule_json,created_at) VALUES (?,?,?,1,?,?,UTC_TIMESTAMP(6)-INTERVAL 300 SECOND)',[...$scope,hex2bin($legacyId),hex2bin($a['user']),$legacyJson]);
    $stage='materialize';$result=$mat->materializeEvent($w,$e);
    expect($result===['authorized'=>true,'rules'=>4,'blocked'=>1,'due'=>3,'created'=>3,'existing'=>0]);
    expect($mat2->materializeEvent($w,$e)===array_replace($result,['created'=>0,'existing'=>3]));
    expect(!$mat2->materializeEvent($b['w'],$b['e'])['authorized']);
    expect($second->beginTransaction());
    $view=$rules2->snapshot($w,$e);expect(count($view)===4&&count(array_filter($view,fn($r)=>$r['id']===$legacyId&&$r['fields']===$legacy))===1);
    expect($second->commit());
    expect($rules2->edit($d,$w,$e,$legacyId,'delete',1,[])==='DELETED');
    $stage='scan';$scan=new PdoRememberScan($db,'lab','sandbox');$visited=[];
    $sweep=$scan->run(function($workspace,$event,$plan)use(&$visited):bool{$visited[]=[$workspace,$event,$plan];return true;},2);
    expect($sweep===['visited'=>1,'wrapped'=>true,'paused'=>false]&&$visited===[[$w,$e,true]]);
    $stage='queue';$queue=new PdoRememberDelivery($db,$w,$e,'lab','sandbox',true,true);$queue2=new PdoRememberDelivery($second,$w,$e,'lab','sandbox',true,true);
    expect($queue->enqueue()===3&&$queue2->enqueue()===0&&$queue2->hasDue());
    $lease=$queue->claim();expect(is_array($lease)&&$lease['attempt']===1&&$lease['generation']===1);
    expect($queue2->eligible($lease['key'],1,1)&&!$queue2->eligible($lease['key'],2,1));
    expect($queue2->resolve($lease)===$a['email']);
    // No mail transport: simulate uncertainty to verify the durable terminal state and stale fence.
    expect($queue2->complete($lease['key'],1,1,'uncertain'));
    expect(!$queue->complete($lease['key'],1,1,'accepted'));
    $stage='suppression';$lease2=$queue2->claim();expect(is_array($lease2)&&$lease2['key']!==$lease['key']);
    $suppression=new PdoOrganizerMailSuppression($second);
    expect($suppression->block(PdoOrganizerMailSuppression::digest($a['email']),'unsubscribe')==='BLOCKED');
    expect($queue->resolve($lease2)===null&&$queue->complete($lease2['key'],1,1,'suppressed'));
    $stage='expired-lease';$lease3=$queue->claim();expect(is_array($lease3));
    writeRow($db,'UPDATE organizer_remember_delivery SET lease_until=UTC_TIMESTAMP(6)-INTERVAL 1 SECOND WHERE dedupe_key=?',[hex2bin($lease3['key'])]);
    expect($queue2->quarantineExpired()===1&&!$queue->hasDue()&&$queue->claim()===null);
    expect(!$queue->complete($lease3['key'],1,1,'accepted'));
    $stage='revoke-consent';
    expect($consent2->edit($d,$w,$e,$e,'update',1,['enabled'=>false])==='UPDATED');
    expect(!$mat->materializeEvent($w,$e)['authorized']&&$queue->enqueue()===0);
    $state=$db->query('SELECT state,COUNT(*) AS n FROM organizer_remember_delivery GROUP BY state ORDER BY state')->fetchAll(PDO::FETCH_KEY_PAIR);
    expect(array_map('intval',$state)===['AMBIGUOUS'=>2,'SUPPRESSED'=>1]);
    $ok=true;
} catch(Throwable) {
    fwrite(STDERR,"Remember DB lab not confirmed at ".$stage."; inspect isolated schema offline; no SMTP, retry or deploy\n");
} finally {
    foreach([$second,$db] as $connection)if($connection instanceof PDO&&$connection->inTransaction()){try{if(!$connection->rollBack())$ok=false;}catch(Throwable){$ok=false;}}
    if($held&&$db instanceof PDO){try{$s=$db->prepare('SELECT RELEASE_LOCK(?)');if(!$s->execute([$lock])||(int)$s->fetchColumn()!==1)$ok=false;}catch(Throwable){$ok=false;}}
}
if(!$ok)exit(1);
echo "REMEMBER_DB_LAB_OK; $n assertions; no SMTP performed; no production approval\n";
