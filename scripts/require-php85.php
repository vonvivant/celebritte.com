<?php
declare(strict_types=1);
// CLI acceptance gate: never expose runtime diagnostics through HTTP.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit(1); }
require_once __DIR__.'/../src/Infrastructure/RuntimePolicy.php';
if (!\Celebritte\Infrastructure\RuntimePolicy::supports(PHP_VERSION_ID, PHP_INT_SIZE)) {
    fwrite(STDERR, "Acceptance requires PHP 8.5.x (64-bit). Select the correct CLI binary in PATH.\n");
    exit(1);
}
echo 'PHP acceptance runtime: '.PHP_VERSION.PHP_EOL;
