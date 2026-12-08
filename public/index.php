<?php
declare(strict_types=1);

// Release lock: deliberately do not load the identity runtime, configuration or database.
// No request field, cookie or environment variable can unlock this build.
if (PHP_SAPI==='cli') { exit(1); }
http_response_code(503);
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');
header('Referrer-Policy: no-referrer');
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'none'; frame-ancestors 'none'; base-uri 'none'");
header('Content-Type: text/plain; charset=UTF-8');
header('Content-Length: 0');
exit;
