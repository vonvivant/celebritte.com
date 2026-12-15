<?php
declare(strict_types=1);

// Real SQL worker under a column-restricted role. Synthetic transport only; never open SMTP.
if(PHP_SAPI!=='cli'){http_response_code(404);exit(1);}
ini_set('display_errors','0');ini_set('log_errors','0');ini_set('zend.exception_ignore_args','1');
if($argc!==6||$argv[1]!=='--disposable'){fwrite(STDERR,"Usage: organizer-worker-db-lab.php --disposable FIXTURE WORKER LINK_WORKER WEB_ROOT\n");exit(2);}
use Celebritte\Infrastructure\{DatabaseConfig,MariaDbLab,PdoSchemaSecurity};
use Celebritte\Event\{NotificationIntent,PdoOrganizerOutbox,PdoOrganizerNotificationConsent,PdoOrganizerMailSuppression,SuppressedOrganizerRecipient,OrganizerOutboxWorker,OrganizerMailTransport};
$n=0;$stage='load';$db=null;$held=false;$lock=null;$ok=false;
function expect(bool $ok):void{global $n;if(!$ok)throw new RuntimeException('Worker assertion failed');++$n;}
function denied(PDO $pdo,string $sql):void{
    try{$pdo->exec($sql);}catch(PDOException $e){expect(in_array((int)($e->errorInfo[1]??0),[1044,1142,1143],true));return;}
    throw new RuntimeException('Unexpected SQL grant');
}
try{
    $root=dirname(__DIR__);require_once $root.'/src/organizer-runtime.php';
    foreach(['MariaDbLab','SchemaSecurity','PdoSchemaSecurity'] as $class)require_once $root.'/src/Infrastructure/'.$class.'.php';
    $cfg=DatabaseConfig::load($argv[2],$argv[5],$root);$worker=DatabaseConfig::load($argv[3],$argv[5],$root);MariaDbLab::target($cfg->database);
    $linkCfg=DatabaseConfig::load($argv[4],$argv[5],$root);
    expect($linkCfg->host===$cfg->host&&$linkCfg->port===$cfg->port&&$linkCfg->database===$cfg->database);
    expect($cfg->host===$worker->host&&$cfg->port===$worker->port&&$cfg->database===$worker->database);
    $db=$cfg->connect();$pdo=$worker->connect();
    expect($db->query('SELECT DATABASE()')->fetchColumn()===$cfg->database&&$pdo->query('SELECT DATABASE()')->fetchColumn()===$cfg->database);
    expect($db->query('SELECT CURRENT_USER()')->fetchColumn()!==$pdo->query('SELECT CURRENT_USER()')->fetchColumn());
    PdoSchemaSecurity::columnRole($pdo,'organizer_mail');expect(true);
    $rejected=false;try{PdoSchemaSecurity::columnRole($db,'organizer_mail');}catch(RuntimeException){$rejected=true;}expect($rejected);
    $lock='cele:'.substr(hash('sha256',$cfg->database),0,58);$s=$db->prepare('SELECT GET_LOCK(?,0)');expect($s->execute([$lock])&&(int)$s->fetchColumn()===1);$held=true;
    $stage='fixture';
    expect((int)$db->query("SELECT COUNT(*) FROM organizer_outbox WHERE state IN ('PENDING','LEASED')")->fetchColumn()===0);
    $row=$db->query("SELECT LOWER(HEX(e.workspace_id)) AS w,LOWER(HEX(e.id)) AS e,LOWER(HEX(u.id)) AS u,u.email_key AS address,u.email_verified_at AS verified FROM events e JOIN users u ON u.id=e.owner_user_id WHERE e.slug='lab' AND NOT EXISTS(SELECT 1 FROM organizer_mail_suppression b WHERE b.email_digest=UNHEX(SHA2(u.email_key,256)) AND b.blocked=1) LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    expect(is_array($row)&&str_ends_with($row['address'],'@example.invalid'));
    $q=$db->prepare('INSERT INTO organizer_notification_consent(workspace_id,event_id,recipient_id,email_digest,verified_at,enabled,enabled_at,version) VALUES(?,?,?,?,?,1,UTC_TIMESTAMP(6)-INTERVAL 1 MINUTE,1)');
    expect($q->execute([hex2bin($row['w']),hex2bin($row['e']),hex2bin($row['u']),hash('sha256',$row['address'],true),$row['verified']])&&$q->rowCount()===1);
    $intent=static function(string $kind='message.received')use($db,$row):string{
        $i=NotificationIntent::build($row['w'],$row['e'],bin2hex(random_bytes(16)),$row['u'],$kind,'pt');
        $q=$db->prepare('INSERT INTO organizer_outbox(dedupe_key,workspace_id,event_id,occurrence_id,recipient_id,kind,locale,available_at,created_at) VALUES(?,?,?,?,?,?,?,UTC_TIMESTAMP(6),UTC_TIMESTAMP(6))');
        expect($q->execute([hex2bin($i['key']),hex2bin($i['workspaceId']),hex2bin($i['eventId']),hex2bin($i['occurrenceId']),hex2bin($i['recipientId']),$i['kind'],$i['locale']])&&$q->rowCount()===1);
        return $i['key'];
    };
    $state=static function(string $key)use($db):array{
        $q=$db->prepare('SELECT state,attempts,lease_generation,available_at,lease_until FROM organizer_outbox WHERE dedupe_key=?');expect($q->execute([hex2bin($key)]));return $q->fetch(PDO::FETCH_ASSOC);
    };
    $mail=new class implements OrganizerMailTransport{
        public int $calls=0;public string $outcome='accepted';
        public function send(string $address,string $subject,string $body):string{
            if(!str_ends_with($address,'@example.invalid')||!str_contains($body,'https://celebritte.com/')||!str_contains($subject,'Celebritte'))throw new RuntimeException('Unexpected synthetic recipient');
            ++$this->calls;return $this->outcome;
        }
    };
    $store=new PdoOrganizerOutbox($pdo);$resolver=new SuppressedOrganizerRecipient(new PdoOrganizerNotificationConsent($pdo,true),new PdoOrganizerMailSuppression($pdo));
    $service=new OrganizerOutboxWorker($store,$resolver,$mail);
    $stage='accepted';$key=$intent();$r=$service->run(1);$s=$state($key);
    expect($r['accepted']===1&&$r['claimed']===1&&$mail->calls===1&&$s['state']==='SENT'&&(int)$s['attempts']===1&&$s['lease_until']===null);
    expect($service->run(1)['claimed']===0&&$mail->calls===1);
    $stage='transient';$key=$intent();$mail->outcome='transient_failure';$r=$service->run(1);$s=$state($key);
    expect($r['transient_failure']===1&&$s['state']==='PENDING'&&$s['available_at']!==null&&$s['lease_until']===null);
    expect($service->run(1)['claimed']===0&&$mail->calls===2);
    $q=$db->prepare('UPDATE organizer_outbox SET available_at=UTC_TIMESTAMP(6) WHERE dedupe_key=?');expect($q->execute([hex2bin($key)])&&$q->rowCount()===1);
    $mail->outcome='uncertain';$r=$service->run(1);$s=$state($key);
    expect($r['uncertain']===1&&$s['state']==='AMBIGUOUS'&&(int)$s['attempts']===2&&(int)$s['lease_generation']===2);
    expect($service->run(1)['claimed']===0&&$mail->calls===3);
    $stage='expired';$key=$intent();$lease=$store->claim();expect($lease!==null&&$lease['key']===$key);
    $q=$db->prepare('UPDATE organizer_outbox SET lease_until=UTC_TIMESTAMP(6)-INTERVAL 1 SECOND WHERE dedupe_key=?');expect($q->execute([hex2bin($key)])&&$q->rowCount()===1);
    expect(!$store->complete($key,$lease['generation'],$lease['attempt'],'accepted'));
    $r=$service->run(1);expect($r['quarantined']===1&&$r['claimed']===0&&$state($key)['state']==='AMBIGUOUS'&&$mail->calls===3);
    $stage='suppressed';$key=$intent();$suppression=new PdoOrganizerMailSuppression($db);expect($suppression->block(PdoOrganizerMailSuppression::digest($row['address']),'operator')==='BLOCKED');
    $r=$service->run(1);expect($r['suppressed']===1&&$state($key)['state']==='SUPPRESSED'&&$mail->calls===3);
    $stage='link-worker';
    // The first recipient is now suppressed. Use a synthetic address and prove issuance independently
    // without delivering another message. The link role can issue but cannot consume or purge tokens.
    require_once $root.'/src/publication-runtime.php';
    $links=$linkCfg->connect();expect($links->query('SELECT CURRENT_USER()')->fetchColumn()!==$pdo->query('SELECT CURRENT_USER()')->fetchColumn());
    PdoSchemaSecurity::columnRole($links,'organizer_mail_links');expect(true);
    $rejected=false;try{PdoSchemaSecurity::columnRole($links,'organizer_mail');}catch(RuntimeException){$rejected=true;}expect($rejected);
    $rejected=false;try{PdoSchemaSecurity::columnRole($pdo,'organizer_mail_links');}catch(RuntimeException){$rejected=true;}expect($rejected);
    $address='synthetic-links@example.invalid';
    $inner=new class implements OrganizerMailTransport{
        public int $calls=0;public ?string $digest=null;
        public function send(string $address,string $subject,string $body):string{
            if(!preg_match('~https://celebritte\.com/mail-preferences-lab#([a-f0-9]{64})~D',$body,$m))throw new RuntimeException('Missing synthetic unsubscribe link');
            $this->digest=\Celebritte\Identity\Credentials::tokenDigest($m[1]);++$this->calls;return 'accepted';
        }
    };
    $decorated=new \Celebritte\Event\UnsubscribeLinkMailTransport($inner,new \Celebritte\Event\PdoOrganizerUnsubscribe($links),new PdoOrganizerMailSuppression($links));
    expect($decorated->send($address,'Synthetic','Synthetic')==='accepted'&&$inner->calls===1&&is_string($inner->digest));
    $q=$db->prepare('SELECT email_digest,TIMESTAMPDIFF(DAY,issued_at,expires_at) AS ttl FROM organizer_mail_unsubscribe_tokens WHERE token_digest=?');
    expect($q->execute([$inner->digest]));$tokenRow=$q->fetch(PDO::FETCH_ASSOC);
    expect(is_array($tokenRow)&&$tokenRow['email_digest']===hex2bin(PdoOrganizerMailSuppression::digest($address))&&(int)$tokenRow['ttl']===90);
    expect($suppression->block(PdoOrganizerMailSuppression::digest($address),'operator')==='BLOCKED');
    expect($decorated->send($address,'Synthetic','Synthetic')==='suppressed'&&$inner->calls===1);
    foreach(['DELETE FROM organizer_mail_unsubscribe_tokens WHERE 1=0','UPDATE organizer_mail_unsubscribe_tokens SET expires_at=expires_at WHERE 1=0','UPDATE organizer_mail_suppression SET blocked=0 WHERE 1=0'] as $sql)denied($links,$sql);
    denied($pdo,'SELECT token_digest FROM organizer_mail_unsubscribe_tokens LIMIT 0');
    $stage='denials';
    foreach(['SELECT password_hash FROM users LIMIT 0','SELECT * FROM sessions LIMIT 0','SELECT body FROM organizer_inbox LIMIT 0','UPDATE users SET state=state WHERE 1=0','UPDATE organizer_outbox SET recipient_id=recipient_id WHERE 1=0','UPDATE organizer_notification_consent SET enabled=0 WHERE 1=0','UPDATE organizer_mail_suppression SET blocked=0 WHERE 1=0','DELETE FROM organizer_outbox WHERE 1=0'] as $sql)denied($pdo,$sql);
    expect(!$pdo->inTransaction());$ok=true;
}catch(Throwable){fwrite(STDERR,"Organizer worker lab not confirmed at ".$stage."; assertion ".($n+1)."; discard isolated schema\n");}
finally{if($held&&$db instanceof PDO){try{$s=$db->prepare('SELECT RELEASE_LOCK(?)');if(!$s->execute([$lock])||(int)$s->fetchColumn()!==1)$ok=false;}catch(Throwable){$ok=false;}}}
if(!$ok)exit(1);
echo "ORGANIZER_RESTRICTED_WORKER_DB_LAB_OK; $n assertions; synthetic transport, no SMTP or production approval\n";
