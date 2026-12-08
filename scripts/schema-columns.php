<?php
declare(strict_types=1);
// Offline metadata only; never run on production without explicit authorization.
if (PHP_SAPI!=='cli') { http_response_code(404); exit(1); }
ini_set('display_errors','0');
if ($argc!==3) { fwrite(STDERR,"Usage: php scripts/schema-columns.php PRIVATE_DB_CONFIG WEB_ROOT\n"); exit(2); }
foreach (['DatabaseConfig','SchemaTopology','PdoSchemaTopology','SchemaColumns','PdoSchemaColumns'] as $file) { require_once __DIR__.'/../src/Infrastructure/'.$file.'.php'; }
try {
    $pdo=\Celebritte\Infrastructure\DatabaseConfig::load($argv[1],$argv[2],dirname(__DIR__))->connect();
    \Celebritte\Infrastructure\PdoSchemaTopology::verify($pdo);
    \Celebritte\Infrastructure\PdoSchemaColumns::verify($pdo);
    echo "SCHEMA_COLUMNS_OK; CHECK, ledger contents, enforcement and privileges NOT verified\n";
} catch (Throwable) { fwrite(STDERR,"Schema column audit not confirmed\n"); exit(1); }
