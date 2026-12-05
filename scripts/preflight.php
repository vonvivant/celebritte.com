<?php
declare(strict_types=1);
// CLI only. Deliberately does not print environment variables, paths, credentials or phpinfo.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit(1); }
$checks = [
    'PHP >= 8.5' => PHP_VERSION_ID >= 80500,
    'Argon2id' => in_array('argon2id', password_algos(), true),
];
foreach (['pdo_mysql','mbstring','intl','openssl','curl','fileinfo','sodium'] as $extension) {
    $checks['extension ' . $extension] = extension_loaded($extension);
}
foreach ($checks as $label => $ok) { echo ($ok ? 'OK ' : 'MISSING ') . $label . PHP_EOL; }
$failed = count(array_filter($checks, static fn(bool $ok): bool => !$ok));
echo "CLI preflight: $failed missing; web/DB/cron/TLS/quotas/restore NOT tested\n";
exit($failed === 0 ? 0 : 1);
