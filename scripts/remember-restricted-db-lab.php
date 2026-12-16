<?php
declare(strict_types=1);

// Follow-up to the disposable Remember lab. No SMTP, external credentials or DDL.
if (PHP_SAPI!=='cli') {http_response_code(404);exit(1);}
ini_set('display_errors','0');ini_set('log_errors','0');ini_set('zend.exception_ignore_args','1');
if ($argc!==6||$argv[1]!=='--disposable') {fwrite(STDERR,"Usage: remember-restricted-db-lab.php --disposable FIXTURE ACTIVITIES TIMING WEB_ROOT\n");exit(2);}
use Celebritte\Infrastructure\{DatabaseConfig,MariaDbLab,PdoSchemaSecurity};
use Celebritte\Event\{PdoRememberMaterializer,RememberRule};
$n=0;$stage='load';$db=null;$held=false;$lock=null;$ok=false;
function expect(bool $ok):void{global $n;if(!$ok)throw new RuntimeException('Remember role assertion failed');++$n;}
function rejectsRole(PDO $pdo,string $role):void{
    try{PdoSchemaSecurity::columnRole($pdo,$role);}catch(RuntimeException){expect(true);return;}
    throw new RuntimeException('Unexpected role accepted');
}
function denied(PDO $pdo,string $sql):void{
    try{$pdo->exec($sql);}catch(PDOException $e){expect(in_array((int)($e->errorInfo[1]??0),[1044,1142,1143],true));return;}
    throw new RuntimeException('Unexpected SQL grant');
}
try{
    $root=dirname(__DIR__);require_once $root.'/src/organizer-runtime.php';
    foreach(['MariaDbLab','SchemaSecurity','PdoSchemaSecurity'] as $class)require_once $root.'/src/Infrastructure/'.$class.'.php';
    $fixture=DatabaseConfig::load($argv[2],$argv[5],$root);MariaDbLab::target($fixture->database);
    $db=$fixture->connect();$connections=[];
    foreach(['activities'=>3,'timing'=>4] as $mode=>$index){
        $cfg=DatabaseConfig::load($argv[$index],$argv[5],$root);
        expect($cfg->host===$fixture->host&&$cfg->port===$fixture->port&&$cfg->database===$fixture->database);
        $connections[$mode]=$cfg->connect();
        expect($connections[$mode]->query('SELECT DATABASE()')->fetchColumn()===$fixture->database);
    }
    $a=$connections['activities'];$t=$connections['timing'];
    $principals=array_map(fn(PDO $p)=>$p->query('SELECT CURRENT_USER()')->fetchColumn(),[$db,$a,$t]);
    expect(count(array_unique($principals))===3);
    $stage='audit';
    PdoSchemaSecurity::columnRole($a,'remember_materialize');expect(true);
    PdoSchemaSecurity::columnRole($t,'remember_materialize_timing');expect(true);
    rejectsRole($db,'remember_materialize');rejectsRole($a,'remember_materialize_timing');rejectsRole($t,'remember_materialize');
    $lock='cele:'.substr(hash('sha256',$fixture->database),0,58);$s=$db->prepare('SELECT GET_LOCK(?,0)');expect($s->execute([$lock])&&(int)$s->fetchColumn()===1);$held=true;
    $stage='fixtures';
    $row=$db->query('SELECT workspace_id,event_id,recipient_id FROM organizer_remember_consent WHERE enabled=0 LIMIT 1')->fetch(PDO::FETCH_ASSOC);
    expect(is_array($row));
    $w=bin2hex($row['workspace_id']);$e=bin2hex($row['event_id']);
    $mat=new PdoRememberMaterializer($a);$timed=new PdoRememberMaterializer($t,true);
    expect(!$mat->materializeEvent($w,$e)['authorized']);
    expect(!$timed->materializeEvent($w,$e)['authorized']);
    $q=$db->prepare('UPDATE organizer_remember_consent SET enabled=1,enabled_at=UTC_TIMESTAMP(6)-INTERVAL 300 SECOND,version=version+1 WHERE workspace_id=? AND event_id=?');
    expect($q->execute([$row['workspace_id'],$row['event_id']])&&$q->rowCount()===1);
    $fields=array_replace(array_fill_keys(array_keys(RememberRule::FIELDS),''),['label'=>'Restricted materialization','mode'=>'absolute','zone'=>'UTC','fold'=>'reject','local'=>gmdate('Y-m-d\TH:i:s',(int)$db->query('SELECT UNIX_TIMESTAMP()')->fetchColumn()-120),'frequency'=>'once','interval'=>'1','count'=>'1']);
    $rule=random_bytes(16);
    $q=$db->prepare('INSERT INTO organizer_remember_rule_revisions (workspace_id,event_id,rule_id,version,actor_id,rule_json,created_at) VALUES (?,?,?,1,?,?,UTC_TIMESTAMP(6)-INTERVAL 300 SECOND)');
    expect($q->execute([$row['workspace_id'],$row['event_id'],$rule,$row['recipient_id'],RememberRule::encode($fields)])&&$q->rowCount()===1);
    $stage='materialize';
    $result=$mat->materializeEvent($w,$e);expect($result['authorized']&&$result['created']===1);
    $result=$timed->materializeEvent($w,$e);expect($result['authorized']&&$result['created']===0&&$result['existing']>=1);
    $q=$db->prepare('SELECT COUNT(*) FROM organizer_remember_occurrences WHERE workspace_id=? AND event_id=? AND rule_id=?');
    expect($q->execute([$row['workspace_id'],$row['event_id'],$rule])&&(int)$q->fetchColumn()===1);
    $stage='denials';
    foreach([$a,$t] as $pdo){
        foreach(['SELECT password_hash FROM users LIMIT 0','SELECT token_digest FROM sessions LIMIT 0','UPDATE organizer_remember_consent SET enabled=0 WHERE 1=0','UPDATE organizer_remember_occurrences SET planned_at=planned_at WHERE 1=0','DELETE FROM organizer_remember_occurrences WHERE 1=0','INSERT INTO organizer_remember_delivery (occurrence_id) SELECT occurrence_id FROM organizer_remember_occurrences WHERE 1=0','UPDATE events SET lifecycle=lifecycle WHERE 1=0'] as $sql)denied($pdo,$sql);
        expect(!$pdo->inTransaction());
    }
    denied($a,'SELECT starts_at FROM organizer_event_timing_revisions LIMIT 0');
    expect($t->query('SELECT starts_at FROM organizer_event_timing_revisions LIMIT 0')!==false);
    $ok=true;
}catch(Throwable){fwrite(STDERR,"Remember restricted lab not confirmed at ".$stage."; assertion ".($n+1)."; discard isolated schema\n");}
finally{if($held&&$db instanceof PDO){try{$s=$db->prepare('SELECT RELEASE_LOCK(?)');if(!$s->execute([$lock])||(int)$s->fetchColumn()!==1)$ok=false;}catch(Throwable){$ok=false;}}}
if(!$ok)exit(1);
echo "REMEMBER_RESTRICTED_DB_LAB_OK; $n assertions; no SMTP or production approval\n";
