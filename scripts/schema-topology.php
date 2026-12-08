<?php
declare(strict_types=1);
// Offline, read-only metadata audit; never run against production without explicit authorization.
if (PHP_SAPI!=='cli') { http_response_code(404); exit(1); }
ini_set('display_errors','0');
if ($argc!==3) { fwrite(STDERR,"Usage: php scripts/schema-topology.php PRIVATE_DB_CONFIG WEB_ROOT\n"); exit(2); }
require_once __DIR__.'/../src/Infrastructure/DatabaseConfig.php';
require_once __DIR__.'/../src/Infrastructure/SchemaTopology.php';
require_once __DIR__.'/../src/Infrastructure/PdoSchemaTopology.php';
try {
    $pdo=\Celebritte\Infrastructure\DatabaseConfig::load($argv[1],$argv[2],dirname(__DIR__))->connect();
    \Celebritte\Infrastructure\PdoSchemaTopology::verify($pdo);
    echo "SCHEMA_TOPOLOGY_OK; columns, CHECK, ledger contents and privileges NOT verified\n";
} catch (Throwable) { fwrite(STDERR,"Schema topology audit not confirmed\n"); exit(1); }
