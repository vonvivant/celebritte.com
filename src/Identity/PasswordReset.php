<?php
declare(strict_types=1);

namespace Celebritte\Identity;

interface PasswordResetStore
{
    public function issue(string $userId, #[\SensitiveParameter] string $digest): bool;
    /** Claim token, replace password and revoke all sessions in one transaction. */
    public function consume(#[\SensitiveParameter] string $digest, #[\SensitiveParameter] string $newHash): bool;
}

/** Internal only. Public requests require throttling, uniform responses and verified delivery. */
final class PasswordReset
{
    public function __construct(private readonly PasswordResetStore $store) {}

    /** ID must come from a trusted lookup. Return bearer only to the delivery component. */
    public function issue(string $userId): ?string
    {
        if (preg_match('/\A[0-9a-f]{32}\z/D', $userId) !== 1) {
            throw new \InvalidArgumentException('Invalid account identifier');
        }
        $token = Credentials::issueToken();
        return $this->store->issue($userId, Credentials::tokenDigest($token)) ? $token : null;
    }

    public function consume(#[\SensitiveParameter] string $token, #[\SensitiveParameter] string $password): bool
    {
        try { $digest = Credentials::tokenDigest($token); }
        catch (\InvalidArgumentException) { return false; }
        // Hash outside the transaction; throttle before calling, even for syntactically valid bogus tokens.
        $hash = Credentials::hashPassword($password);
        return $this->store->consume($digest, $hash);
    }
}
