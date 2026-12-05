<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit(1); }
require __DIR__ . '/../src/Infrastructure/MigrationPlan.php';
try {
    // This is only a source inventory, not a comparison with a live database.
    foreach (\Celebritte\Infrastructure\MigrationPlan::inventory(__DIR__ . '/../database/migrations') as $name => $hash) {
        echo "$hash  $name\n";
    }
    echo "Source inventory only; database state NOT verified; no SQL executed\n";
} catch (\RuntimeException $e) { fwrite(STDERR, $e->getMessage() . PHP_EOL); exit(1); }
