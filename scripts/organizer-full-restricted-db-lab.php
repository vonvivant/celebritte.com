<?php
declare(strict_types=1);
// Combined organizer feature acceptance in the disposable Remember fixture, not production.
if(PHP_SAPI!=='cli'){http_response_code(404);exit(1);}
ini_set('display_errors','0');ini_set('log_errors','0');ini_set('zend.exception_ignore_args','1');
if($argc!==5||$argv[1]!=='--disposable'){fwrite(STDERR,"Usage: organizer-full-restricted-db-lab.php --disposable FIXTURE WEB_ROOT CONFIG_DIR\n");exit(2);}
use Celebritte\Infrastructure\{DatabaseConfig,MariaDbLab,PdoSchemaSecurity,OrganizerBootstrap};
use Celebritte\Event\{PdoOrganizerBackend,PdoOrganizerReadStore,PdoOrganizerRsvpWriter,PdoOrganizerContentWriter,PdoOwnerEvents,RememberRule};
use Celebritte\Identity\Credentials;
use Celebritte\Security\{SessionTransport,OrganizerThrottle,RateLimitStore};
$n=0;$stage='load';$db=null;$lock=null;$held=false;$ok=false;
function expect(bool $ok):void{global $n;if(!$ok)throw new RuntimeException('Combined organizer assertion failed');++$n;}
function denied(PDO $pdo,string $sql):void{try{$pdo->exec($sql);}catch(PDOException $e){expect(in_array((int)($e->errorInfo[1]??0),[1044,1142,1143],true));return;}throw new RuntimeException('Unexpected SQL grant');}
try{
    $root=dirname(__DIR__);require_once $root.'/src/organizer-runtime.php';
    foreach(['MariaDbLab','SchemaSecurity','PdoSchemaSecurity'] as $class)require_once $root.'/src/Infrastructure/'.$class.'.php';
    $cfg=DatabaseConfig::load($argv[2],$argv[3],$root);MariaDbLab::target($cfg->database);$db=$cfg->connect();
    $p=[];foreach(['organizer_read_127','organizer_content_31','organizer_rsvp','owner_events'] as $role){$c=DatabaseConfig::load($argv[4].'/full-'.$role.'.json',$argv[3],$root);expect($c->host===$cfg->host&&$c->port===$cfg->port&&$c->database===$cfg->database);$p[$role]=$c->connect();}
    PdoSchemaSecurity::columnRoles($p,$cfg->database,true);expect(true);[$reader,$content,$rsvp,$events]=array_values($p);
    $lock='cele:'.substr(hash('sha256',$cfg->database),0,58);$q=$db->prepare('SELECT GET_LOCK(?,0)');expect($q->execute([$lock])&&(int)$q->fetchColumn()===1);$held=true;
    $stage='fixture';
    $row=$db->query("SELECT o.workspace_id AS w,o.event_id AS e,o.recipient_id AS u FROM organizer_remember_occurrences o JOIN events e ON e.workspace_id=o.workspace_id AND e.id=o.event_id WHERE e.lifecycle='PUBLISHED' LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    expect(is_array($row));$w=bin2hex($row['w']);$old=bin2hex($row['e']);$token=Credentials::issueToken();$digest=Credentials::tokenDigest($token);
    $q=$db->prepare('INSERT INTO sessions(token_digest,user_id,created_at,expires_at) VALUES(?,?,UTC_TIMESTAMP(6),UTC_TIMESTAMP(6)+INTERVAL 1 HOUR)');expect($q->execute([$digest,$row['u']])&&$q->rowCount()===1);
    $owner=new PdoOwnerEvents($events);$created=$owner->createEvent($digest,$w,'combined-restricted','Synthetic combined organizer');expect($created['result']==='CREATED');$e=$created['id'];
    $stage='mount';$transport=new SessionTransport(random_bytes(32));$quota=new OrganizerThrottle(new class implements RateLimitStore{public function consume(array $rules):bool{return true;}},random_bytes(32));
    $router=OrganizerBootstrap::assembleRestricted($reader,$rsvp,$content,$transport,$quota,$events,true,true,true,true,true,true,true,true);
    $bad=false;try{OrganizerBootstrap::assembleRestricted($reader,$rsvp,$content,$transport,$quota,$events,true,true,false,false,false,false,false,true);}catch(RuntimeException){$bad=true;}expect($bad);
    $backend=new PdoOrganizerBackend(new PdoOrganizerReadStore($reader,true,true,true,true,true,true,true),new PdoOrganizerRsvpWriter($rsvp),new PdoOrganizerContentWriter($content,true,true,true,true,true));
    $stage='mutations';
    expect($backend->editContent($digest,$w,$e,$e,'notifications','create',0,['enabled'=>true])==='CREATED');
    expect($backend->editContent($digest,$w,$e,$e,'remember-email','create',0,['enabled'=>true])==='CREATED');
    $money=['currency'=>'ARS','fundTarget'=>100000,'fundDeclared'=>25000,'cardUnit'=>1000,'cardQuantity'=>40,'cardDeclared'=>20000,'cardBasis'=>'family'];
    expect($backend->editContent($digest,$w,$e,$e,'money-goals','create',0,$money)==='CREATED');
    $timing=['start'=>'2027-06-15T18:00:00Z','end'=>'2027-06-15T22:00:00Z','zone'=>'UTC'];
    expect($backend->editContent($digest,$w,$e,$e,'event-timing','create',0,$timing)==='CREATED');
    $rule=bin2hex(random_bytes(16));$fields=array_replace(array_fill_keys(array_keys(RememberRule::FIELDS),''),['label'=>'One day before main event','mode'=>'relative','zone'=>'UTC','fold'=>'reject','anchorId'=>'event','offset'=>'-1','unit'=>'days']);
    expect($backend->editContent($digest,$w,$e,$rule,'remember-rule','create',0,$fields)==='CREATED');
    expect($backend->editContent($digest,$w,$e,$rule,'remember-rule','update',1,array_replace($fields,['offset'=>'-2']))==='UPDATED');
    expect($backend->editContent($digest,$w,$e,$rule,'remember-rule','update',1,$fields)==='CONFLICT');
    $schedule=bin2hex(random_bytes(16));expect($backend->editContent($digest,$w,$e,$schedule,'schedule','create',0,['title'=>'Synthetic activity','start'=>'2027-06-15T19:00:00Z','end'=>'2027-06-15T20:00:00Z','visibility'=>'private'])==='CREATED');
    $activity=bin2hex(random_bytes(16));expect($backend->editContent($digest,$w,$e,$activity,'remember-rule','create',0,array_replace($fields,['anchorId'=>$schedule]))==='CREATED');
    $invite=bin2hex(random_bytes(16));expect($backend->editContent($digest,$w,$e,$invite,'invitation','create',0,['capacity'=>2])==='CREATED');expect($backend->rsvp($digest,$w,$e,$invite,1,'confirmed',2)==='UPDATED');
    $stage='projection';
    $v=$backend->dashboard($digest,$w,$e);expect(is_array($v)&&$v['eventTiming']['fields']===$timing&&$v['rememberConsent']['enabled']&&$v['notifications']['enabled']&&$v['moneyGoals']['version']==='1'&&count($v['rememberRules'])===2&&$v['rsvp']['confirmed']===2&&$v['rememberHistory']['items']===[]&&is_bool($v['mailSuppressed']));
    $history=$backend->dashboard($digest,$w,$old);expect(is_array($history)&&count($history['rememberHistory']['items'])>=1);
    expect($backend->dashboard(random_bytes(32),$w,$old)===null);
    $server=['HTTPS'=>'on','HTTP_HOST'=>'celebritte.com','REQUEST_URI'=>'/organizer/'.$w.'/'.$e,'REQUEST_METHOD'=>'GET','REMOTE_ADDR'=>'127.0.0.1','HTTP_COOKIE'=>SessionTransport::SESSION.'='.$token];
    $input=fopen('php://temp','w+b');try{$response=$router->route($server,$input,time());}finally{fclose($input);}
    expect($response->status===200&&!str_contains($response->body(),$token)&&str_contains($response->body(),'rememberCsrf'));
    $stage='denials';
    foreach($p as $pdo)denied($pdo,'SELECT password_hash FROM users LIMIT 0');
    denied($reader,'SELECT dedupe_key FROM organizer_remember_delivery LIMIT 0');denied($reader,'UPDATE organizer_remember_consent SET enabled=0 WHERE 0');denied($content,'UPDATE organizer_remember_rule_revisions SET rule_json=rule_json WHERE 0');denied($content,'DELETE FROM organizer_event_timing_revisions WHERE 0');denied($content,'INSERT INTO organizer_remember_delivery(occurrence_id) VALUES(NULL)');denied($rsvp,'UPDATE organizer_remember_consent SET enabled=0 WHERE 0');denied($events,'UPDATE organizer_mail_suppression SET blocked=0 WHERE 0');
    expect($backend->editContent($digest,$w,$e,$rule,'remember-rule','delete',2,[])==='DELETED');
    expect($backend->editContent($digest,$w,$e,$e,'remember-email','update',1,['enabled'=>false])==='UPDATED');
    $v=$backend->dashboard($digest,$w,$e);expect(count($v['rememberRules'])===1&&!$v['rememberConsent']['enabled']);
    foreach($p as $pdo)expect(!$pdo->inTransaction());
    $ok=true;
}catch(Throwable){fwrite(STDERR,"Combined organizer lab failed at ".$stage."; assertion ".($n+1)."\n");}
finally{if($held&&$db instanceof PDO){try{$q=$db->prepare('SELECT RELEASE_LOCK(?)');if(!$q->execute([$lock])||(int)$q->fetchColumn()!==1)$ok=false;}catch(Throwable){$ok=false;}}}
if(!$ok)exit(1);
echo "ORGANIZER_FULL_RESTRICTED_DB_LAB_OK; $n assertions; no external provider or production approval\n";
