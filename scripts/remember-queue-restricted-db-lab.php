<?php
declare(strict_types=1);

// Follow-up to the two Remember labs. Disposable fixtures only, no real mail.
if(PHP_SAPI!=='cli'){http_response_code(404);exit(1);}
ini_set('display_errors','0');ini_set('log_errors','0');ini_set('zend.exception_ignore_args','1');
if($argc!==8||$argv[1]!=='--disposable'){fwrite(STDERR,"Usage: remember-queue-restricted-db-lab.php --disposable FIXTURE MATERIALIZER DELIVERY DELIVERY_TIMING_LINKS SCAN WEB_ROOT\n");exit(2);}
use Celebritte\Infrastructure\{DatabaseConfig,MariaDbLab,PdoSchemaSecurity};
use Celebritte\Event\{PdoRememberMaterializer,PdoRememberDelivery,PdoRememberScan,RememberRule,OrganizerOutboxWorker,OrganizerMailTransport,PdoOrganizerUnsubscribe,PdoOrganizerMailSuppression,SuppressedOrganizerRecipient,UnsubscribeLinkMailTransport};
$n=0;$stage='load';$db=null;$held=false;$lock=null;$ok=false;
function expect(bool $ok):void{global $n;if(!$ok)throw new RuntimeException('Remember queue assertion failed');++$n;}
function denied(PDO $pdo,string $sql):void{
    try{$pdo->exec($sql);}catch(PDOException $e){expect(in_array((int)($e->errorInfo[1]??0),[1044,1142,1143],true));return;}
    throw new RuntimeException('Unexpected SQL grant');
}
try{
    $root=dirname(__DIR__);require_once $root.'/src/organizer-runtime.php';require_once $root.'/src/publication-runtime.php';
    foreach(['MariaDbLab','SchemaSecurity','PdoSchemaSecurity'] as $class)require_once $root.'/src/Infrastructure/'.$class.'.php';
    $fixture=DatabaseConfig::load($argv[2],$argv[7],$root);MariaDbLab::target($fixture->database);
    $db=$fixture->connect();$connections=[];
    foreach(['remember_materialize'=>3,'remember_delivery'=>4,'remember_delivery_timing_links'=>5,'remember_scan'=>6] as $role=>$index){
        $cfg=DatabaseConfig::load($argv[$index],$argv[7],$root);
        expect($cfg->host===$fixture->host&&$cfg->port===$fixture->port&&$cfg->database===$fixture->database);
        $connections[$role]=$cfg->connect();
        expect($connections[$role]->query('SELECT DATABASE()')->fetchColumn()===$fixture->database);
        PdoSchemaSecurity::columnRole($connections[$role],$role);expect(true);
    }
    $principal=array_map(fn(PDO $p)=>$p->query('SELECT CURRENT_USER()')->fetchColumn(),[$db,...array_values($connections)]);
    expect(count(array_unique($principal))===5);
    $lock='cele:'.substr(hash('sha256',$fixture->database),0,58);$q=$db->prepare('SELECT GET_LOCK(?,0)');expect($q->execute([$lock])&&(int)$q->fetchColumn()===1);$held=true;
    $stage='fixture';
    $row=$db->query('SELECT e.workspace_id,e.id AS event_id,u.id AS recipient_id,u.email_key,u.email_verified_at FROM events e JOIN users u ON u.id=e.owner_user_id WHERE NOT EXISTS(SELECT 1 FROM organizer_remember_consent c WHERE c.workspace_id=e.workspace_id AND c.event_id=e.id) LIMIT 1')->fetch(PDO::FETCH_ASSOC);
    expect(is_array($row)&&str_ends_with($row['email_key'],'@example.invalid'));
    $w=bin2hex($row['workspace_id']);$e=bin2hex($row['event_id']);
    $q=$db->prepare('INSERT INTO organizer_remember_consent(workspace_id,event_id,recipient_id,email_digest,verified_at,enabled,enabled_at,version) VALUES(?,?,?,?,?,1,UTC_TIMESTAMP(6)-INTERVAL 300 SECOND,1)');
    expect($q->execute([$row['workspace_id'],$row['event_id'],$row['recipient_id'],hash('sha256',$row['email_key'],true),$row['email_verified_at']])&&$q->rowCount()===1);
    $fields=array_replace(array_fill_keys(array_keys(RememberRule::FIELDS),''),['label'=>'Restricted queue','mode'=>'absolute','zone'=>'UTC','fold'=>'reject','local'=>gmdate('Y-m-d\TH:i:s',(int)$db->query('SELECT UNIX_TIMESTAMP()')->fetchColumn()-120),'frequency'=>'once','interval'=>'1','count'=>'1']);
    $q=$db->prepare('INSERT INTO organizer_remember_rule_revisions(workspace_id,event_id,rule_id,version,actor_id,rule_json,created_at) VALUES(?,?,?,1,?,?,UTC_TIMESTAMP(6)-INTERVAL 300 SECOND)');
    expect($q->execute([$row['workspace_id'],$row['event_id'],random_bytes(16),$row['recipient_id'],RememberRule::encode($fields)])&&$q->rowCount()===1);
    $stage='scan-materialize';
    $mat=new PdoRememberMaterializer($connections['remember_materialize']);$seen=[];$created=0;
    $scan=new PdoRememberScan($connections['remember_scan'],'lab','sandbox');
    $sweep=$scan->run(function(string $workspace,string $event,bool $plan)use($mat,&$seen,&$created):bool{
        $seen[]=$event;if($plan)$created+=$mat->materializeEvent($workspace,$event)['created'];return true;
    },3);
    expect($sweep===['visited'=>2,'wrapped'=>true,'paused'=>false]&&in_array($e,$seen,true)&&$created===1);
    $stage='queue';
    $delivery=$connections['remember_delivery'];$link=$connections['remember_delivery_timing_links'];
    $queue=new PdoRememberDelivery($delivery,$w,$e,'lab','sandbox',false,true);
    $sender=new PdoRememberDelivery($link,$w,$e,'lab','sandbox',true,true);
    expect($queue->enqueue()===1&&$sender->enqueue()===0&&$sender->hasDue());
    $transport=new class implements OrganizerMailTransport{
        public int $calls=0;public ?string $digest=null;
        public function send(string $address,string $subject,string $body):string{
            if(!str_ends_with($address,'@example.invalid')||!preg_match('~https://celebritte\.com/mail-preferences-lab#([a-f0-9]{64})~D',$body,$m))throw new RuntimeException('Unexpected synthetic Remember mail');
            $this->digest=\Celebritte\Identity\Credentials::tokenDigest($m[1]);++$this->calls;return 'accepted';
        }
    };
    $suppression=new PdoOrganizerMailSuppression($link);
    $mail=new UnsubscribeLinkMailTransport($transport,new PdoOrganizerUnsubscribe($link),$suppression);
    $worker=new OrganizerOutboxWorker($sender,new SuppressedOrganizerRecipient($sender,$suppression),$mail,true);
    $result=$worker->run(1);
    expect($result['claimed']===1&&$result['accepted']===1&&$transport->calls===1&&is_string($transport->digest));
    expect($worker->run(1)['claimed']===0&&$transport->calls===1&&!$queue->hasDue());
    $q=$db->prepare('SELECT email_digest,TIMESTAMPDIFF(DAY,issued_at,expires_at) AS ttl FROM organizer_mail_unsubscribe_tokens WHERE token_digest=?');
    expect($q->execute([$transport->digest]));$token=$q->fetch(PDO::FETCH_ASSOC);
    expect(is_array($token)&&$token['email_digest']===hash('sha256',$row['email_key'],true)&&(int)$token['ttl']===90);
    $stage='denials';
    foreach([$delivery,$link] as $pdo){
        foreach(['SELECT password_hash FROM users LIMIT 0','SELECT payload_json FROM event_revisions LIMIT 0','UPDATE organizer_remember_consent SET enabled=0 WHERE 1=0','UPDATE organizer_remember_delivery SET occurrence_id=occurrence_id WHERE 1=0','DELETE FROM organizer_remember_delivery WHERE 1=0','UPDATE organizer_mail_suppression SET blocked=0 WHERE 1=0'] as $sql)denied($pdo,$sql);
        expect(!$pdo->inTransaction());
    }
    denied($delivery,'SELECT token_digest FROM organizer_mail_unsubscribe_tokens LIMIT 0');
    denied($link,'DELETE FROM organizer_mail_unsubscribe_tokens WHERE 1=0');
    denied($link,'UPDATE organizer_mail_unsubscribe_tokens SET expires_at=expires_at WHERE 1=0');
    $scanPdo=$connections['remember_scan'];
    foreach(['SELECT email_key FROM users LIMIT 0','SELECT rule_json FROM organizer_remember_rule_revisions LIMIT 0','UPDATE organizer_remember_delivery SET state=state WHERE 1=0','UPDATE organizer_remember_consent SET enabled=0 WHERE 1=0','DELETE FROM organizer_remember_scan WHERE 1=0'] as $sql)denied($scanPdo,$sql);
    $ok=true;
}catch(Throwable){fwrite(STDERR,"Remember queue restricted lab not confirmed at ".$stage."; assertion ".($n+1)."; discard isolated schema\n");}
finally{if($held&&$db instanceof PDO){try{$q=$db->prepare('SELECT RELEASE_LOCK(?)');if(!$q->execute([$lock])||(int)$q->fetchColumn()!==1)$ok=false;}catch(Throwable){$ok=false;}}}
if(!$ok)exit(1);
echo "REMEMBER_QUEUE_RESTRICTED_DB_LAB_OK; $n assertions; synthetic transport, no real SMTP or production approval\n";
