<?php
declare(strict_types=1);

namespace Celebritte\Identity;

interface EmailVerificationStore
{
    /** Revoke prior verification grants and insert digest atomically for an active unverified account. */
    public function issue(string $userId, #[\SensitiveParameter] string $digest): bool;

    /** Consume a current verification grant and mark its account verified atomically. */
    public function consume(#[\SensitiveParameter] string $digest): bool;
}

/** Internal service only; caller must enforce throttling, delivery and explicit POST confirmation. */
final class EmailVerification
{
    public function __construct(private readonly EmailVerificationStore $store) {}

    /** Raw token is returned only to a trusted delivery component, never an HTTP response or log. */
    public function issue(string $userId): ?string
    {
        if (preg_match('/\A[0-9a-f]{32}\z/D', $userId) !== 1) {
            throw new \InvalidArgumentException('Invalid user identifier');
        }
        $token = Credentials::issueToken();
        return $this->store->issue($userId, Credentials::tokenDigest($token)) ? $token : null;
    }

    public function consume(#[\SensitiveParameter] string $token): bool
    {
        try { $digest = Credentials::tokenDigest($token); }
        catch (\InvalidArgumentException) { return false; }
        return $this->store->consume($digest);
    }
}
