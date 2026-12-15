<?php
declare(strict_types=1);

namespace Celebritte\Identity;

/** MariaDB 001 adapter exercised in disposable CI. Uses the same account-first write lock as password session issuance. */
final class PdoPasswordResetStore implements PasswordResetStore
{
    public function __construct(private readonly \PDO $pdo)
    {
        if ($pdo->getAttribute(\PDO::ATTR_DRIVER_NAME) !== 'mysql'
            || $pdo->getAttribute(\PDO::ATTR_ERRMODE) !== \PDO::ERRMODE_EXCEPTION
            || $pdo->getAttribute(\PDO::ATTR_EMULATE_PREPARES)
            || $pdo->getAttribute(\PDO::ATTR_PERSISTENT)) {
            throw new \RuntimeException('Dedicated native MySQL PDO connection required');
        }
    }

    public function issue(string $userId, #[\SensitiveParameter] string $digest): bool
    {
        if (preg_match('/\A[0-9a-f]{32}\z/D', $userId) !== 1 || strlen($digest) !== 32) {
            throw new \InvalidArgumentException('Invalid reset input');
        }
        $user = hex2bin($userId);
        return $this->transaction(function () use ($user, $digest): bool {
            if (!$this->eligible($user)) { return false; }
            $this->revokeTokens($user);
            $stmt = $this->query("INSERT INTO identity_tokens (token_digest,user_id,purpose,created_at,expires_at) VALUES (?,?,'RESET_PASSWORD',UTC_TIMESTAMP(6),UTC_TIMESTAMP(6)+INTERVAL 30 MINUTE)", [$digest,$user]);
            if ($stmt->rowCount() !== 1) { throw new \RuntimeException('Reset insert not confirmed'); }
            return true;
        });
    }

    public function consume(#[\SensitiveParameter] string $digest, #[\SensitiveParameter] string $newHash): bool
    {
        if (strlen($digest) !== 32 || Credentials::needsRehash($newHash)) {
            throw new \InvalidArgumentException('Invalid reset record');
        }
        return $this->transaction(function () use ($digest, $newHash): bool {
            // Initial lookup is not authorization; eligibility and token validity are rechecked under lock.
            $user = $this->query("SELECT user_id FROM identity_tokens WHERE token_digest=? AND purpose='RESET_PASSWORD'", [$digest])->fetchColumn();
            if (!is_string($user) || strlen($user) !== 16 || !$this->eligible($user)) { return false; }
            $claim = $this->query("UPDATE identity_tokens SET consumed_at=UTC_TIMESTAMP(6) WHERE token_digest=? AND user_id=? AND purpose='RESET_PASSWORD' AND consumed_at IS NULL AND revoked_at IS NULL AND expires_at>UTC_TIMESTAMP(6)", [$digest,$user]);
            if ($claim->rowCount() !== 1) { return false; }
            $update = $this->query("UPDATE users SET password_hash=? WHERE id=? AND state='ACTIVE' AND email_verified_at IS NOT NULL AND password_hash IS NOT NULL", [$newHash,$user]);
            if ($update->rowCount() !== 1) { throw new \RuntimeException('Password update not confirmed'); }
            $this->query('UPDATE sessions SET revoked_at=UTC_TIMESTAMP(6) WHERE user_id=? AND revoked_at IS NULL', [$user]);
            $this->revokeTokens($user);
            return true;
        });
    }

    private function eligible(string $user): bool
    {
        return $this->query("SELECT id FROM users WHERE id=? AND state='ACTIVE' AND email_verified_at IS NOT NULL AND password_hash IS NOT NULL FOR UPDATE", [$user])->fetchColumn() === $user;
    }

    private function revokeTokens(string $user): void
    {
        $this->query("UPDATE identity_tokens SET revoked_at=UTC_TIMESTAMP(6) WHERE user_id=? AND purpose='RESET_PASSWORD' AND consumed_at IS NULL AND revoked_at IS NULL", [$user]);
    }

    private function query(string $sql, #[\SensitiveParameter] array $params): \PDOStatement
    {
        $stmt = $this->pdo->prepare($sql);
        if (!$stmt->execute($params)) { throw new \RuntimeException('Reset query not confirmed'); }
        return $stmt;
    }

    private function transaction(#[\SensitiveParameter] callable $work): bool
    {
        if ($this->pdo->inTransaction()) { throw new \LogicException('Reset requires its own transaction'); }
        try {
            if ((int)$this->pdo->query('SELECT @@autocommit')->fetchColumn() !== 1 || !$this->pdo->beginTransaction()) {
                throw new \RuntimeException('Independent autocommit connection required');
            }
            $result = $work();
            if (!$this->pdo->commit()) { throw new \RuntimeException('Commit not confirmed'); }
            return $result;
        } catch (\Throwable) {
            try { if ($this->pdo->inTransaction()) { $this->pdo->rollBack(); } } catch (\Throwable) {}
            // Discard connection; ambiguous commit is not evidence of rollback or permission to retry.
            throw new \RuntimeException('Password reset not confirmed');
        }
    }
}
