<?php
declare(strict_types=1);
// Disposable follow-up to publication/admin; restore the fixture's original public pointer and visibility.
if(PHP_SAPI!=='cli'){http_response_code(404);exit(1);}
ini_set('display_errors','0');ini_set('log_errors','0');ini_set('zend.exception_ignore_args','1');
if($argc!==7||$argv[1]!=='--disposable'){fwrite(STDERR,"Usage: owner-restricted-db-lab.php --disposable FIXTURE GRANTS DRAFTS PUBLICATION WEB_ROOT\n");exit(2);}
use Celebritte\Infrastructure\{DatabaseConfig,MariaDbLab,PublicationLabBootstrap};
use Celebritte\Publication\{PdoGuestAccess,PdoEventPublication,Visibility};
use Celebritte\Studio\{PdoStudioDraftStore,StudioProjectValidator};
use Celebritte\Identity\Credentials;
use Celebritte\Security\{RateLimitStore,SessionTransport,OrganizerThrottle};
use Celebritte\Http\PublicationLabEntry;
$n=0;$db=null;$held=false;$lock=null;$ok=false;$stage='load';
function expect(bool $ok):void{global $n;if(!$ok)throw new RuntimeException('Owner restricted assertion failed');++$n;}
function denied(PDO $pdo,string $sql):void{try{$pdo->exec($sql);}catch(PDOException $e){expect(in_array((int)($e->errorInfo[1]??0),[1044,1142,1143],true));return;}throw new RuntimeException('Unexpected SQL grant');}
function one(PDO $pdo,string $sql,array $args):void{$s=$pdo->prepare($sql);expect($s->execute($args)&&$s->rowCount()===1);}
try{
    $root=dirname(__DIR__);require_once $root.'/src/identity-runtime.php';require_once $root.'/src/organizer-runtime.php';require_once $root.'/src/publication-runtime.php';require_once $root.'/src/Infrastructure/MariaDbLab.php';
    $cfg=DatabaseConfig::load($argv[2],$argv[6],$root);MariaDbLab::target($cfg->database);$db=$cfg->connect();$connections=[];
    foreach([3,4,5] as $index){$c=DatabaseConfig::load($argv[$index],$argv[6],$root);expect($c->host===$cfg->host&&$c->port===$cfg->port&&$c->database===$cfg->database);$connections[]=$c->connect();}
    [$grants,$drafts,$publication]=$connections;
    expect(count(array_unique(array_map(fn(PDO $p)=>$p->query('SELECT CURRENT_USER()')->fetchColumn(),[$db,...$connections])))===4);
    $validator=StudioProjectValidator::fromCatalog();$transport=new SessionTransport(random_bytes(32));
    $quota=new OrganizerThrottle(new class implements RateLimitStore{public function consume(array $rules):bool{return true;}},random_bytes(32));
    $router=PublicationLabBootstrap::assembleOwnerRestricted($grants,$drafts,$publication,$validator,$transport,$quota,'lab');expect(true);
    $reject=false;try{PublicationLabBootstrap::assembleOwnerRestricted($db,$drafts,$publication,$validator,$transport,$quota,'lab');}catch(RuntimeException){$reject=true;}expect($reject);
    $lock='cele:'.substr(hash('sha256',$cfg->database),0,58);$q=$db->prepare('SELECT GET_LOCK(?,0)');expect($q->execute([$lock])&&(int)$q->fetchColumn()===1);$held=true;
    $stage='fixture';
    $row=$db->query("SELECT e.workspace_id,e.id,e.owner_user_id,e.policy_version,e.index_opt_in,p.revision_id,d.version FROM events e JOIN event_publications p ON p.workspace_id=e.workspace_id AND p.event_id=e.id JOIN event_drafts d ON d.workspace_id=e.workspace_id AND d.event_id=e.id WHERE e.lifecycle='PUBLISHED' AND e.visibility='PUBLIC' LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    expect(is_array($row));
    $w=bin2hex($row['workspace_id']);$e=bin2hex($row['id']);$revision=bin2hex($row['revision_id']);$version=(int)$row['version'];$policy=(int)$row['policy_version'];$index=(bool)$row['index_opt_in'];
    $token=Credentials::issueToken();$digest=Credentials::tokenDigest($token);
    one($db,'INSERT INTO sessions(token_digest,user_id,created_at,expires_at) VALUES(?,?,UTC_TIMESTAMP(6),UTC_TIMESTAMP(6)+INTERVAL 1 HOUR)',[$digest,$row['owner_user_id']]);
    $other=random_bytes(32);$q=$db->prepare("SELECT id FROM users WHERE id<>? AND state='ACTIVE' LIMIT 1");expect($q->execute([$row['owner_user_id']]));$otherId=$q->fetchColumn();expect(is_string($otherId));
    one($db,'INSERT INTO sessions(token_digest,user_id,created_at,expires_at) VALUES(?,?,UTC_TIMESTAMP(6),UTC_TIMESTAMP(6)+INTERVAL 1 HOUR)',[$other,$otherId]);
    $stage='draft';
    $store=new PdoStudioDraftStore($drafts,$validator);$pub=new PdoEventPublication($publication,$validator,'lab','sandbox');$access=new PdoGuestAccess($grants,'lab','sandbox');
    $before=$store->load($digest,$w,$e);expect(is_array($before)&&$before['revisionId']===$revision&&$store->load($other,$w,$e)===null);
    $project=json_decode($before['project'],false,32,JSON_THROW_ON_ERROR);$project->title='Restricted owner fixture';$json=json_encode($project,JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE);
    expect($store->save($other,$w,$e,$version,$json)['result']==='DENIED');
    $saved=$store->save($digest,$w,$e,$version,$json);expect($saved['result']==='SAVED');
    expect($store->save($digest,$w,$e,$version,$json)['result']==='CONFLICT');
    expect(count($store->history($digest,$w,$e)['revisions'])>=2);
    $restored=$store->restore($digest,$w,$e,$version+1,$revision);expect($restored['result']==='SAVED'&&$store->load($digest,$w,$e)['project']===$before['project']);$version+=2;
    $stage='publication';
    expect($pub->publish($other,$w,$e,$revision,$version,$policy,Visibility::Private)['result']==='DENIED');
    $private=$pub->publish($digest,$w,$e,$revision,$version,$policy,Visibility::Private);
    expect($private['result']==='PUBLISHED');++$policy;
    expect($pub->publish($digest,$w,$e,$revision,$version,$policy-1,Visibility::Private)['result']==='CONFLICT');
    expect($pub->publish($digest,$w,$e,$revision,$version,$policy,Visibility::Private)['result']==='UNCHANGED');
    $stage='grants';
    expect($access->issue($other,$w,$e,null,600)===null);
    $grant=$access->issue($digest,$w,$e,null,600);expect(is_array($grant));
    $inventory=$access->listGrants($digest,$w,$e);expect(is_array($inventory)&&!str_contains(json_encode($inventory,JSON_THROW_ON_ERROR),$grant['token']));
    expect(!$access->revoke($other,$w,$e,$grant['id']));
    expect($access->revoke($digest,$w,$e,$grant['id'])&&!$access->revoke($digest,$w,$e,$grant['id']));
    $stage='http';
    $calls=0;$legacy=function()use(&$calls){++$calls;throw new RuntimeException('Legacy factory forbidden');};
    $request=static function($factory,$cookie)use($legacy,$w,$e){$s=fopen('php://temp','r+b');try{return PublicationLabEntry::dispatch(true,['HTTPS'=>'on','HTTP_HOST'=>'celebritte.com','REQUEST_URI'=>'/owner-publication-lab/'.$w.'/'.$e.'/draft','REQUEST_METHOD'=>'GET','REMOTE_ADDR'=>'192.0.2.1','CONTENT_LENGTH'=>'0','HTTP_COOKIE'=>$cookie],$s,time(),$legacy,ownerFactory:$factory);}finally{fclose($s);}};
    expect($request(fn()=>$router,SessionTransport::SESSION.'='.$token)->status===200&&$calls===0);
    expect($request(fn()=>null,SessionTransport::SESSION.'='.$token)->status===503&&$calls===0);
    $stage='withdraw';
    expect($pub->unpublish($digest,$w,$e,$policy)['result']==='UNPUBLISHED');++$policy;
    expect($access->issue($digest,$w,$e,null,600)===null);
    expect($pub->publish($digest,$w,$e,$revision,$version,$policy,Visibility::Public,$index)['result']==='PUBLISHED');
    $stage='denials';
    foreach($connections as $pdo){denied($pdo,'SELECT password_hash FROM users LIMIT 0');denied($pdo,'UPDATE billing_entitlements SET revoked_at=revoked_at WHERE 1=0');}
    foreach(['SELECT token_digest FROM event_guest_grants LIMIT 0','SELECT session_digest FROM event_guest_grants LIMIT 0','UPDATE event_guest_grants SET redeemed_at=redeemed_at WHERE 1=0','UPDATE events SET visibility=visibility WHERE 1=0'] as $sql)denied($grants,$sql);
    foreach(['UPDATE event_revisions SET payload_json=payload_json WHERE 1=0','DELETE FROM event_revisions WHERE 1=0','UPDATE event_publications SET revision_id=revision_id WHERE 1=0'] as $sql)denied($drafts,$sql);
    foreach(['UPDATE event_drafts SET version=version WHERE 1=0','INSERT INTO event_revisions(id) VALUES(NULL)','UPDATE event_guest_grants SET revoked_at=revoked_at WHERE 1=0'] as $sql)denied($publication,$sql);
    foreach($connections as $pdo)expect(!$pdo->inTransaction());
    $ok=true;
}catch(Throwable){fwrite(STDERR,"Owner restricted lab not confirmed at ".$stage."; assertion ".($n+1)."; discard isolated schema\n");}
finally{if($held&&$db instanceof PDO){try{$q=$db->prepare('SELECT RELEASE_LOCK(?)');if(!$q->execute([$lock])||(int)$q->fetchColumn()!==1)$ok=false;}catch(Throwable){$ok=false;}}}
if(!$ok)exit(1);
echo "OWNER_RESTRICTED_DB_LAB_OK; $n assertions; no provider or production approval\n";
