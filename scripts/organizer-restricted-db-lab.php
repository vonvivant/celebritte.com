<?php
declare(strict_types=1);

// Follow-up to isolated organizer and worker labs; no network, provider or real data.
if(PHP_SAPI!=='cli'){http_response_code(404);exit(1);}
ini_set('display_errors','0');ini_set('log_errors','0');ini_set('zend.exception_ignore_args','1');
if($argc!==8||$argv[1]!=='--disposable'){fwrite(STDERR,"Usage: organizer-restricted-db-lab.php --disposable FIXTURE READER RSVP CONTENT EVENTS WEB_ROOT\n");exit(2);}
use Celebritte\Infrastructure\{DatabaseConfig,MariaDbLab,PdoSchemaSecurity,OrganizerBootstrap};
use Celebritte\Event\{PdoOrganizerReadStore,PdoOrganizerRsvpWriter,PdoOrganizerContentWriter,PdoOrganizerBackend,PdoOwnerEvents};
use Celebritte\Identity\Credentials;
use Celebritte\Security\{SessionTransport,OrganizerThrottle,RateLimitStore};
$n=0;$stage='load';$db=null;$held=false;$lock=null;$ok=false;
function expect(bool $ok):void{global $n;if(!$ok)throw new RuntimeException('Organizer restricted assertion failed');++$n;}
function denied(PDO $pdo,string $sql):void{
    try{$pdo->exec($sql);}catch(PDOException $e){expect(in_array((int)($e->errorInfo[1]??0),[1044,1142,1143],true));return;}
    throw new RuntimeException('Unexpected SQL grant');
}
try{
    $root=dirname(__DIR__);require_once $root.'/src/organizer-runtime.php';
    foreach(['MariaDbLab','SchemaSecurity','PdoSchemaSecurity'] as $class)require_once $root.'/src/Infrastructure/'.$class.'.php';
    $fixture=DatabaseConfig::load($argv[2],$argv[7],$root);MariaDbLab::target($fixture->database);
    $db=$fixture->connect();$p=[];
    foreach(['organizer_read_67'=>3,'organizer_rsvp'=>4,'organizer_content_3'=>5,'owner_events'=>6] as $role=>$index){
        $cfg=DatabaseConfig::load($argv[$index],$argv[7],$root);
        expect($cfg->host===$fixture->host&&$cfg->port===$fixture->port&&$cfg->database===$fixture->database);
        $p[$role]=$cfg->connect();expect($p[$role]->query('SELECT DATABASE()')->fetchColumn()===$fixture->database);
        PdoSchemaSecurity::columnRole($p[$role],$role);expect(true);
    }
    $principals=array_map(fn(PDO $pdo)=>$pdo->query('SELECT CURRENT_USER()')->fetchColumn(),[$db,...array_values($p)]);
    expect(count(array_unique($principals))===5);
    [$reader,$rsvp,$content,$events]=array_values($p);
    $lock='cele:'.substr(hash('sha256',$fixture->database),0,58);$q=$db->prepare('SELECT GET_LOCK(?,0)');expect($q->execute([$lock])&&(int)$q->fetchColumn()===1);$held=true;
    $stage='fixture';
    $row=$db->query("SELECT m.workspace_id,u.id FROM memberships m JOIN users u ON u.id=m.user_id JOIN sessions s ON s.user_id=u.id WHERE s.revoked_at IS NULL AND s.expires_at>UTC_TIMESTAMP(6) AND m.role='OWNER' AND m.state='ACTIVE' AND u.state='ACTIVE' LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    expect(is_array($row));
    $w=bin2hex($row['workspace_id']);$token=Credentials::issueToken();$digest=Credentials::tokenDigest($token);
    $q=$db->prepare('INSERT INTO sessions(token_digest,user_id,created_at,expires_at) VALUES(?,?,UTC_TIMESTAMP(6),UTC_TIMESTAMP(6)+INTERVAL 1 HOUR)');
    expect($q->execute([$digest,$row['id']])&&$q->rowCount()===1);
    $other=$db->query('SELECT token_digest FROM sessions WHERE revoked_at IS NOT NULL LIMIT 1')->fetchColumn();
    expect(is_string($other)&&strlen($other)===32);
    $stage='assembly';
    $transport=new SessionTransport(random_bytes(32));
    $quota=new OrganizerThrottle(new class implements RateLimitStore{public function consume(array $rules):bool{return count($rules)===3;}},random_bytes(32));
    $router=OrganizerBootstrap::assembleRestricted($reader,$rsvp,$content,$transport,$quota,$events,true,true,false,false,false,false,false,true);
    $rejected=false;try{OrganizerBootstrap::assembleRestricted($db,$rsvp,$content,$transport,$quota,$events,true,true,false,false,false,false,false,true);}catch(RuntimeException){$rejected=true;}expect($rejected);
    $backend=new PdoOrganizerBackend(new PdoOrganizerReadStore($reader,true,true,false,false,false,false,true),new PdoOrganizerRsvpWriter($rsvp),new PdoOrganizerContentWriter($content,true,true));
    $eventApi=new PdoOwnerEvents($events);
    $stage='event';
    $created=$eventApi->createEvent($digest,$w,'restricted-lab','Restricted organizer');
    expect($created['result']==='CREATED');$e=$created['id'];
    expect($eventApi->createEvent($digest,$w,'restricted-lab','Duplicate')['result']==='CONFLICT');
    expect(count($eventApi->listEvents($digest,$w))>=2&&$eventApi->listEvents($other,$w)===null);
    $stage='content';
    $i=bin2hex(random_bytes(16));$temp=bin2hex(random_bytes(16));$s=bin2hex(random_bytes(16));$g=bin2hex(random_bytes(16));
    expect($backend->editContent($digest,$w,$e,$e,'settings','create',0,['guestTarget'=>10,'shareWishes'=>true])==='CREATED');
    expect($backend->editContent($digest,$w,$e,$i,'invitation','create',0,['capacity'=>3])==='CREATED');
    expect($backend->editContent($digest,$w,$e,$temp,'invitation','create',0,['capacity'=>1])==='CREATED');
    expect($backend->editContent($digest,$w,$e,$temp,'invitation','delete',1,[])==='DELETED');
    $schedule=['title'=>'Reception','start'=>'2027-01-01T18:00:00Z','end'=>'2027-01-01T19:00:00Z','visibility'=>'private'];
    expect($backend->editContent($digest,$w,$e,$s,'schedule','create',0,$schedule)==='CREATED');
    expect($backend->editContent($digest,$w,$e,$s,'schedule','update',1,array_replace($schedule,['title'=>'Updated']))==='UPDATED');
    expect($backend->editContent($digest,$w,$e,$g,'wishlist','create',0,['title'=>'Book','description'=>'','quantity'=>1,'priority'=>3,'status'=>'desired','visibility'=>'private','link'=>null])==='CREATED');
    expect($backend->editContent($digest,$w,$e,$g,'wishlist','delete',1,[])==='DELETED');
    expect($backend->editContent($digest,$w,$e,$e,'notifications','create',0,['enabled'=>true])==='CREATED');
    $money=['currency'=>'ARS','fundTarget'=>100000,'fundDeclared'=>25000,'cardUnit'=>2000,'cardQuantity'=>100,'cardDeclared'=>210000,'cardBasis'=>'family'];
    expect($backend->editContent($digest,$w,$e,$e,'money-goals','create',0,$money)==='CREATED');
    $stage='rsvp';
    expect($backend->rsvp($other,$w,$e,$i,1,'confirmed',2)==='DENIED');
    expect($backend->rsvp($digest,$w,$e,$i,1,'confirmed',2)==='UPDATED');
    expect($backend->rsvp($digest,$w,$e,$i,1,'declined',0)==='CONFLICT');
    expect($backend->editContent($digest,$w,$e,$i,'invitation','delete',2,[])==='CONFLICT');
    $dashboard=$backend->dashboard($digest,$w,$e);
    expect($dashboard!==null&&$dashboard['rsvp']['confirmed']===2&&$dashboard['moneyGoals']['version']==='1'&&$dashboard['notifications']['enabled']===true);
    expect($backend->dashboard($other,$w,$e)===null);
    $stage='http';
    $server=['HTTPS'=>'on','HTTP_HOST'=>'celebritte.com','REQUEST_URI'=>'/organizer/'.$w.'/'.$e,'REQUEST_METHOD'=>'GET','REMOTE_ADDR'=>'127.0.0.1','HTTP_COOKIE'=>SessionTransport::SESSION.'='.$token];
    $input=fopen('php://temp','w+b');try{$response=$router->route($server,$input,time());}finally{fclose($input);}
    expect($response->status===200&&!str_contains($response->body(),$token)); // no session bearer in the response
    $stage='archive';
    expect($eventApi->editDraft($digest,$w,$e,'archive',1,[])==='ARCHIVED');
    expect($backend->dashboard($digest,$w,$e)===null);
    expect($eventApi->editDraft($digest,$w,$e,'restore',2,[])==='RESTORED');
    expect($backend->dashboard($digest,$w,$e)!==null);
    $stage='denials';
    foreach([$reader,$rsvp,$content,$events] as $pdo)denied($pdo,'SELECT password_hash FROM users LIMIT 0');
    foreach(['UPDATE organizer_settings SET guest_target=1 WHERE 1=0','DELETE FROM organizer_invitations WHERE 1=0','SELECT dedupe_key FROM organizer_outbox LIMIT 0'] as $sql)denied($reader,$sql);
    foreach(['UPDATE organizer_invitations SET capacity=1 WHERE 1=0','DELETE FROM organizer_invitations WHERE 1=0','SELECT body FROM organizer_inbox LIMIT 0','UPDATE organizer_outbox SET state=state WHERE 1=0'] as $sql)denied($rsvp,$sql);
    foreach(['UPDATE organizer_invitations SET confirmed=1 WHERE 1=0','DELETE FROM organizer_inbox WHERE 1=0','SELECT body FROM organizer_inbox LIMIT 0','UPDATE events SET lifecycle=lifecycle WHERE 1=0'] as $sql)denied($content,$sql);
    foreach(['UPDATE events SET index_opt_in=1 WHERE 1=0','DELETE FROM events WHERE 1=0','SELECT body FROM organizer_inbox LIMIT 0'] as $sql)denied($events,$sql);
    $stage='revoke';
    $q=$db->prepare('UPDATE sessions SET revoked_at=UTC_TIMESTAMP(6) WHERE token_digest=?');expect($q->execute([$digest])&&$q->rowCount()===1);
    expect($backend->dashboard($digest,$w,$e)===null&&$backend->rsvp($digest,$w,$e,$i,2,'declined',0)==='DENIED'&&$eventApi->listEvents($digest,$w)===null);
    foreach($p as $pdo)expect(!$pdo->inTransaction());
    $ok=true;
}catch(Throwable){fwrite(STDERR,"Organizer restricted lab not confirmed at ".$stage."; assertion ".($n+1)."; discard isolated schema\n");}
finally{if($held&&$db instanceof PDO){try{$q=$db->prepare('SELECT RELEASE_LOCK(?)');if(!$q->execute([$lock])||(int)$q->fetchColumn()!==1)$ok=false;}catch(Throwable){$ok=false;}}}
if(!$ok)exit(1);
echo "ORGANIZER_RESTRICTED_DB_LAB_OK; $n assertions; no external service or production approval\n";
