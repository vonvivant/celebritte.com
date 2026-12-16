<?php
declare(strict_types=1);
// Disposable follow-up to restricted guest fixtures; only synthetic mail, no network.
if(PHP_SAPI!=='cli'){http_response_code(404);exit(1);}
ini_set('display_errors','0');ini_set('log_errors','0');ini_set('zend.exception_ignore_args','1');
if($argc!==5||$argv[1]!=='--disposable'){fwrite(STDERR,"Usage: publication-optional-restricted-db-lab.php --disposable FIXTURE WEB_ROOT PRIVATE_CONFIG_DIR\n");exit(2);}
use Celebritte\Infrastructure\{DatabaseConfig,MariaDbLab,PdoSchemaSecurity,PublicationLabBootstrap};
use Celebritte\Publication\{PdoGuestAccess,PdoEventPublication,PdoPublishedEventReader,PdoPublishedTiming,Visibility};
use Celebritte\Event\{PdoEventTiming,PdoGuestInvitationDelivery,GuestInvitationDelivery,PdoInvitationRecipientConsent,PdoInvitationRecipientPolicy,PdoOrganizerMailSuppression,OrganizerMailTransport};
use Celebritte\Studio\StudioProjectValidator;
use Celebritte\Identity\Credentials;
use Celebritte\Security\{RateLimitStore,SessionTransport,OrganizerThrottle,GuestThrottle};
$n=0;$db=null;$held=false;$lock=null;$ok=false;$stage='load';
function expect(bool $ok):void{global $n;if(!$ok)throw new RuntimeException('Optional publication assertion failed');++$n;}
function denied(PDO $pdo,string $sql):void{try{$pdo->exec($sql);}catch(PDOException $e){expect(in_array((int)($e->errorInfo[1]??0),[1044,1142,1143],true));return;}throw new RuntimeException('Unexpected SQL grant');}
function one(PDO $pdo,string $sql,array $args):void{$s=$pdo->prepare($sql);expect($s->execute($args)&&$s->rowCount()===1);}
try{
    $root=dirname(__DIR__);require_once $root.'/src/identity-runtime.php';require_once $root.'/src/organizer-runtime.php';require_once $root.'/src/publication-runtime.php';require_once $root.'/src/Infrastructure/MariaDbLab.php';require_once $root.'/src/Infrastructure/SchemaSecurity.php';require_once $root.'/src/Infrastructure/PdoSchemaSecurity.php';
    $cfg=DatabaseConfig::load($argv[2],$argv[3],$root);MariaDbLab::target($cfg->database);$db=$cfg->connect();$p=[];
    $optional=['public_timing','guest_reader_timing','owner_timing','guest_mail_consent','invitation_consent_reader','invitation_suppression','owner_invitation_mail','owner_guest_grants','owner_drafts','owner_publication'];
    foreach([...$optional,'guest_session','guest_rsvp','guest_inbox','guest_details'] as $role){
        $file=$argv[4].'/'.(in_array($role,$optional,true)?'optional-':'').$role.'.json';
        $c=DatabaseConfig::load($file,$argv[3],$root);expect($c->host===$cfg->host&&$c->port===$cfg->port&&$c->database===$cfg->database);
        $p[$role]=$c->connect();PdoSchemaSecurity::columnRole($p[$role],$role);expect(true);
    }
    expect(count(array_unique(array_map(fn(PDO $c)=>$c->query('SELECT CURRENT_USER()')->fetchColumn(),[$db,...array_values($p)])))===15);
    $lock='cele:'.substr(hash('sha256',$cfg->database),0,58);$q=$db->prepare('SELECT GET_LOCK(?,0)');expect($q->execute([$lock])&&(int)$q->fetchColumn()===1);$held=true;
    $stage='fixture';
    $row=$db->query("SELECT e.workspace_id,e.id,e.owner_user_id,e.policy_version,p.revision_id FROM events e JOIN event_publications p ON p.workspace_id=e.workspace_id AND p.event_id=e.id JOIN event_revisions r ON r.workspace_id=p.workspace_id AND r.event_id=p.event_id AND r.id=p.revision_id WHERE OCTET_LENGTH(r.payload_json)>2 LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    expect(is_array($row));$w=bin2hex($row['workspace_id']);$e=bin2hex($row['id']);$rev=bin2hex($row['revision_id']);$policy=(int)$row['policy_version'];$scope=[$row['workspace_id'],$row['id']];
    $now=(int)$db->query('SELECT UNIX_TIMESTAMP()')->fetchColumn();
    one($db,'INSERT INTO event_drafts(workspace_id,event_id,revision_id,version,updated_at) VALUES(?,?,?,1,?)',[...$scope,$row['revision_id'],$now]);
    one($db,'INSERT INTO profiles(user_id,workspace_id,slug,created_at) VALUES(?,?,?,UTC_TIMESTAMP(6))',[$row['owner_user_id'],$row['workspace_id'],'optional-lab']);
    $owner=Credentials::issueToken();$digest=Credentials::tokenDigest($owner);
    one($db,'INSERT INTO sessions(token_digest,user_id,created_at,expires_at) VALUES(?,?,UTC_TIMESTAMP(6),UTC_TIMESTAMP(6)+INTERVAL 1 HOUR)',[$digest,$row['owner_user_id']]);
    $q=$db->prepare('SELECT id,email_key FROM users WHERE id<>? AND state=? LIMIT 1');expect($q->execute([$row['owner_user_id'],'ACTIVE']));$recipient=$q->fetch(PDO::FETCH_ASSOC);expect(is_array($recipient));
    $recipientDigest=random_bytes(32);one($db,'INSERT INTO sessions(token_digest,user_id,created_at,expires_at) VALUES(?,?,UTC_TIMESTAMP(6),UTC_TIMESTAMP(6)+INTERVAL 1 HOUR)',[$recipientDigest,$recipient['id']]);
    $invitation=random_bytes(16);one($db,'INSERT INTO organizer_invitations(workspace_id,event_id,id,capacity) VALUES(?,?,?,2)',[...$scope,$invitation]);
    $access=new PdoGuestAccess($p['owner_guest_grants'],'lab','sandbox');
    $validator=StudioProjectValidator::fromCatalog();$transport=new SessionTransport(random_bytes(32));$rate=new class implements RateLimitStore{public function consume(array $rules):bool{return true;}};
    $oq=new OrganizerThrottle($rate,random_bytes(32));$gq=new GuestThrottle($rate,random_bytes(32));
    $mail=new class implements OrganizerMailTransport{public int $calls=0;public function send(string $address,string $subject,string $body):string{if(!str_ends_with($address,'@example.invalid')||!str_contains($body,'https://celebritte.com/guest-view-lab/'))throw new RuntimeException('Unexpected synthetic mail');++$this->calls;return 'accepted';}};
    $ownerRouter=PublicationLabBootstrap::assembleOwnerRestricted($p['owner_guest_grants'],$p['owner_drafts'],$p['owner_publication'],$validator,$transport,$oq,'lab',$p['owner_timing'],$p['owner_invitation_mail'],$p['invitation_consent_reader'],$p['invitation_suppression'],$mail);expect(true);
    $guestRouter=PublicationLabBootstrap::assembleGuestRestricted($p['guest_session'],$p['guest_reader_timing'],$p['guest_rsvp'],$p['guest_inbox'],$p['guest_details'],$validator,$transport,$gq,'lab',publishedTiming:true,recipientConsent:$p['guest_mail_consent']);expect(true);
    $stage='timing';
    $fields=['start'=>'2027-06-15T21:30:00Z','end'=>'2027-06-16T01:00:00Z','zone'=>'America/Argentina/Buenos_Aires'];
    expect((new PdoEventTiming($db))->edit($digest,$w,$e,$e,'create',0,$fields)==='CREATED');
    $timing=new PdoPublishedTiming($p['owner_timing'],'lab','sandbox');
    expect($timing->view($recipientDigest,$w,$e)===null&&$timing->view($digest,$w,$e)['status']==='NONE');
    expect($timing->set($digest,$w,$e,$policy,$rev,0,1)===['result'=>'SHARED','shareVersion'=>'1']);
    expect($timing->set($digest,$w,$e,$policy,$rev,0,1)['result']==='CONFLICT');
    $grant=$access->issue($digest,$w,$e,bin2hex($invitation),1200);expect(is_array($grant));
    $stage='mail';
    $consent=new PdoInvitationRecipientConsent($p['guest_mail_consent'],'lab','sandbox');$gate=new PdoInvitationRecipientConsent($p['invitation_consent_reader'],'lab','sandbox');
    // A recipient may already have a withdrawn/obsolete preference from the preceding fixture.
    $v=(int)$consent->view($recipientDigest,$w,$e)['version'];
    expect($consent->set($recipientDigest,$w,$e,$v,true,$grant['token'])==='ENABLED');
    expect($gate->permitsInvitation($w,$e,$recipient['email_key']));
    $delivery=new GuestInvitationDelivery(new PdoGuestInvitationDelivery($p['owner_invitation_mail'],'lab','sandbox'),$mail,new PdoInvitationRecipientPolicy(new PdoOrganizerMailSuppression($p['invitation_suppression'])),$gate);
    expect($delivery->send($digest,$w,$e,$grant['id'],$grant['token'],$recipient['email_key'],'es',true)==='SMTP_ACCEPTED'&&$mail->calls===1);
    expect($delivery->send($digest,$w,$e,$grant['id'],$grant['token'],$recipient['email_key'],'es',true)==='DENIED'&&$mail->calls===1);
    expect($consent->set($recipientDigest,$w,$e,$v+1,false,null)==='WITHDRAWN'&&!$gate->permitsInvitation($w,$e,$recipient['email_key']));
    $grant2=$access->issue($digest,$w,$e,bin2hex($invitation),1200);expect(is_array($grant2));
    expect($delivery->send($digest,$w,$e,$grant2['id'],$grant2['token'],$recipient['email_key'],'es',true)==='SUPPRESSED'&&$mail->calls===1);
    $stage='guest-timing';
    $session=(new PdoGuestAccess($p['guest_session'],'lab','sandbox'))->redeem($w,$e,$grant['token']);expect(is_array($session));
    $reader=new PdoPublishedEventReader($p['guest_reader_timing'],$validator,'lab','sandbox',false,new PdoPublishedTiming($p['guest_reader_timing'],'lab','sandbox'));
    expect($reader->read($w,$e)===null&&$reader->read($w,$e,$session['session'])['mainTiming']['start']===$fields['start']);
    expect(!array_key_exists('mainTiming',$reader->read($w,$e,$session['session'],true)));
    $stage='public-timing';$pub=new PdoEventPublication($p['owner_publication'],$validator,'lab','sandbox');
    expect($pub->publish($digest,$w,$e,$rev,1,$policy,Visibility::Public)['result']==='PUBLISHED');++$policy;
    expect($timing->view($digest,$w,$e)['status']==='STALE');
    expect($timing->set($digest,$w,$e,$policy,$rev,1,1)['result']==='SHARED');
    $public=new PdoPublishedEventReader($p['public_timing'],$validator,'lab','sandbox',false,new PdoPublishedTiming($p['public_timing'],'lab','sandbox'));
    expect($public->readPublicBySlug('optional-lab','lab')['mainTiming']['start']===$fields['start']);
    $publicRouter=PublicationLabBootstrap::assemblePublic(fn()=>$p['public_timing'],$validator,$gq,'lab',publishedTiming:true);
    $stream=fopen('php://temp','r+b');try{$response=$publicRouter->route(['HTTPS'=>'on','HTTP_HOST'=>'celebritte.com','REQUEST_URI'=>'/public-event-lab/optional-lab/lab/calendar.ics','REQUEST_METHOD'=>'GET','REMOTE_ADDR'=>'192.0.2.1','CONTENT_LENGTH'=>'0'],$stream);}finally{fclose($stream);}
    expect($response->status===200&&str_contains($response->body(),'DTSTART:20270615T213000Z'));
    expect($timing->set($digest,$w,$e,$policy,$rev,2,null)['result']==='WITHDRAWN');
    expect(!array_key_exists('mainTiming',$public->readPublicBySlug('optional-lab','lab')));
    expect($pub->publish($digest,$w,$e,$rev,1,$policy,Visibility::InviteOnly)['result']==='PUBLISHED');
    $stage='denials';
    foreach([$p['public_timing'],$p['guest_reader_timing']] as $pdo){denied($pdo,'UPDATE event_published_timing SET version=version WHERE 1=0');denied($pdo,'SELECT actor_id FROM organizer_event_timing_revisions LIMIT 0');}
    denied($p['owner_timing'],'UPDATE organizer_event_timing_revisions SET starts_at=starts_at WHERE 1=0');
    denied($p['guest_mail_consent'],'UPDATE event_guest_grants SET revoked_at=revoked_at WHERE 1=0');
    denied($p['invitation_consent_reader'],'UPDATE guest_invitation_recipient_consent SET enabled=0 WHERE 1=0');
    denied($p['invitation_suppression'],'UPDATE organizer_mail_suppression SET blocked=0 WHERE 1=0');
    denied($p['owner_invitation_mail'],'DELETE FROM guest_invitation_mail_attempts WHERE 1=0');
    denied($p['owner_invitation_mail'],'UPDATE event_guest_grants SET redeemed_at=redeemed_at WHERE 1=0');
    foreach($p as $pdo)expect(!$pdo->inTransaction());
    $ok=true;
}catch(Throwable){fwrite(STDERR,"Optional publication restricted lab not confirmed at ".$stage."; assertion ".($n+1)."; discard isolated schema\n");}
finally{if($held&&$db instanceof PDO){try{$q=$db->prepare('SELECT RELEASE_LOCK(?)');if(!$q->execute([$lock])||(int)$q->fetchColumn()!==1)$ok=false;}catch(Throwable){$ok=false;}}}
if(!$ok)exit(1);
echo "PUBLICATION_OPTIONAL_RESTRICTED_DB_LAB_OK; $n assertions; synthetic transport, no production approval\n";
