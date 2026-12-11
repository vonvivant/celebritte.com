<?php
declare(strict_types=1);
// CLI gate only: do not disclose server configuration or credentials.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit(1); }
require_once __DIR__.'/../src/Infrastructure/PhpRuntime.php';
try {
    \Celebritte\Infrastructure\PhpRuntime::assertSupported();
    echo "PHP 8.5.x runtime gate OK\n";
} catch (\RuntimeException $e) {
    fwrite(STDERR, $e->getMessage().PHP_EOL);
    exit(1);
}
