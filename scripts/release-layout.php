<?php
declare(strict_types=1);
// Read-only CLI check. Never infer hosting paths or authorize a deployment from this result.
if (PHP_SAPI!=='cli') { http_response_code(404); exit(1); }
if ($argc!==2) { fwrite(STDERR,"Usage: php scripts/release-layout.php ABSOLUTE_WEB_ROOT\n"); exit(2); }
require_once __DIR__.'/../src/Infrastructure/ReleaseLayout.php';
try {
    \Celebritte\Infrastructure\ReleaseLayout::verify(dirname(__DIR__),$argv[1]);
    echo "LOCKED_LAYOUT_OK; server configuration and release approval NOT verified\n";
} catch (Throwable) {
    fwrite(STDERR,"Locked layout verification failed\n"); exit(1);
}
