<?php
declare(strict_types=1);
// Offline read-only audit; never run on production without explicit authorization.
if (PHP_SAPI!=='cli') { http_response_code(404); exit(1); }
ini_set('display_errors','0');
if ($argc!==3) { fwrite(STDERR,"Usage: php scripts/schema-integrity.php PRIVATE_DB_CONFIG WEB_ROOT\n"); exit(2); }
foreach (['DatabaseConfig','MigrationPlan','SchemaTopology','PdoSchemaTopology','SchemaColumns','PdoSchemaColumns','SchemaIntegrity','PdoSchemaIntegrity'] as $file) { require_once __DIR__.'/../src/Infrastructure/'.$file.'.php'; }
try {
    $inventory=\Celebritte\Infrastructure\MigrationPlan::inventory(__DIR__.'/../database/migrations');
    $pdo=\Celebritte\Infrastructure\DatabaseConfig::load($argv[1],$argv[2],dirname(__DIR__))->connect();
    \Celebritte\Infrastructure\PdoSchemaTopology::verify($pdo);
    \Celebritte\Infrastructure\PdoSchemaColumns::verify($pdo);
    \Celebritte\Infrastructure\PdoSchemaIntegrity::verify($pdo,$inventory);
    echo "SCHEMA_INTEGRITY_OK; enforcement, privileges, triggers and row integrity NOT verified\n";
} catch (Throwable) { fwrite(STDERR,"Schema integrity audit not confirmed\n"); exit(1); }
