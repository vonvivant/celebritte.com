<?php
declare(strict_types=1);
// Destructive-by-design lab setup/fixtures. No production, no DROP, no cleanup or retry.
if (PHP_SAPI!=='cli') { http_response_code(404); exit(1); }
ini_set('display_errors','0'); ini_set('zend.exception_ignore_args','1');
$mode=$argv[1]??'';
if (($argv[2]??'')!=='--disposable' || !(($mode==='prepare'&&$argc===5)||($mode==='exercise'&&$argc===6))) {
    fwrite(STDERR,"Usage: mariadb-lab.php prepare --disposable MIGRATION_DB_CONFIG WEB_ROOT\n       mariadb-lab.php exercise --disposable FIXTURE_DB_CONFIG LOGIN_DB_CONFIG WEB_ROOT\n"); exit(2);
}
use Celebritte\Infrastructure\{DatabaseConfig,MariaDbLab,MigrationPlan,MigrationRunner,PdoMigrationBackend,PdoSchemaTopology,PdoSchemaColumns,PdoSchemaIntegrity,PdoSchemaSecurity};
use Celebritte\Identity\{Credentials,PasswordSession,PdoPasswordSessionStore};
$stage='load';
try {
    $root=dirname(__DIR__);
    require_once $root.'/src/identity-runtime.php';
    foreach (['MariaDbLab','MigrationPlan','MigrationRunner','PdoMigrationBackend','SchemaTopology','PdoSchemaTopology','SchemaColumns','PdoSchemaColumns','SchemaIntegrity','PdoSchemaIntegrity','SchemaSecurity','PdoSchemaSecurity'] as $file) { require_once $root.'/src/Infrastructure/'.$file.'.php'; }
    $web=$argv[$argc-1]; $config=DatabaseConfig::load($argv[3],$web,$root);
    $stage='target'; MariaDbLab::target($config->database);
    $login=null;
    if ($mode==='exercise') {
        $login=DatabaseConfig::load($argv[4],$web,$root);
        if ($config->host!==$login->host || $config->port!==$login->port || $config->database!==$login->database || realpath($argv[3])===realpath($argv[4])) { throw new RuntimeException('Separate lab configurations required'); }
    }
    $stage='connect'; $db=$config->connect();
    if ($db->query('SELECT DATABASE()')->fetchColumn()!==$config->database || !str_contains((string)$db->query('SELECT VERSION()')->fetchColumn(),'MariaDB')) { throw new RuntimeException('Unexpected lab server'); }
    $stage='objects'; PdoSchemaSecurity::objects($db);
    $inventory=MigrationPlan::inventory($root.'/database/migrations');
    if ($mode==='prepare') {
        $stage='empty-schema';
        if ((string)$db->query('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE()')->fetchColumn()!=='0') { throw new RuntimeException('Fresh schema required'); }
        $stage='migration'; $sql=file_get_contents($root.'/database/migrations/001_identity_tenancy.sql');
        if (!is_string($sql) || !$sql) { throw new RuntimeException('Migration source unavailable'); }
        $runner=new MigrationRunner(new PdoMigrationBackend($db));
        if (!$runner->run($sql)) { throw new RuntimeException('Initial migration not applied'); }
        // Deliberate second execution only after confirmed success; never retry after failure.
        if ($runner->run($sql)) { throw new RuntimeException('Migration idempotence failed'); }
    }
    $stage='schema-audit'; PdoSchemaTopology::verify($db); PdoSchemaColumns::verify($db); PdoSchemaIntegrity::verify($db,$inventory);
    $stage='empty-data'; $counts=[];
    foreach (MariaDbLab::TABLES as $table) { $counts[$table]=$db->query('SELECT COUNT(*) FROM '.$table)->fetchColumn(); }
    MariaDbLab::emptyApplication($counts);
    if ($mode==='prepare') { echo "LAB_PREPARED; provision separate fixture/login accounts before exercise\n"; exit(0); }
    $stage='login-grants'; $sessionDb=$login->connect();
    if ($db->query('SELECT CURRENT_USER()')->fetchColumn()===$sessionDb->query('SELECT CURRENT_USER()')->fetchColumn()) { throw new RuntimeException('Separate accounts required'); }
    PdoSchemaSecurity::login($sessionDb,$config->database);
    $stage='negative-grants';
    // Zero-row statements must be denied by the server, not merely return zero rows.
    MariaDbLab::expectError(fn()=>$sessionDb->exec('UPDATE users SET state=state WHERE 1=0'),1142);
    MariaDbLab::expectError(fn()=>$sessionDb->query('SELECT token_digest FROM identity_tokens WHERE 1=0'),1142);
    $stage='seed'; $id=random_bytes(16); $email='lab-'.bin2hex(random_bytes(12)).'@example.invalid'; $password=bin2hex(random_bytes(32));
    $hash=Credentials::hashPassword($password); $dummy=Credentials::hashPassword(bin2hex(random_bytes(32)));
    $seed=$db->prepare("INSERT INTO users (id,email_key,password_hash,email_verified_at,state,locale,created_at) VALUES (?,?,?,UTC_TIMESTAMP(6),'ACTIVE','es',UTC_TIMESTAMP(6))");
    $seed->execute([$id,$email,$hash]); if ($seed->rowCount()!==1) { throw new RuntimeException('Fixture not confirmed'); }
    $stage='constraint-enforcement';
    // A valid user and an invalid expiry test CHECK; a missing user and valid expiry test FK.
    if (!$db->beginTransaction()) { throw new RuntimeException('Lab transaction unavailable'); }
    try {
        $stmt=$db->prepare('INSERT INTO sessions (token_digest,user_id,created_at,expires_at) VALUES (?,?,UTC_TIMESTAMP(6),UTC_TIMESTAMP(6))');
        MariaDbLab::expectError(fn()=>$stmt->execute([random_bytes(32),$id]),4025);
        $absent=random_bytes(16); while ($absent===$id) { $absent=random_bytes(16); }
        $stmt=$db->prepare('INSERT INTO sessions (token_digest,user_id,created_at,expires_at) VALUES (?,?,UTC_TIMESTAMP(6),UTC_TIMESTAMP(6)+INTERVAL 1 HOUR)');
        MariaDbLab::expectError(fn()=>$stmt->execute([random_bytes(32),$absent]),1452);
    } finally { if (!$db->inTransaction()||!$db->rollBack()) { throw new RuntimeException('Lab rollback not confirmed'); } }
    $stage='login'; $service=new PasswordSession(new PdoPasswordSessionStore($sessionDb),$dummy);
    if ($service->login($email,'incorrect synthetic password')!==null || (string)$db->query('SELECT COUNT(*) FROM sessions')->fetchColumn()!=='0') { throw new RuntimeException('Wrong password accepted'); }
    $token=$service->login($email,$password);
    if ($token===null || $service->resolve($token)!==bin2hex($id)) { throw new RuntimeException('Session issue/resolve failed'); }
    $stage='stored-session'; $row=$db->query('SELECT token_digest,user_id,revoked_at,TIMESTAMPDIFF(SECOND,created_at,expires_at) AS ttl FROM sessions')->fetchAll(PDO::FETCH_ASSOC);
    if (count($row)!==1 || $row[0]['token_digest']!==Credentials::tokenDigest($token) || $row[0]['user_id']!==$id || $row[0]['revoked_at']!==null || (string)$row[0]['ttl']!=='43200') { throw new RuntimeException('Stored session differs'); }
    $stage='logout'; $service->logout($token); $service->logout($token);
    if ($service->resolve($token)!==null || (string)$db->query('SELECT COUNT(*) FROM sessions WHERE revoked_at IS NOT NULL')->fetchColumn()!=='1') { throw new RuntimeException('Revocation failed'); }
    echo "LAB_EXERCISE_OK; synthetic rows retained; no production approval\n";
} catch (Throwable) {
    // Stage names are fixed strings. Never expose provider errors, hashes, passwords or tokens.
    fwrite(STDERR,"MariaDB lab not confirmed at ".$stage."; inspect isolated database offline, do not retry or deploy\n"); exit(1);
}
