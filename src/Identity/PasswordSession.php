<?php
declare(strict_types=1);

namespace Celebritte\Identity;

interface PasswordSessionStore
{
    /** @return array{userId:string,passwordHash:string}|null Eligible account snapshot. */
    public function candidate(#[\SensitiveParameter] string $emailKey): ?array;
    /** Atomically recheck account and hash under lock before issuing a fresh session. */
    public function issue(string $userId, #[\SensitiveParameter] string $expectedHash, #[\SensitiveParameter] string $digest): bool;
    public function resolve(#[\SensitiveParameter] string $digest): ?string;
    public function revoke(#[\SensitiveParameter] string $digest): void;
}

/** Internal service, not an HTTP endpoint. Caller must enforce throttling before Argon2id. */
final class PasswordSession
{
    public function __construct(private readonly PasswordSessionStore $store, #[\SensitiveParameter] private readonly string $dummyHash)
    {
        // Precompute once in trusted configuration; never generate a dummy hash per request.
        if (Credentials::needsRehash($dummyHash)) { throw new \InvalidArgumentException('Current Argon2id dummy hash required'); }
    }

    /** Returns a fresh bearer only to trusted cookie transport after confirmed persistence. */
    public function login(#[\SensitiveParameter] string $email, #[\SensitiveParameter] string $password): ?string
    {
        if (strlen($password) > 1024 || str_contains($password, "\0")) { return null; }
        try { $key = EmailKey::normalize($email); }
        catch (\InvalidArgumentException) { return null; }
        $candidate = $this->store->candidate($key);
        // A dummy comparison reduces obvious timing gaps; it is not a timing guarantee.
        $hash = $candidate['passwordHash'] ?? $this->dummyHash;
        if (password_get_info($hash)['algoName'] !== 'argon2id') { $candidate = null; $hash = $this->dummyHash; }
        $matches = Credentials::verifyPassword($password, $hash);
        if (!$matches || $candidate === null) { return null; }
        $token = Credentials::issueToken();
        return $this->store->issue($candidate['userId'], $hash, Credentials::tokenDigest($token)) ? $token : null;
    }

    public function resolve(#[\SensitiveParameter] string $token): ?string
    {
        try { $digest = Credentials::tokenDigest($token); }
        catch (\InvalidArgumentException) { return null; }
        return $this->store->resolve($digest);
    }

    public function logout(#[\SensitiveParameter] string $token): void
    {
        try { $digest = Credentials::tokenDigest($token); }
        catch (\InvalidArgumentException) { return; }
        $this->store->revoke($digest);
    }
}
