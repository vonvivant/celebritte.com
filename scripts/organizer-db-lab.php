<?php
declare(strict_types=1);
// MUTATING disposable exercise; never use on shared hosting or production. No cleanup or retry.
if (PHP_SAPI!=='cli') { http_response_code(404); exit(1); }
ini_set('display_errors','0'); ini_set('zend.exception_ignore_args','1');
if ($argc!==4 || ($argv[1]??'')!=='--disposable') { fwrite(STDERR,"Usage: organizer-db-lab.php --disposable DB_CONFIG WEB_ROOT\n"); exit(2); }
use Celebritte\Infrastructure\{DatabaseConfig,MariaDbLab,MigrationPlan,PdoSchemaTopology,PdoSchemaColumns,PdoSchemaIntegrity,PdoSchemaSecurity};
use Celebritte\Event\{PdoOrganizerBackend,PdoOrganizerReadStore,PdoOrganizerRsvpWriter,PdoOrganizerContentWriter,PdoOrganizerOutbox,PdoOrganizerNotificationConsent,PdoOwnerEvents,PdoOrganizerMailSuppression,PdoOrganizerUnsubscribe,SuppressedOrganizerRecipient};
$stage='load'; $db=null; $lock=null; $held=false;
function expect(bool $value): void { if (!$value) throw new RuntimeException('Lab assertion failed'); }
function run(PDO $db,string $sql,array $params): void { $stmt=$db->prepare($sql); expect($stmt->execute($params) && $stmt->rowCount()===1); }
try {
    $root=dirname(__DIR__);
    require_once $root.'/src/organizer-runtime.php';
    foreach (['MariaDbLab','MigrationPlan','SchemaTopology','PdoSchemaTopology','SchemaColumns','PdoSchemaColumns','SchemaIntegrity','PdoSchemaIntegrity','SchemaSecurity','PdoSchemaSecurity'] as $class) require_once $root.'/src/Infrastructure/'.$class.'.php';
    $config=DatabaseConfig::load($argv[2],$argv[3],$root); MariaDbLab::target($config->database);
    $stage='connect'; $db=$config->connect();
    expect($db->query('SELECT DATABASE()')->fetchColumn()===$config->database && str_contains((string)$db->query('SELECT VERSION()')->fetchColumn(),'MariaDB'));
    $stage='lock'; $lock='cele:'.substr(hash('sha256',$config->database),0,58);
    $stmt=$db->prepare('SELECT GET_LOCK(?,0)'); $stmt->execute([$lock]); expect((int)$stmt->fetchColumn()===1); $held=true;
    $stage='base-audit'; PdoSchemaSecurity::objects($db); PdoSchemaTopology::verify($db); PdoSchemaColumns::verify($db);
    PdoSchemaIntegrity::verify($db,MigrationPlan::inventory($root.'/database/migrations'));
    $counts=[]; foreach (MariaDbLab::TABLES as $table) $counts[$table]=$db->query('SELECT COUNT(*) FROM '.$table)->fetchColumn();
    MariaDbLab::emptyApplication($counts);
    $stage='draft-source'; $sql=file_get_contents($root.'/database/drafts/002_organizer.sql');
    // Pin the Git blob of the lab draft; this is not an approved migration or schema acceptance.
    expect(is_string($sql) && sha1('blob '.strlen($sql)."\0".$sql)==='f981299ced7096161ad4b7f9d17fa1d488607cd3');
    $tables=['organizer_settings','organizer_invitations','organizer_schedule','organizer_wishlist','organizer_inbox','organizer_outbox'];
    $statements=array_map('trim',explode(';',(string)preg_replace('/^--[^\r\n]*(?:\r?\n|$)/m','',$sql)));
    expect(array_pop($statements)==='' && count($statements)===count($tables));
    foreach ($statements as $i=>$statement) expect(str_starts_with($statement,'CREATE TABLE '.$tables[$i].' ('));
    $stage='draft-ddl'; foreach ($statements as $statement) expect($db->exec($statement)!==false);
    $stage='consent-draft'; $consentSql=file_get_contents($root.'/database/drafts/003_organizer_notification_consent.sql');
    expect(is_string($consentSql) && sha1('blob '.strlen($consentSql)."\0".$consentSql)==='9ee1d349e4cf7488862c6b8a438ff82be3d3113c');
    $consentStatements=array_map('trim',explode(';',(string)preg_replace('/^--[^\r\n]*(?:\r?\n|$)/m','',$consentSql)));
    expect(array_pop($consentStatements)==='' && count($consentStatements)===1 && str_starts_with($consentStatements[0],'CREATE TABLE organizer_notification_consent ('));
    expect($db->exec($consentStatements[0])!==false);
    $stage='money-draft'; $moneySql=file_get_contents($root.'/database/drafts/004_organizer_money_goals.sql');
    expect(is_string($moneySql) && sha1('blob '.strlen($moneySql)."\0".$moneySql)==='0cd19f30c4e46fd080cd085d1c4e269fbcaad7b4');
    $moneyStatements=array_map('trim',explode(';',(string)preg_replace('/^--[^\r\n]*(?:\r?\n|$)/m','',$moneySql)));
    expect(array_pop($moneyStatements)==='' && count($moneyStatements)===1 && str_starts_with($moneyStatements[0],'CREATE TABLE organizer_money_goal_revisions ('));
    expect($db->exec($moneyStatements[0])!==false);
    $stage='optional-mail-drafts';
    foreach ([
        ['024_organizer_mail_suppression.sql','e05b90bbaba9a6302c144fa9a8a830902966b84c','organizer_mail_suppression'],
        ['025_organizer_mail_unsubscribe.sql','36c827c7515edd955fb0ddde21d5ee4d4cd51355','organizer_mail_unsubscribe_tokens'],
        ['026_guest_invitation_mail.sql','c4e49aebccf21ceb0f1bd10ca4036efd9c38e3aa','guest_invitation_mail_attempts'],
    ] as [$name,$hash,$table]) {
        $draft=file_get_contents($root.'/database/drafts/'.$name);
        expect(is_string($draft)&&sha1('blob '.strlen($draft)."\0".$draft)===$hash);
        $parts=array_map('trim',explode(';',(string)preg_replace('/^--[^\r\n]*(?:\r?\n|$)/m','',$draft)));
        expect(array_pop($parts)===''&&count($parts)===1&&str_starts_with($parts[0],'CREATE TABLE '.$table.' ('));
        expect($db->exec($parts[0])!==false);
    }
    $stage='fixtures'; $accounts=[];
    foreach (['a','b'] as $name) {
        [$u,$w,$e]=[random_bytes(16),random_bytes(16),random_bytes(16)]; $digest=random_bytes(32);
        run($db,"INSERT INTO users (id,email_key,email_verified_at,state,locale,created_at) VALUES (?,?,UTC_TIMESTAMP(6),'ACTIVE','es',UTC_TIMESTAMP(6))",[$u,'lab-'.bin2hex($u).'@example.invalid']);
        run($db,'INSERT INTO workspaces (id,created_at) VALUES (?,UTC_TIMESTAMP(6))',[$w]);
        run($db,"INSERT INTO memberships (workspace_id,user_id,role,state,created_at) VALUES (?,?,'OWNER','ACTIVE',UTC_TIMESTAMP(6))",[$w,$u]);
        run($db,"INSERT INTO events (id,workspace_id,owner_user_id,slug,title,created_at) VALUES (?,?,?,'lab','Evento sintético',UTC_TIMESTAMP(6))",[$e,$w,$u]);
        run($db,'INSERT INTO sessions (token_digest,user_id,created_at,expires_at) VALUES (?,?,UTC_TIMESTAMP(6),UTC_TIMESTAMP(6)+INTERVAL 1 HOUR)',[$digest,$u]);
        $accounts[$name]=[$digest,bin2hex($w),bin2hex($e)];
    }
    $stage='second-connection'; $second=$config->connect();
    expect($db->query('SELECT CONNECTION_ID()')->fetchColumn()!==$second->query('SELECT CONNECTION_ID()')->fetchColumn());
    $backend=static fn(PDO $p)=>new PdoOrganizerBackend(new PdoOrganizerReadStore($p,true,true,false,false,false,false,true),new PdoOrganizerRsvpWriter($p),new PdoOrganizerContentWriter($p,true,true));
    $a=$backend($db); $b=$backend($second); $scope=$accounts['a']; $other=$accounts['b'];
    $i=bin2hex(random_bytes(16)); $s=bin2hex(random_bytes(16)); $g=bin2hex(random_bytes(16));
    $stage='event-management';
    $events=new PdoOwnerEvents($db); $events2=new PdoOwnerEvents($second);
    $created=$events->createEvent($scope[0],$scope[1],'segundo','Segundo evento');
    expect($created['result']==='CREATED' && $created['version']==='1');
    $createdId=$created['id'];
    expect(count($events2->listEvents($scope[0],$scope[1]))===2 && $events2->listEvents($other[0],$scope[1])===null);
    expect($events2->createEvent($scope[0],$scope[1],'segundo','Otro')['result']==='CONFLICT');
    expect($events2->editDraft($other[0],$scope[1],$createdId,'archive',1,[])==='DENIED');
    expect($events2->editDraft($scope[0],$scope[1],$createdId,'update',1,['slug'=>'segundo-editado','title'=>'Segundo editado'])==='UPDATED');
    expect($events->editDraft($scope[0],$scope[1],$createdId,'archive',1,[])==='CONFLICT');
    expect($events->editDraft($scope[0],$scope[1],$createdId,'archive',2,[])==='ARCHIVED');
    expect($events2->editDraft($scope[0],$scope[1],$createdId,'update',3,['slug'=>'otro','title'=>'Otro'])==='DENIED');
    $archived=array_values(array_filter($events2->listEvents($scope[0],$scope[1]),static fn($row)=>$row['id']===$createdId));
    expect(count($archived)===1 && $archived[0]['lifecycle']==='ARCHIVED' && $archived[0]['visibility']==='PRIVATE' && $archived[0]['version']==='3');
    expect($events2->editDraft($other[0],$scope[1],$createdId,'restore',3,[])==='DENIED');
    expect($events2->editDraft($scope[0],$scope[1],$createdId,'restore',2,[])==='CONFLICT');
    expect($events->editDraft($scope[0],$scope[1],$createdId,'restore',3,[])==='RESTORED');
    expect($events2->editDraft($scope[0],$scope[1],$createdId,'restore',4,[])==='DENIED');
    expect($events->editDraft($scope[0],$scope[1],$createdId,'archive',4,[])==='ARCHIVED');
    $stage='owner-crud';
    expect($a->editContent(...[...$scope,$scope[2],'settings','create',0,['guestTarget'=>5,'shareWishes'=>false]])==='CREATED');
    expect($b->editContent(...[...$scope,$scope[2],'settings','create',0,['guestTarget'=>6,'shareWishes'=>true]])==='CONFLICT');
    expect($b->editContent($other[0],$scope[1],$scope[2],$scope[2],'settings','update',1,['guestTarget'=>6,'shareWishes'=>true])==='DENIED');
    expect($a->editContent(...[...$scope,$scope[2],'settings','update',1,['guestTarget'=>5,'shareWishes'=>true]])==='UPDATED');
    expect($a->editContent(...[...$scope,$i,'invitation','create',0,['capacity'=>3]])==='CREATED');
    expect($b->editContent(...[...$other,$i,'invitation','update',1,['capacity'=>2]])==='DENIED');
    expect($b->dashboard($other[0],$scope[1],$scope[2])===null);
    expect($a->editContent(...[...$scope,$s,'schedule','create',0,['title'=>'Recepción','start'=>'2027-01-01T18:00:00Z','end'=>'2027-01-01T19:00:00Z','visibility'=>'private']])==='CREATED');
    expect($a->editContent(...[...$scope,$g,'wishlist','create',0,['title'=>'Libro','description'=>'','quantity'=>1,'priority'=>3,'status'=>'desired','visibility'=>'private','link'=>null]])==='CREATED');
    expect($a->rsvp(...[...$scope,$i,1,'confirmed',2])==='UPDATED');
    expect($b->rsvp(...[...$scope,$i,1,'declined',0])==='CONFLICT');
    expect($b->editContent(...[...$scope,$i,'invitation','update',2,['capacity'=>1]])==='LIMIT');
    $dashboard=$a->dashboard(...$scope); expect($dashboard!==null && $dashboard['rsvp']['confirmed']===2 && $dashboard['invitations'][0]['version']==='2');
    expect($dashboard['settings']===['guestTarget'=>5,'shareWishes'=>true,'version'=>'2'] && $dashboard['guestGoal']['basisPoints']===4000);
    expect(count($dashboard['schedule']['items'])===1 && count($dashboard['wishlist'])===1);
    $stage='constraints';
    MariaDbLab::expectError(fn()=>run($db,'INSERT INTO organizer_invitations (workspace_id,event_id,id,capacity) VALUES (?,?,?,?)',[hex2bin($other[1]),hex2bin($scope[2]),random_bytes(16),1]),1452);
    $stage='outbox'; $out=new PdoOrganizerOutbox($db); $out2=new PdoOrganizerOutbox($second);
    $lease=$out->claim(); expect($lease!==null && $lease['eventId']===$scope[2] && $lease['attempt']===1);
    expect($out2->claim()===null && $out2->eligible($lease['key'],$lease['generation'],$lease['attempt']));
    // Synthetic acceptance only: no SMTP provider is contacted.
    expect($out->complete($lease['key'],$lease['generation'],$lease['attempt'],'accepted'));
    expect(!$out2->complete($lease['key'],$lease['generation'],$lease['attempt'],'accepted'));
    $stage='consent'; $resolver=new PdoOrganizerNotificationConsent($second,true);
    expect($a->dashboard(...$scope)['notifications']===['enabled'=>false,'version'=>'0']);
    expect($b->editContent($other[0],$scope[1],$scope[2],$scope[2],'notifications','create',0,['enabled'=>true])==='DENIED');
    expect($a->rsvp(...[...$scope,$i,2,'declined',0])==='UPDATED');
    $beforeOptIn=$out->claim(); expect($beforeOptIn!==null && $resolver->resolve($beforeOptIn)===null);
    expect($a->editContent(...[...$scope,$scope[2],'notifications','create',0,['enabled'=>true]])==='CREATED');
    expect($b->editContent(...[...$scope,$scope[2],'notifications','create',0,['enabled'=>true]])==='CONFLICT');
    expect($resolver->resolve($beforeOptIn)===null);
    expect($out->complete($beforeOptIn['key'],$beforeOptIn['generation'],$beforeOptIn['attempt'],'suppressed'));
    expect($a->dashboard(...$scope)['notifications']===['enabled'=>true,'version'=>'1']);
    usleep(2000);
    expect($a->rsvp(...[...$scope,$i,3,'confirmed',1])==='UPDATED');
    $afterOptIn=$out->claim(); expect($afterOptIn!==null && str_ends_with($resolver->resolve($afterOptIn)??'','@example.invalid'));
    expect($b->editContent(...[...$scope,$scope[2],'notifications','update',1,['enabled'=>false]])==='UPDATED');
    expect($resolver->resolve($afterOptIn)===null);
    expect($out->complete($afterOptIn['key'],$afterOptIn['generation'],$afterOptIn['attempt'],'suppressed'));
    expect($a->editContent(...[...$scope,$scope[2],'notifications','update',2,['enabled'=>true]])==='UPDATED');
    usleep(2000);
    expect($a->rsvp(...[...$scope,$i,4,'confirmed',2])==='UPDATED');
    $changed=$out->claim(); expect($changed!==null && $resolver->resolve($changed)!==null);
    run($db,'UPDATE users SET email_verified_at=UTC_TIMESTAMP(6) WHERE id=?',[hex2bin($changed['recipientId'])]);
    expect($resolver->resolve($changed)===null && $a->dashboard(...$scope)['notifications']===['enabled'=>false,'version'=>'3']);
    expect($out->complete($changed['key'],$changed['generation'],$changed['attempt'],'suppressed'));
    $stage='optional-mail-suppression';
    expect($a->editContent(...[...$scope,$scope[2],'notifications','update',3,['enabled'=>true]])==='UPDATED');
    usleep(2000);
    expect($a->rsvp(...[...$scope,$i,5,'declined',0])==='UPDATED');
    $lease=$out->claim(); expect($lease!==null);
    $address=$resolver->resolve($lease);expect(is_string($address)&&str_ends_with($address,'@example.invalid'));
    $mailKey=PdoOrganizerMailSuppression::digest($address);
    $suppression=new PdoOrganizerMailSuppression($db);
    $secondSuppression=new PdoOrganizerMailSuppression($second);
    $wrapped=new SuppressedOrganizerRecipient($resolver,$secondSuppression);
    expect($wrapped->resolve($lease)===$address&&$a->dashboard(...$scope)['mailSuppressed']===false);
    expect($suppression->block($mailKey,'operator')==='BLOCKED');
    expect($resolver->resolve($lease)===null&&$wrapped->resolve($lease)===null&&$b->dashboard(...$scope)['mailSuppressed']===true);
    expect($b->dashboard(...$other)['mailSuppressed']===false);
    expect($secondSuppression->release($mailKey,1)==='RELEASED');
    expect($resolver->resolve($lease)===null&&$a->dashboard(...$scope)['mailSuppressed']===false);
    expect($out->complete($lease['key'],$lease['generation'],$lease['attempt'],'suppressed'));
    usleep(2000);
    expect($a->rsvp(...[...$scope,$i,6,'confirmed',1])==='UPDATED');
    $fresh=$out->claim();expect($fresh!==null&&$wrapped->resolve($fresh)===$address);
    $stage='external-unsubscribe';
    $issuer=new PdoOrganizerUnsubscribe($db);$receiver=new PdoOrganizerUnsubscribe($second);
    $token=$issuer->issue($address);
    $receiver->unsubscribe(bin2hex(random_bytes(32)));expect($wrapped->resolve($fresh)===$address);
    $receiver->unsubscribe($token);$receiver->unsubscribe($token);
    expect($suppression->status($mailKey)===['reason'=>'unsubscribe','blocked'=>true,'version'=>'3']);
    expect($secondSuppression->release($mailKey,3)==='DENIED');
    expect($resolver->resolve($fresh)===null&&$a->dashboard(...$scope)['mailSuppressed']===true);
    expect($out->complete($fresh['key'],$fresh['generation'],$fresh['attempt'],'suppressed'));
    $expired=bin2hex(random_bytes(32));$otherKey=PdoOrganizerMailSuppression::digest('unused@example.invalid');
    run($db,'INSERT INTO organizer_mail_unsubscribe_tokens (token_digest,email_digest,issued_at,expires_at) VALUES (?,?,UTC_TIMESTAMP(6)-INTERVAL 2 DAY,UTC_TIMESTAMP(6)-INTERVAL 1 DAY)',[\Celebritte\Identity\Credentials::tokenDigest($expired),hex2bin($otherKey)]);
    $receiver->unsubscribe($expired);expect($suppression->status($otherKey)['blocked']===false);
    expect($issuer->purgeExpired()===1);unset($address,$mailKey,$token,$expired);
    $stage='money-goals';
    $money=['currency'=>'ARS','fundTarget'=>100000,'fundDeclared'=>25000,'cardUnit'=>2000,'cardQuantity'=>100,'cardDeclared'=>210000,'cardBasis'=>'family'];
    expect($a->dashboard(...$scope)['moneyGoals']['version']==='0');
    expect($a->editContent(...[...$scope,$scope[2],'money-goals','create',0,$money])==='CREATED');
    expect($b->editContent($other[0],$scope[1],$scope[2],$scope[2],'money-goals','update',1,$money)==='DENIED');
    expect($b->editContent(...[...$scope,$scope[2],'money-goals','create',0,$money])==='CONFLICT');
    expect($b->editContent(...[...$scope,$scope[2],'money-goals','update',1,array_replace($money,['currency'=>'USD'])])==='CONFLICT');
    expect($b->editContent(...[...$scope,$scope[2],'money-goals','update',1,array_replace($money,['fundDeclared'=>50000])])==='UPDATED');
    $moneyView=$a->dashboard(...$scope)['moneyGoals'];
    expect($moneyView['version']==='2' && $moneyView['fundraising']['basisPoints']===5000 && $moneyView['cards']['surplus']===10000);
    expect($b->dashboard(...$other)['moneyGoals']['version']==='0');
    $audit=$db->prepare('SELECT version, fund_declared, actor_id, created_at FROM organizer_money_goal_revisions WHERE workspace_id=? AND event_id=? ORDER BY version');
    $audit->execute([hex2bin($scope[1]),hex2bin($scope[2])]); $rows=$audit->fetchAll(PDO::FETCH_ASSOC);
    expect(count($rows)===2 && (int)$rows[0]['fund_declared']===25000 && (int)$rows[1]['fund_declared']===50000 && $rows[0]['actor_id']===$rows[1]['actor_id']);
    $stage='revocation'; run($db,'UPDATE sessions SET revoked_at=UTC_TIMESTAMP(6) WHERE token_digest=?',[$scope[0]]);
    expect($b->dashboard(...$scope)===null && $b->rsvp(...[...$scope,$i,2,'declined',0])==='DENIED' && $b->editContent(...[...$scope,$scope[2],'money-goals','update',2,$money])==='DENIED');
    expect($b->editContent(...[...$scope,$s,'schedule','delete',1,[]])==='DENIED');
    $stage='unlock'; $stmt=$db->prepare('SELECT RELEASE_LOCK(?)'); $stmt->execute([$lock]); expect((int)$stmt->fetchColumn()===1); $held=false;
    echo "ORGANIZER_DB_LAB_OK; synthetic fixtures retained; no production approval\n";
} catch (Throwable) {
    if ($held && $db instanceof PDO) { try { $stmt=$db->prepare('SELECT RELEASE_LOCK(?)'); $stmt->execute([$lock]); } catch (Throwable) {} }
    fwrite(STDERR,"Organizer DB lab not confirmed at ".$stage."; inspect disposable schema offline, do not retry or deploy\n"); exit(1);
}
