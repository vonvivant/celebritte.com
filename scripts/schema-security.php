<?php
declare(strict_types=1);
// Offline read-only checks. The metadata auditor and login account must be separately provisioned.
if (PHP_SAPI!=='cli') { http_response_code(404); exit(1); }
ini_set('display_errors','0');
if ($argc!==4) { fwrite(STDERR,"Usage: php scripts/schema-security.php AUDIT_DB_CONFIG LOGIN_DB_CONFIG WEB_ROOT\n"); exit(2); }
foreach (['DatabaseConfig','SchemaSecurity','PdoSchemaSecurity'] as $file) { require_once __DIR__.'/../src/Infrastructure/'.$file.'.php'; }
try {
    $audit=\Celebritte\Infrastructure\DatabaseConfig::load($argv[1],$argv[3],dirname(__DIR__));
    $login=\Celebritte\Infrastructure\DatabaseConfig::load($argv[2],$argv[3],dirname(__DIR__));
    if ($audit->host!==$login->host || $audit->port!==$login->port || $audit->database!==$login->database || realpath($argv[1])===realpath($argv[2])) { throw new RuntimeException('Separate configurations for same database required'); }
    $a=$audit->connect(); $l=$login->connect();
    if ($a->query('SELECT CURRENT_USER()')->fetchColumn()===$l->query('SELECT CURRENT_USER()')->fetchColumn()) { throw new RuntimeException('Separate accounts required'); }
    \Celebritte\Infrastructure\PdoSchemaSecurity::objects($a);
    \Celebritte\Infrastructure\PdoSchemaSecurity::login($l,$login->database);
    echo "SCHEMA_SECURITY_CONTRACT_OK; visibility, inherited privileges and enforcement NOT verified\n";
} catch (Throwable) { fwrite(STDERR,"Schema security audit not confirmed\n"); exit(1); }
