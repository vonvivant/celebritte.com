<?php
declare(strict_types=1);

namespace Celebritte\Identity;

/** Primitives only: callers must enforce rate limits, verification and atomic token consumption. */
final class Credentials
{
    private const OPTIONS = ['memory_cost' => 65536, 'time_cost' => 3, 'threads' => 1];

    public static function hashPassword(#[\SensitiveParameter] string $password): string
    {
        // Byte limit bounds resource use; character-level policy is a separate UI concern.
        if (strlen($password) < 12 || strlen($password) > 1024 || str_contains($password, "\0")) {
            throw new \InvalidArgumentException('Password must contain 12–1024 bytes, without NUL');
        }
        return password_hash($password, PASSWORD_ARGON2ID, self::OPTIONS);
    }

    public static function verifyPassword(#[\SensitiveParameter] string $password, string $hash): bool
    {
        if (strlen($password) > 1024 || str_contains($password, "\0") || password_get_info($hash)['algoName'] !== 'argon2id') {
            return false;
        }
        return password_verify($password, $hash);
    }

    public static function needsRehash(string $hash): bool
    {
        return password_needs_rehash($hash, PASSWORD_ARGON2ID, self::OPTIONS);
    }

    /** 256 random bits; persist only digest, never the bearer value. */
    public static function issueToken(): string
    {
        return bin2hex(random_bytes(32));
    }

    /** Binary digest for BINARY(32); malformed tokens must be rejected before DB lookup. */
    public static function tokenDigest(#[\SensitiveParameter] string $token): string
    {
        if (preg_match('/\A[0-9a-f]{64}\z/D', $token) !== 1) {
            throw new \InvalidArgumentException('Invalid token');
        }
        return hash('sha256', $token, true);
    }
}
