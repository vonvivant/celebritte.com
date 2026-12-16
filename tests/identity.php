<?php
declare(strict_types=1);
require __DIR__ . '/../src/Identity/Credentials.php';
require __DIR__ . '/../src/Identity/ProfileSlug.php';
use Celebritte\Identity\{Credentials, ProfileSlug};

$checks = 0;
function checkIdentity(bool $condition, string $name): void {
    global $checks;
    ++$checks;
    if (!$condition) { throw new RuntimeException('FAIL: ' . $name); }
}
function rejectsIdentity(callable $callback, string $name): void {
    try { $callback(); } catch (InvalidArgumentException) { checkIdentity(true, $name); return; }
    checkIdentity(false, $name);
}
$password = 'synthetic test password';
$hash = Credentials::hashPassword($password);
checkIdentity(password_get_info($hash)['algoName'] === 'argon2id', 'algorithm');
checkIdentity(Credentials::verifyPassword($password, $hash), 'valid password');
checkIdentity(!Credentials::verifyPassword('wrong password', $hash), 'wrong password');
checkIdentity(!Credentials::verifyPassword(str_repeat('a', 1025), $hash), 'oversize login');
checkIdentity(!Credentials::verifyPassword("bad\0password", $hash), 'NUL login');
checkIdentity(!Credentials::verifyPassword($password, 'invalid'), 'invalid hash');
checkIdentity(!Credentials::needsRehash($hash), 'current parameters');
checkIdentity(Credentials::hashPassword($password) !== $hash, 'random salt');
foreach (['', str_repeat('a', 11), str_repeat('a', 1025), "abcdefghijkl\0"] as $bad) {
    rejectsIdentity(fn() => Credentials::hashPassword($bad), 'invalid new password');
}
$tokens = [];
for ($i = 0; $i < 32; ++$i) {
    $token = Credentials::issueToken();
    checkIdentity(strlen($token) === 64, 'token length');
    checkIdentity(!isset($tokens[$token]), 'token distinct');
    $tokens[$token] = true;
    checkIdentity(Credentials::tokenDigest($token) === hash('sha256', $token, true), 'binary digest');
}
foreach (['', 'abc', str_repeat('G', 64), str_repeat('a', 65), str_repeat('a', 64)."\n"] as $bad) {
    rejectsIdentity(fn() => Credentials::tokenDigest($bad), 'malformed token');
}
foreach (['ana','valentina','mi-evento','123',str_repeat('a',30)] as $slug) {
    checkIdentity(ProfileSlug::validate($slug) === $slug, 'valid slug');
}
foreach (['a','ab','admin','api','app','login','eventos','plantillas','robots','sitemap','webhooks','organizer','organizer-lab','owner-events','owner-events-lab','owner-publication-lab','owner-publication-panel-lab','owner-studio-lab','guest-event-lab','guest-view-lab','public-event-lab','identity-mail-lab','oidc-lab','es','en','pt','Ana','mañana','a--b','-ana','ana-','a/b','a%2fb','a.b',' a ',str_repeat('a',31),"ana\n"] as $slug) {
    rejectsIdentity(fn() => ProfileSlug::validate($slug), 'invalid slug');
}
echo "OK: $checks identity assertions\n";
