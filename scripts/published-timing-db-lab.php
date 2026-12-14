<?php
declare(strict_types=1);

// MUTATING disposable exercise. Never run on a shared/production database. Synthetic rows retained.
if (PHP_SAPI!=='cli') { http_response_code(404); exit(1); }
ini_set('display_errors','0'); ini_set('zend.exception_ignore_args','1');
if ($argc!==4 || ($argv[1]??'')!=='--disposable') {
    fwrite(STDERR,"Usage: published-timing-db-lab.php --disposable DB_CONFIG WEB_ROOT\n"); exit(2);
}
use Celebritte\Infrastructure\{DatabaseConfig,MariaDbLab,MigrationPlan,PdoSchemaTopology,PdoSchemaColumns,PdoSchemaIntegrity,PdoSchemaSecurity};
use Celebritte\Event\PdoEventTiming;
use Celebritte\Publication\{PdoPublicationSnapshot,PdoPublishedTiming,Policy};
use Celebritte\Sharing\PublishedEventCalendar;

function expect(bool $ok):void { if (!$ok) throw new RuntimeException('Lab assertion failed'); }
function writeRow(PDO $db,string $sql,#[\SensitiveParameter] array $params):void
{ $s=$db->prepare($sql); expect($s->execute($params)&&$s->rowCount()===1); }

$root=dirname(__DIR__);$stage='load';$db=null;$second=null;$held=false;$lock=null;$ok=false;
try {
    require_once $root.'/src/identity-runtime.php';
    require_once $root.'/src/publication-runtime.php';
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
        ['005_billing_checkout.sql','43767aa8be1f28737f2a70ad23579588a7bea992',['billing_price_versions','billing_price_addons','billing_coupons','billing_orders']],
        ['006_billing_reconciliation.sql','5513058308627beeefcd34df20ba5033a29e1c7e',['billing_payment_bindings','billing_payment_ledger','billing_entitlements']],
        ['007_free_publication.sql','3278efcacc0a6cf970e58e970f62bd4bba27dc4b',['billing_free_policies','billing_free_grants']],
        ['008_event_revisions.sql','f37a3571cfad63bc6b846a2ee0d037dc5f920bcb',['event_revisions','event_publications','event_drafts']],
        ['018_event_timing.sql','a9449c2bde58e980948f901bd4a43acdb8880b4d',['organizer_event_timing_revisions']],
        ['027_published_event_timing.sql','48ce5e63422269ce3c41818f01f0ad345547e021',['event_published_timing']],
    ] as [$name,$hash,$tables]) {
        $sql=file_get_contents($root.'/database/drafts/'.$name);
        expect(is_string($sql)&&sha1('blob '.strlen($sql)."\0".$sql)===$hash);
        $parts=array_map('trim',explode(';',(string)preg_replace('/^--[^\r\n]*(?:\r?\n|$)/m','',$sql)));
        expect(array_pop($parts)===''&&count($parts)===count($tables));
        foreach($parts as $i=>$part){expect(str_starts_with($part,'CREATE TABLE '.$tables[$i].' ('));$ddl[]=$part;}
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
        writeRow($db,'INSERT INTO event_publications (workspace_id,event_id,revision_id,published_at) VALUES (?,?,?,?)',[$w,$e,$revision,$now]);
        writeRow($db,"INSERT INTO billing_orders (id,workspace_id,event_id,owner_user_id,request_key,request_hash,price_version_id,merchant,environment,currency,total_minor,quote_json,quote_hash,state,created_at,quote_expires_at) VALUES (?,?,?,?,?,?,?,'lab','sandbox','ARS',100,?,?,'APPROVED',?,?)",[$order,$w,$e,$u,random_bytes(16),$hash,$price,$payload,$hash,$now,$now+1800]);
        writeRow($db,"INSERT INTO billing_payment_bindings (order_id,merchant,environment,payment_id,observed_at,observed_status,refunded_minor) VALUES (?,'lab','sandbox',?,?,'approved',0)",[$order,'synthetic-'.bin2hex($order),$now]);
        writeRow($db,'INSERT INTO billing_entitlements (order_id,workspace_id,event_id,granted_at,expires_at) VALUES (?,?,?,?,?)',[$order,$w,$e,$now,$now+3600]);
        $accounts[$name]=['digest'=>$digest,'w'=>bin2hex($w),'e'=>bin2hex($e),'revision'=>bin2hex($revision),'order'=>$order];
    }
    $stage='second-connection';$second=$config->connect();
    expect($second->query('SELECT DATABASE()')->fetchColumn()===$config->database&&$second->query('SELECT CONNECTION_ID()')->fetchColumn()!==$db->query('SELECT CONNECTION_ID()')->fetchColumn());
    PdoSchemaSecurity::objects($second);
    $a=$accounts['a'];$b=$accounts['b'];$w=$a['w'];$e=$a['e'];$d=$a['digest'];$rev=$a['revision'];
    $edit=new PdoEventTiming($db);$pub=new PdoPublishedTiming($db,'lab','sandbox');$pub2=new PdoPublishedTiming($second,'lab','sandbox');
    $first=['start'=>'2027-06-15T21:30:00Z','end'=>'2027-06-16T01:00:00Z','zone'=>'America/Argentina/Buenos_Aires'];
    $stage='selection';expect($pub->view($d,$w,$e)['status']==='NONE');
    expect($edit->edit($d,$w,$e,$e,'create',0,$first)==='CREATED');
    expect($pub2->set($b['digest'],$w,$e,1,$rev,0,1)['result']==='DENIED');
    expect($pub->set($d,$w,$e,1,$rev,0,1)===['result'=>'SHARED','shareVersion'=>'1']);
    expect($pub2->set($d,$w,$e,1,$rev,0,1)['result']==='CONFLICT');
    $next=$first;$next['end']='2027-06-16T02:00:00Z';
    expect($edit->edit($d,$w,$e,$e,'update',1,$next)==='UPDATED');
    $view=$pub2->view($d,$w,$e);expect($view['shared']===$first&&$view['current']['fields']===$next);
    expect($pub2->set($d,$w,$e,1,$rev,1,1)['result']==='CONFLICT');
    $stage='read-snapshot';
    expect($second->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ, READ ONLY')!==false&&$second->beginTransaction());
    $snapshot=(new PdoPublicationSnapshot($second,'lab','sandbox'))->withinTransaction($w,$e);
    expect($snapshot!==null&&Policy::guestMayRead($snapshot['event'],new DateTimeImmutable('@'.$snapshot['asOf'])));
    $shared=$pub2->readWithin($w,$e,$snapshot);
    expect($shared!==null&&$shared['end']===$first['end']&&$shared['sequence']===1);
    $ics=PublishedEventCalendar::render($w,$e,'Evento sintético',$shared,false);
    expect(str_contains($ics,"SEQUENCE:1\r\n")&&str_contains($ics,"DTEND:20270616T010000Z\r\n")&&!str_contains($ics,$w));
    expect($second->commit());
    $stage='contended-lock';expect($db->beginTransaction());
    $s=$db->prepare('SELECT id FROM events WHERE workspace_id=? AND id=? FOR UPDATE');expect($s->execute([hex2bin($w),hex2bin($e)])&&$s->fetchColumn()===hex2bin($e));
    expect($second->exec('SET SESSION innodb_lock_wait_timeout=1')!==false);
    $blocked=false;try{$pub2->set($d,$w,$e,1,$rev,1,2);}catch(RuntimeException){$blocked=true;}
    expect($blocked&&!$second->inTransaction()&&$db->rollBack());
    expect($pub2->view($d,$w,$e)['shared']===$first);
    $stage='policy-change';
    expect($pub2->set($d,$w,$e,1,$rev,1,2)===['result'=>'SHARED','shareVersion'=>'2']);
    writeRow($db,'UPDATE events SET policy_version=2 WHERE workspace_id=? AND id=?',[hex2bin($w),hex2bin($e)]);
    expect($pub2->view($d,$w,$e)['status']==='STALE');
    expect($pub2->set($d,$w,$e,1,$rev,2,2)['result']==='CONFLICT');
    expect($pub2->set($d,$w,$e,2,$rev,2,2)['shareVersion']==='3');
    $stage='constraints';
    MariaDbLab::expectError(fn()=>writeRow($db,'UPDATE event_published_timing SET revision_id=? WHERE workspace_id=? AND event_id=?',[hex2bin($b['revision']),hex2bin($w),hex2bin($e)]),1452);
    MariaDbLab::expectError(fn()=>writeRow($db,'UPDATE event_published_timing SET timing_version=NULL WHERE workspace_id=? AND event_id=?',[hex2bin($w),hex2bin($e)]),4025);
    $stage='withdrawal';
    writeRow($db,'UPDATE billing_entitlements SET revoked_at=? WHERE order_id=?',[$now,$a['order']]);
    expect(!$pub2->view($d,$w,$e)['canShare']);
    expect($pub2->set($d,$w,$e,2,$rev,3,2)['result']==='RIGHT_REQUIRED');
    expect($pub2->set($d,$w,$e,2,$rev,3,null)===['result'=>'WITHDRAWN','shareVersion'=>'4']);
    $view=$pub->view($d,$w,$e);expect($view['status']==='WITHDRAWN'&&$view['shared']===null&&$view['shareVersion']==='4');
    $ok=true;
} catch(Throwable) {
    fwrite(STDERR,"Published timing lab not confirmed at ".$stage."; inspect isolated database offline, do not retry or deploy\n");
} finally {
    foreach([$second,$db] as $connection)if($connection instanceof PDO&&$connection->inTransaction()){try{if(!$connection->rollBack())$ok=false;}catch(Throwable){$ok=false;}}
    if($held&&$db instanceof PDO){try{$s=$db->prepare('SELECT RELEASE_LOCK(?)');if(!$s->execute([$lock])||(int)$s->fetchColumn()!==1)$ok=false;}catch(Throwable){$ok=false;}}
}
if(!$ok)exit(1);
echo "PUBLISHED_TIMING_LAB_OK; synthetic rows retained; no production approval\n";
