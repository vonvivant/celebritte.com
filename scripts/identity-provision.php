<?php
declare(strict_types=1);

// Explicit offline operation; no secrets on stdout, no database connection, no HTTP execution.
if (PHP_SAPI!=='cli') { http_response_code(404); exit(1); }
ini_set('display_errors','0');
if ($argc!==3) { fwrite(STDERR,"Usage: php scripts/identity-provision.php PRIVATE_NEW_DIRECTORY WEB_ROOT\n"); exit(2); }
require_once __DIR__.'/../src/Identity/Credentials.php';
require_once __DIR__.'/../src/Infrastructure/IdentityConfig.php';
require_once __DIR__.'/../src/Infrastructure/IdentityProvisioner.php';
try {
    \Celebritte\Infrastructure\IdentityProvisioner::create($argv[1],$argv[2],dirname(__DIR__));
    echo "IDENTITY_PROVISIONED; runtime not enabled\n";
} catch (Throwable) {
    fwrite(STDERR,"Identity provisioning not confirmed; inspect offline, do not retry over existing state\n");
    exit(1);
}
