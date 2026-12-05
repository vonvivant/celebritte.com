<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit(1); }
require __DIR__ . '/../src/Infrastructure/DatabaseConfig.php';
if ($argc !== 3) { fwrite(STDERR, "Usage: php scripts/db-probe.php /private/config.json /actual/webroot\n"); exit(1); }
try {
    $db = \Celebritte\Infrastructure\DatabaseConfig::load($argv[1], $argv[2], dirname(__DIR__))->connect();
    if ((int)$db->query('SELECT 1')->fetchColumn() !== 1) { throw new RuntimeException('Probe failed'); }
    echo "OK PDO connection, strict SQL mode, UTC session and SELECT 1; schema NOT verified\n";
} catch (Throwable) { fwrite(STDERR, "Database probe failed; inspect private configuration and driver locally\n"); exit(1); }
