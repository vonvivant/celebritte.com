<?php
declare(strict_types=1);

// Disposable follow-up fixture. Owner and guest credentials are never shared.
if(PHP_SAPI!=='cli'){http_response_code(404);exit(1);}
ini_set('display_errors','0');ini_set('log_errors','0');ini_set('zend.exception_ignore_args','1');
if($argc!==9||$argv[1]!=='--disposable'){fwrite(STDERR,"Usage: guest-restricted-db-lab.php --disposable FIXTURE SESSION READER RSVP INBOX DETAILS WEB_ROOT\n");exit(2);}
use Celebritte\Infrastructure\{DatabaseConfig,MariaDbLab,PdoSchemaSecurity,PublicationLabBootstrap};
use Celebritte\Security\{SessionTransport,GuestThrottle,RateLimitStore};
use Celebritte\Publication\{PdoGuestAccess,PdoPublishedEventReader};
use Celebritte\Event\{PdoGuestRsvp,PdoGuestInbox,PdoGuestDetails};
use Celebritte\Studio\StudioProjectValidator;
use Celebritte\Http\PublicationLabEntry;
$n=0;
function expect(bool $ok):void{global $n;if(!$ok)throw new RuntimeException('Lab assertion failed');++$n;}
function denied(PDO $db,string $sql):void{
    try{$db->query($sql);}catch(PDOException $e){expect(in_array((int)($e->errorInfo[1]??0),[1044,1142,1143],true));return;}
    throw new RuntimeException('Unexpected guest privilege');
}
function one(PDO $db,string $sql,array $args):void{$s=$db->prepare($sql);expect($s->execute($args)&&$s->rowCount()===1);}
$db=null;$held=false;$lock=null;$ok=false;$stage='load';
try{
    $root=dirname(__DIR__);require_once $root.'/src/identity-runtime.php';require_once $root.'/src/publication-runtime.php';require_once $root.'/src/organizer-runtime.php';
    foreach(['MariaDbLab','SchemaSecurity','PdoSchemaSecurity'] as $class)require_once $root.'/src/Infrastructure/'.$class.'.php';
    $config=DatabaseConfig::load($argv[2],$argv[8],$root);MariaDbLab::target($config->database);$db=$config->connect();
    $roles=['guest_session','guest_reader','guest_rsvp','guest_inbox','guest_details'];$connections=[];$principals=[$db->query('SELECT CURRENT_USER()')->fetchColumn()];
    foreach($roles as $i=>$role){
        $c=DatabaseConfig::load($argv[3+$i],$argv[8],$root);expect($c->database===$config->database);$pdo=$c->connect();
        expect($pdo->query('SELECT DATABASE()')->fetchColumn()===$config->database);PdoSchemaSecurity::columnRole($pdo,$role);expect(true);
        $principals[]=$pdo->query('SELECT CURRENT_USER()')->fetchColumn();$connections[]=$pdo;
    }
    expect(count(array_unique($principals))===6);[$session,$reader,$rsvp,$inbox,$details]=$connections;
    $lock='cele:'.substr(hash('sha256',$config->database),0,58);$s=$db->prepare('SELECT GET_LOCK(?,0)');expect($s->execute([$lock])&&(int)$s->fetchColumn()===1);$held=true;
    $stage='fixture';$raw=stream_get_contents(STDIN,2097153);expect(is_string($raw)&&strlen($raw)<=2097152);
    $projects=json_decode($raw,false,32,JSON_THROW_ON_ERROR);expect(is_array($projects)&&count($projects)===50);
    $project=$projects[0];$project->title='Restricted guest fixture';$validator=StudioProjectValidator::fromCatalog();
    $canonical=$validator->validate(json_encode($project,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES),true);
    $rows=$db->query("SELECT e.workspace_id,e.id,e.owner_user_id,s.token_digest FROM events e JOIN sessions s ON s.user_id=e.owner_user_id ORDER BY e.id")->fetchAll(PDO::FETCH_ASSOC);expect(count($rows)===2);
    $a=$rows[0];$b=$rows[1];$scope=[$a['workspace_id'],$a['id']];$w=bin2hex($scope[0]);$e=bin2hex($scope[1]);$bw=bin2hex($b['workspace_id']);$be=bin2hex($b['id']);
    $now=(int)$db->query('SELECT UNIX_TIMESTAMP()')->fetchColumn();$revision=random_bytes(16);$invitation=random_bytes(16);
    one($db,'INSERT INTO event_revisions (id,workspace_id,event_id,author_user_id,schema_version,payload_json,payload_hash,created_at) VALUES (?,?,?,?,1,?,?,?)',[$revision,...$scope,$a['owner_user_id'],$canonical,hash('sha256',$canonical,true),$now]);
    one($db,'UPDATE event_publications SET revision_id=? WHERE workspace_id=? AND event_id=?',[$revision,...$scope]);
    one($db,'INSERT INTO organizer_invitations (workspace_id,event_id,id,capacity) VALUES (?,?,?,3)',[...$scope,$invitation]);
    $grant=(new PdoGuestAccess($db,'lab','sandbox'))->issue($a['token_digest'],$w,$e,bin2hex($invitation),1200);expect(is_array($grant));
    $stage='session';$access=new PdoGuestAccess($session,'lab','sandbox');expect($access->redeem($bw,$be,$grant['token'])===null);
    $redeemed=$access->redeem($w,$e,$grant['token']);expect(is_array($redeemed)&&$access->redeem($w,$e,$grant['token'])===null);$token=$redeemed['session'];
    $stage='reader';$view=new PdoPublishedEventReader($reader,$validator,'lab','sandbox');
    expect($view->read($w,$e)===null&&$view->read($bw,$be,$token)===null);
    expect($view->read($w,$e,$token)['project']['title']==='Restricted guest fixture');
    expect($view->read($w,$e,$token,true)['revisionId']===bin2hex($revision));
    $stage='rsvp';$r=new PdoGuestRsvp($rsvp,'lab','sandbox');
    expect($r->read($w,$e,$token)['version']==='1'&&$r->read($bw,$be,$token)===null);
    expect($r->update($w,$e,$token,1,'confirmed',2)===['result'=>'UPDATED']);
    expect($r->update($w,$e,$token,1,'confirmed',1)===['result'=>'CONFLICT']);
    expect($r->read($w,$e,$token)['confirmed']===2);
    $stage='inbox';$i=new PdoGuestInbox($inbox,'lab','sandbox');$request=bin2hex(random_bytes(16));
    expect($i->submit($w,$e,$token,$request,'wish','Restricted wish')===['result'=>'SUBMITTED']);
    expect($i->submit($w,$e,$token,$request,'wish','Restricted wish')===['result'=>'ALREADY_SUBMITTED']);
    expect($i->submit($w,$e,$token,$request,'wish','Changed wish')===['result'=>'CONFLICT']);
    expect($i->read($bw,$be,$token)===null);
    $stage='details';$d=new PdoGuestDetails($details,'lab','sandbox');
    one($db,'INSERT INTO organizer_schedule (workspace_id,event_id,id,title,starts_at,ends_at,visibility) VALUES (?,?,?,?,?,?,?)',[...$scope,random_bytes(16),'Restricted agenda','2027-06-15 17:00:00','2027-06-15 18:00:00','guests']);
    one($db,'INSERT INTO organizer_schedule (workspace_id,event_id,id,title,starts_at,ends_at,visibility) VALUES (?,?,?,?,?,?,?)',[...$scope,random_bytes(16),'Never disclose','2027-06-15 17:00:00','2027-06-15 18:00:00','private']);
    $visible=$d->read($w,$e,$token);expect(is_array($visible)&&!str_contains(json_encode($visible,JSON_THROW_ON_ERROR),'Never disclose'));
    $ics=$d->calendar($w,$e,$token);expect(is_string($ics)&&str_contains($ics,'Restricted agenda')&&!str_contains($ics,'Never disclose'));
    expect($d->read($bw,$be,$token)===null);
    $stage='mount';$quota=new GuestThrottle(new class implements RateLimitStore{public function consume(array $rules):bool{return true;}},random_bytes(32));
    $transport=new SessionTransport(random_bytes(32));$ownerCalls=0;$guestCalls=0;
    $factory=function()use(&$ownerCalls){++$ownerCalls;throw new RuntimeException('Owner factory forbidden');};
    $guestFactory=function()use(&$guestCalls,$session,$reader,$rsvp,$inbox,$details,$validator,$transport,$quota){++$guestCalls;return PublicationLabBootstrap::assembleGuestRestricted($session,$reader,$rsvp,$inbox,$details,$validator,$transport,$quota,'lab');};
    $request=static function($guest)use($factory,$w,$e){$stream=fopen('php://temp','r+b');try{return PublicationLabEntry::dispatch(true,['HTTPS'=>'on','HTTP_HOST'=>'celebritte.com','REQUEST_URI'=>'/guest-event-lab/'.$w.'/'.$e,'REQUEST_METHOD'=>'GET','REMOTE_ADDR'=>'192.0.2.1','CONTENT_LENGTH'=>'0'],$stream,time(),$factory,guestFactory:$guest);}finally{fclose($stream);}};
    expect($request($guestFactory)->status===404&&$guestCalls===1&&$ownerCalls===0);
    expect($request(fn()=>null)->status===503&&$ownerCalls===0);
    $stage='denials';foreach($connections as $pdo){denied($pdo,'SELECT password_hash FROM users LIMIT 0');denied($pdo,'SELECT token_digest FROM sessions LIMIT 0');denied($pdo,'DELETE FROM events WHERE 1=0');}
    denied($session,'INSERT INTO event_guest_grants (id) VALUES (NULL)');
    denied($reader,'UPDATE event_guest_grants SET revoked_at=revoked_at WHERE 1=0');
    denied($rsvp,'UPDATE organizer_invitations SET capacity=capacity WHERE 1=0');
    denied($inbox,'UPDATE organizer_inbox SET moderation=moderation WHERE 1=0');
    denied($details,'SELECT payload_json FROM event_revisions LIMIT 0');
    $access->leave($w,$e,$token);expect($view->read($w,$e,$token)===null&&$r->read($w,$e,$token)===null&&$i->read($w,$e,$token)===null&&$d->read($w,$e,$token)===null);
    $ok=true;
}catch(Throwable){fwrite(STDERR,"Guest restricted DB lab not confirmed at ".$stage."; assertion ".($n+1)."; discard isolated schema\n");}
finally{if($held&&$db instanceof PDO){try{$s=$db->prepare('SELECT RELEASE_LOCK(?)');if(!$s->execute([$lock])||(int)$s->fetchColumn()!==1)$ok=false;}catch(Throwable){$ok=false;}}}
if(!$ok)exit(1);
echo "GUEST_RESTRICTED_DB_LAB_OK; $n assertions; no SMTP or production approval\n";
