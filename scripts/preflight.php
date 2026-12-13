<?php
declare(strict_types=1);
// CLI only. Deliberately does not print environment variables, paths, credentials or phpinfo.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit(1); }
require_once __DIR__.'/../src/Infrastructure/PhpRuntime.php';
$checks = [
    'PHP 8.5.x 64-bit' => \Celebritte\Infrastructure\PhpRuntime::supports(PHP_VERSION_ID, PHP_INT_SIZE),
    'Argon2id' => in_array('argon2id', password_algos(), true),
];
foreach (['pdo_mysql','mbstring','intl','openssl','curl','fileinfo','sodium','zlib','ctype'] as $extension) {
    $checks['extension ' . $extension] = extension_loaded($extension);
}
$checks['cURL HTTPS protocol string options'] = extension_loaded('curl') && defined('CURLOPT_PROTOCOLS_STR') && defined('CURLOPT_REDIR_PROTOCOLS_STR')
    && (curl_version()['version_number'] ?? 0) >= 0x075500;
foreach ($checks as $label => $ok) { echo ($ok ? 'OK ' : 'MISSING ') . $label . PHP_EOL; }
$failed = count(array_filter($checks, static fn(bool $ok): bool => !$ok));
echo "CLI preflight: $failed missing; web/DB/cron/TLS/quotas/restore NOT tested\n";
exit($failed === 0 ? 0 : 1);
