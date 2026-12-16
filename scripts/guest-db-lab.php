<?php
declare(strict_types=1);

// MUTATING disposable exercise. Never run on a shared/production database. Synthetic rows retained.
if (PHP_SAPI!=='cli') { http_response_code(404); exit(1); }
ini_set('display_errors','0'); ini_set('log_errors','0'); ini_set('zend.exception_ignore_args','1');
if ($argc!==4 || ($argv[1]??'')!=='--disposable') {
    fwrite(STDERR,"Usage: guest-db-lab.php --disposable DB_CONFIG WEB_ROOT\n"); exit(2);
}
use Celebritte\Infrastructure\{DatabaseConfig,MariaDbLab,MigrationPlan,PdoSchemaTopology,PdoSchemaColumns,PdoSchemaIntegrity,PdoSchemaSecurity};
use Celebritte\Event\{PdoGuestRsvp,PdoGuestInbox,PdoGuestDetails,PdoGuestInvitationDelivery,PdoInvitationRecipientConsent};
use Celebritte\Publication\{PdoGuestAccess,PdoPublicationSnapshot};
use Celebritte\Identity\Credentials;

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
        ['005_billing_checkout.sql','43767aa8be1f28737f2a70ad23579588a7bea992',['billing_price_versions','billing_price_addons','billing_coupons','billing_orders']],
        ['006_billing_reconciliation.sql','5513058308627beeefcd34df20ba5033a29e1c7e',['billing_payment_bindings','billing_payment_ledger','billing_entitlements']],
        ['007_free_publication.sql','3278efcacc0a6cf970e58e970f62bd4bba27dc4b',['billing_free_policies','billing_free_grants']],
        ['008_event_revisions.sql','f37a3571cfad63bc6b846a2ee0d037dc5f920bcb',['event_revisions','event_publications','event_drafts']],
        ['009_guest_access.sql','2fe7ec8739f337228c23bd05c4e8b8d53ec84c44',['event_guest_grants']],
        ['010_guest_inbox_receipts.sql','614f06c8484b09fb85c8bd281a21d78a9f0bf75b',['guest_inbox_receipts']],
        ['018_event_timing.sql','a9449c2bde58e980948f901bd4a43acdb8880b4d',['organizer_event_timing_revisions']],
        ['024_organizer_mail_suppression.sql','e05b90bbaba9a6302c144fa9a8a830902966b84c',['organizer_mail_suppression']],
        ['027_published_event_timing.sql','48ce5e63422269ce3c41818f01f0ad345547e021',['event_published_timing']],
        ['026_guest_invitation_mail.sql','c4e49aebccf21ceb0f1bd10ca4036efd9c38e3aa',['guest_invitation_mail_attempts']],
        ['028_guest_invitation_recipient_consent.sql','7bd82981147aeec4cb649bd44d7179ececb3845a',['guest_invitation_recipient_consent']],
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
        writeRow($db,"INSERT INTO events (id,workspace_id,owner_user_id,slug,title,lifecycle,visibility,created_at) VALUES (?,?,?,'lab','Evento sintético','PUBLISHED','INVITE_ONLY',UTC_TIMESTAMP(6))",[$e,$w,$u]);
        writeRow($db,'INSERT INTO sessions (token_digest,user_id,created_at,expires_at) VALUES (?,?,UTC_TIMESTAMP(6),UTC_TIMESTAMP(6)+INTERVAL 1 HOUR)',[$digest,$u]);
        // Snapshot fixture only; does not exercise the Studio payload validator or payment reconciliation.
        $payload='{}';$hash=hash('sha256',$payload,true);
        writeRow($db,'INSERT INTO event_revisions (id,workspace_id,event_id,author_user_id,schema_version,payload_json,payload_hash,created_at) VALUES (?,?,?,?,1,?,?,?)',[$revision,$w,$e,$u,$payload,$hash,$now]);
        writeRow($db,'INSERT INTO event_publications (workspace_id,event_id,revision_id,published_at) VALUES (?,?,?,?)',[$w,$e,$revision,$now]);
        writeRow($db,"INSERT INTO billing_orders (id,workspace_id,event_id,owner_user_id,request_key,request_hash,price_version_id,merchant,environment,currency,total_minor,quote_json,quote_hash,state,created_at,quote_expires_at) VALUES (?,?,?,?,?,?,?,'lab','sandbox','ARS',100,?,?,'APPROVED',?,?)",[$order,$w,$e,$u,random_bytes(16),$hash,$price,$payload,$hash,$now,$now+1800]);
        writeRow($db,"INSERT INTO billing_payment_bindings (order_id,merchant,environment,payment_id,observed_at,observed_status,refunded_minor) VALUES (?,'lab','sandbox',?,?,'approved',0)",[$order,'synthetic-'.bin2hex($order),$now]);
        writeRow($db,'INSERT INTO billing_entitlements (order_id,workspace_id,event_id,granted_at,expires_at) VALUES (?,?,?,?,?)',[$order,$w,$e,$now,$now+3600]);
        $accounts[$name]=['digest'=>$digest,'w'=>bin2hex($w),'e'=>bin2hex($e),'revision'=>bin2hex($revision),'order'=>$order,'user'=>bin2hex($u),'email'=>'lab-'.bin2hex($u).'@example.invalid'];
    }
    $stage='second-connection';$second=$config->connect();
    expect($second->query('SELECT DATABASE()')->fetchColumn()===$config->database&&$second->query('SELECT CONNECTION_ID()')->fetchColumn()!==$db->query('SELECT CONNECTION_ID()')->fetchColumn());
    PdoSchemaSecurity::objects($second);
    $a=$accounts['a'];$b=$accounts['b'];$w=$a['w'];$e=$a['e'];$d=$a['digest'];
    $scope=[hex2bin($w),hex2bin($e)];
    $stage='guest-fixtures';
    $families=[];
    foreach($accounts as $name=>$account){
        $sc=[hex2bin($account['w']),hex2bin($account['e'])];$i=random_bytes(16);$families[$name]=bin2hex($i);
        writeRow($db,'INSERT INTO organizer_settings (workspace_id,event_id,share_wishes) VALUES (?,?,1)',$sc);
        writeRow($db,'INSERT INTO organizer_invitations (workspace_id,event_id,id,capacity) VALUES (?,?,?,3)',[...$sc,$i]);
    }
    foreach(['private'=>'Secret agenda','guests'=>'Guest agenda'] as $visibility=>$title){
        writeRow($db,'INSERT INTO organizer_schedule (workspace_id,event_id,id,title,starts_at,ends_at,visibility) VALUES (?,?,?,?,?,?,?)',[...$scope,random_bytes(16),$title,'2027-06-15 17:00:00','2027-06-15 18:00:00',$visibility]);
        writeRow($db,'INSERT INTO organizer_wishlist (workspace_id,event_id,id,title,description,quantity,priority,visibility) VALUES (?,?,?,?,?,1,1,?)',[...$scope,random_bytes(16),$title,'Synthetic gift',$visibility]);
    }
    $ga=new PdoGuestAccess($db,'lab','sandbox');$ga2=new PdoGuestAccess($second,'lab','sandbox');
    $consent=new PdoInvitationRecipientConsent($db,'lab','sandbox');$consent2=new PdoInvitationRecipientConsent($second,'lab','sandbox');
    $mail=new PdoGuestInvitationDelivery($db,'lab','sandbox');$mail2=new PdoGuestInvitationDelivery($second,'lab','sandbox');
    $rsvp=new PdoGuestRsvp($db,'lab','sandbox');$rsvp2=new PdoGuestRsvp($second,'lab','sandbox');
    $inbox=new PdoGuestInbox($db,'lab','sandbox');$inbox2=new PdoGuestInbox($second,'lab','sandbox');
    $details=new PdoGuestDetails($second,'lab','sandbox');
    $stage='issue';
    expect($ga->issue($b['digest'],$w,$e,$families['a'],3600)===null);
    expect($ga->issue($d,$w,$e,$families['b'],3600)===null&&$ga->issue($d,$w,$e,null,3600)===null);
    $g=$ga->issue($d,$w,$e,$families['a'],7200);expect(is_array($g)&&$g['expiresAt']<=$now+3600);
    expect($ga2->listGrants($b['digest'],$w,$e)===null);
    $inv=$ga2->listGrants($d,$w,$e);
    expect(count($inv['grants'])===1&&$inv['grants'][0]['status']==='PENDING'&&!array_key_exists('token',$inv['grants'][0]));
    expect($details->read($w,$e,null)===null&&$inbox->read($w,$e,null)===null);
    $stage='recipient-consent';
    expect($consent2->view($b['digest'],$w,$e)===['version'=>'0','enabled'=>false,'expiresAt'=>null]);
    expect(!$consent->permitsInvitation($w,$e,$b['email']));
    expect($consent2->set($b['digest'],$b['w'],$b['e'],0,true,$g['token'])==='DENIED');
    expect($consent2->set($b['digest'],$w,$e,0,true,$g['token'])==='ENABLED');
    expect($consent->permitsInvitation($w,$e,$b['email'])&&!$consent->permitsInvitation($w,$e,$a['email']));
    expect($consent2->set($b['digest'],$w,$e,0,true,$g['token'])==='CONFLICT');
    expect($consent2->view($b['digest'],$w,$e)['enabled']);
    $stage='mail-reservation';
    // Store-only reservation and outcome simulation; no transport and no mail is sent.
    $digest=Credentials::tokenDigest($g['token']);
    expect($mail2->reserve($b['digest'],$w,$e,$g['id'],$digest)===null);
    $claim=$mail->reserve($d,$w,$e,$g['id'],$digest);expect(is_string($claim));
    expect($mail2->reserve($d,$w,$e,$g['id'],$digest)===null&&$mail2->eligible($d,$w,$e,$g['id'],$digest,$claim));
    expect($mail2->complete($w,$e,$g['id'],$claim,'UNCERTAIN')&&!$mail->complete($w,$e,$g['id'],$claim,'SMTP_ACCEPTED'));
    expect($consent2->set($b['digest'],$w,$e,1,false,null)==='WITHDRAWN');
    expect(!$consent->permitsInvitation($w,$e,$b['email']));
    $stage='redeem';
    expect($ga2->redeem($b['w'],$b['e'],$g['token'])===null);
    $session=$ga->redeem($w,$e,$g['token']);expect(is_array($session)&&$session['session']!==$g['token']&&$session['expiresAt']<=$g['expiresAt']);
    expect($ga2->redeem($w,$e,$g['token'])===null);
    expect($consent2->set($b['digest'],$w,$e,2,true,$g['token'])==='DENIED');
    $token=$session['session'];
    expect($ga2->listGrants($d,$w,$e)['grants'][0]['status']==='REDEEMED');
    $stage='details';
    $visible=$details->read($w,$e,$token);expect(count($visible['schedule'])===1&&$visible['schedule'][0]['title']==='Guest agenda'&&count($visible['wishlist'])===1&&$visible['wishlist'][0]['title']==='Guest agenda');
    expect(!array_key_exists('id',$visible['schedule'][0])&&!array_key_exists('id',$visible['wishlist'][0]));
    $ics=$details->calendar($w,$e,$token);expect(is_string($ics)&&str_contains($ics,'Guest agenda')&&!str_contains($ics,'Secret agenda'));
    expect($details->read($b['w'],$b['e'],$token)===null);
    $stage='rsvp';
    expect($rsvp2->read($w,$e,$token)===['capacity'=>3,'confirmed'=>0,'status'=>'pending','version'=>'1']);
    expect($rsvp->update($w,$e,$token,1,'confirmed',4)===['result'=>'INVALID_CAPACITY']);
    expect($rsvp->update($w,$e,$token,1,'confirmed',2)===['result'=>'UPDATED']);
    expect($rsvp2->update($w,$e,$token,1,'declined',0)===['result'=>'CONFLICT']);
    expect($rsvp2->update($w,$e,$token,2,'confirmed',2)===['result'=>'UNCHANGED']);
    expect($rsvp2->read($w,$e,$token)===['capacity'=>3,'confirmed'=>2,'status'=>'confirmed','version'=>'2']);
    $stage='inbox';$request=bin2hex(random_bytes(16));
    expect($inbox->submit($w,$e,$token,$request,'wish','Synthetic guest wish')===['result'=>'SUBMITTED']);
    expect($inbox2->submit($w,$e,$token,$request,'wish','Synthetic guest wish')===['result'=>'ALREADY_SUBMITTED']);
    expect($inbox2->submit($w,$e,$token,$request,'wish','Changed wish')===['result'=>'CONFLICT']);
    expect($inbox->submit($w,$e,$token,bin2hex(random_bytes(16)),'message','Private message')===['result'=>'SUBMITTED']);
    expect($inbox2->read($w,$e,$token)['wishes']===[]);
    $s=$db->prepare("UPDATE organizer_inbox SET moderation='approved' WHERE workspace_id=? AND event_id=?");
    expect($s->execute($scope)&&$s->rowCount()===2);
    $wishes=$inbox2->read($w,$e,$token);expect($wishes['canSend']&&count($wishes['wishes'])===1&&$wishes['wishes'][0]['body']==='Synthetic guest wish');
    expect((int)$db->query('SELECT COUNT(*) FROM organizer_outbox')->fetchColumn()===3);
    $stage='revocation';
    expect(!$ga2->revoke($b['digest'],$w,$e,$g['id']));
    $ga2->leave($w,$e,$token);$ga2->leave($w,$e,$token);
    expect($rsvp->read($w,$e,$token)===null&&$details->read($w,$e,$token)===null&&$inbox->read($w,$e,$token)===null);
    expect(!$ga->revoke($d,$w,$e,$g['id']));
    $stage='policy-fence';
    $g2=$ga->issue($d,$w,$e,$families['a'],1800);expect(is_array($g2));
    expect($consent2->set($b['digest'],$w,$e,2,true,$g2['token'])==='ENABLED');
    $session2=$ga2->redeem($w,$e,$g2['token']);expect(is_array($session2));
    writeRow($db,"UPDATE events SET policy_version=policy_version+1 WHERE workspace_id=? AND id=?",$scope);
    expect(!$consent->permitsInvitation($w,$e,$b['email'])&&$details->read($w,$e,$session2['session'])===null);
    expect($consent2->set($b['digest'],$w,$e,3,false,null)==='WITHDRAWN');
    $g3=$ga->issue($d,$w,$e,$families['a'],1800);expect(is_array($g3));$claim3=$mail->reserve($d,$w,$e,$g3['id'],Credentials::tokenDigest($g3['token']));expect(is_string($claim3));
    $history=$mail2->history($d,$w,$e);expect(count($history)===2);
    $reserved=array_values(array_filter($history,fn($row)=>$row['id']===$g3['id']))[0]['reservedAt'];
    expect($mail2->markUncertain($d,$w,$e,$g3['id'],$reserved)==='CONFLICT');
    writeRow($db,"UPDATE guest_invitation_mail_attempts SET reserved_at=UNIX_TIMESTAMP()-901 WHERE workspace_id=? AND event_id=? AND grant_id=?",[...$scope,hex2bin($g3['id'])]);
    $history=$mail2->history($d,$w,$e);$reserved=array_values(array_filter($history,fn($row)=>$row['id']===$g3['id']))[0]['reservedAt'];
    expect($mail2->markUncertain($d,$w,$e,$g3['id'],$reserved)==='UNCERTAIN');
    expect($mail->markUncertain($d,$w,$e,$g3['id'],$reserved)==='UNCHANGED');
    expect($mail->reserve($d,$w,$e,$g3['id'],Credentials::tokenDigest($g3['token']))===null);
    $stage='concurrent-guest';require_once __DIR__.'/guest-race-fixture.php';
    $raceGrant=$ga->issue($d,$w,$e,$families['a'],1800);expect(is_array($raceGrant));
    $race=['w'=>$w,'e'=>$e,'token'=>$raceGrant['token'],'op'=>'redeem'];
    expect(raceGuest($db,$argv[2],$argv[3],$race,$race)===['DENIED','REDEEMED']);
    expect($ga2->redeem($w,$e,$raceGrant['token'])===null);
    $raceSession=$ga->redeem($w,$e,$g3['token']);expect(is_array($raceSession));
    $race=['w'=>$w,'e'=>$e,'token'=>$raceSession['session'],'op'=>'rsvp','version'=>2,'confirmed'=>1];
    expect(raceGuest($db,$argv[2],$argv[3],$race,array_replace($race,['confirmed'=>3]))===['CONFLICT','UPDATED']);
    $final=$rsvp->read($w,$e,$raceSession['session']);expect($final['version']==='3'&&in_array($final['confirmed'],[1,3],true));
    $race=['w'=>$w,'e'=>$e,'token'=>$raceSession['session'],'op'=>'inbox','request'=>bin2hex(random_bytes(16))];
    expect(raceGuest($db,$argv[2],$argv[3],$race,$race)===['ALREADY_SUBMITTED','SUBMITTED']);
    expect((int)$db->query('SELECT COUNT(*) FROM organizer_outbox')->fetchColumn()===5);
    $stage='cascade';writeRow($db,'DELETE FROM organizer_invitations WHERE workspace_id=? AND event_id=? AND id=?',[...$scope,hex2bin($families['a'])]);
    expect((int)$db->query('SELECT COUNT(*) FROM event_guest_grants')->fetchColumn()===0);
    expect((int)$db->query('SELECT COUNT(*) FROM guest_inbox_receipts')->fetchColumn()===0);
    expect((int)$db->query('SELECT COUNT(*) FROM guest_invitation_mail_attempts')->fetchColumn()===2);
    expect((int)$db->query('SELECT COUNT(*) FROM organizer_inbox')->fetchColumn()===3);
    $ok=true;
} catch(Throwable) {fwrite(STDERR,"Guest DB lab not confirmed at ".$stage."; discard isolated schema; no mail or deploy\n");}
finally {
    foreach([$second,$db] as $connection)if($connection instanceof PDO&&$connection->inTransaction()){try{if(!$connection->rollBack())$ok=false;}catch(Throwable){$ok=false;}}
    if($held&&$db instanceof PDO){try{$stmt=$db->prepare('SELECT RELEASE_LOCK(?)');if(!$stmt->execute([$lock])||(int)$stmt->fetchColumn()!==1)$ok=false;}catch(Throwable){$ok=false;}}
}
if(!$ok)exit(1);
echo "GUEST_DB_LAB_OK; $n assertions; no SMTP performed; no production approval\n";
