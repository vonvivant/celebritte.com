<?php
declare(strict_types=1);

// Disposable fixture only. A column-limited SQL account is not a row-level security boundary.
if(PHP_SAPI!=='cli'){http_response_code(404);exit(1);}
ini_set('display_errors','0');ini_set('log_errors','0');ini_set('zend.exception_ignore_args','1');
if($argc!==5||($argv[1]??'')!=='--disposable'){fwrite(STDERR,"Usage: publication-reader-db-lab.php --disposable FIXTURE_CONFIG READER_CONFIG WEB_ROOT\n");exit(2);}
use Celebritte\Infrastructure\{DatabaseConfig,MariaDbLab};
use Celebritte\Publication\PdoPublishedEventReader;
use Celebritte\Studio\StudioProjectValidator;
$n=0;
function expect(bool $ok):void{global $n;if(!$ok)throw new RuntimeException('Lab assertion failed');++$n;}
function denied(PDO $db,string $sql):void{
    try{$db->query($sql);}catch(PDOException $e){expect(in_array((int)($e->errorInfo[1]??0),[1044,1142,1143],true));return;}
    throw new RuntimeException('Unexpected reader privilege');
}
$db=null;$held=false;$lock=null;$ok=false;$stage='load';
try{
    $root=dirname(__DIR__);require_once $root.'/src/identity-runtime.php';require_once $root.'/src/publication-runtime.php';
    require_once $root.'/src/Infrastructure/MariaDbLab.php';
    $fixture=DatabaseConfig::load($argv[2],$argv[4],$root);$reader=DatabaseConfig::load($argv[3],$argv[4],$root);
    MariaDbLab::target($fixture->database);expect($fixture->database===$reader->database);
    $db=$fixture->connect();$ro=$reader->connect();
    expect($db->query('SELECT DATABASE()')->fetchColumn()===$fixture->database&&$ro->query('SELECT DATABASE()')->fetchColumn()===$fixture->database);
    expect(str_contains((string)$db->query('SELECT VERSION()')->fetchColumn(),'MariaDB'));
    expect($db->query('SELECT CURRENT_USER()')->fetchColumn()!==$ro->query('SELECT CURRENT_USER()')->fetchColumn());
    $lock='cele:'.substr(hash('sha256',$fixture->database),0,58);
    $s=$db->prepare('SELECT GET_LOCK(?,0)');expect($s->execute([$lock])&&(int)$s->fetchColumn()===1);$held=true;
    $stage='scope';
    expect((int)$db->query('SELECT COUNT(*) FROM users')->fetchColumn()===3);
    expect((int)$db->query('SELECT COUNT(*) FROM events')->fetchColumn()===4);
    expect((int)$db->query('SELECT COUNT(*) FROM event_publications')->fetchColumn()===1);
    $service=new PdoPublishedEventReader($ro,StudioProjectValidator::fromCatalog(),'lab','sandbox',false);
    $stage='public';
    $a=$service->readPublicBySlug('lab-owner-a','lab-race');$b=$service->readPublicBySlug('lab-owner-b','lab-race');
    expect(($a===null)!==($b===null));$published=$a??$b;
    expect($published['project']['title']==='Synthetic original'&&$published['metadata']->indexable===false);
    expect($service->read($published['workspace'],$published['event'])['project']['title']==='Synthetic original');
    foreach(['lab-owner-a','lab-owner-b'] as $profile)expect($service->readPublicBySlug($profile,'lab-event')===null);
    expect($service->readPublicBySlug('lab-owner-missing','lab-race')===null);
    $stage='denials';
    foreach(['SELECT password_hash FROM users LIMIT 0','SELECT email_key FROM users LIMIT 0','SELECT token_digest FROM sessions LIMIT 0','SELECT quote_json FROM billing_orders LIMIT 0','SELECT * FROM event_drafts LIMIT 0','SELECT * FROM event_guest_grants LIMIT 0','SELECT * FROM admin_sessions LIMIT 0','UPDATE events SET lifecycle=lifecycle WHERE 1=0','DELETE FROM event_publications WHERE 1=0','INSERT INTO event_publications(workspace_id,event_id,revision_id) SELECT workspace_id,event_id,revision_id FROM event_publications WHERE 1=0'] as $sql)denied($ro,$sql);
    expect(!$ro->inTransaction());
    $ok=true;
}catch(Throwable){fwrite(STDERR,"Publication reader lab not confirmed at ".$stage."; assertion ".($n+1)."; discard isolated schema\n");}
finally{if($held&&$db instanceof PDO){try{$s=$db->prepare('SELECT RELEASE_LOCK(?)');if(!$s->execute([$lock])||(int)$s->fetchColumn()!==1)$ok=false;}catch(Throwable){$ok=false;}}}
if(!$ok)exit(1);
echo "PUBLICATION_READER_DB_LAB_OK; $n assertions; column-limited account, application row filtering, no production approval\n";
