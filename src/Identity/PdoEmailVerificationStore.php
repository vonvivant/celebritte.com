<?php
declare(strict_types=1);

namespace Celebritte\Identity;

/** MariaDB 001 adapter validated in disposable CI; no transport or email sender. */
final class PdoEmailVerificationStore implements EmailVerificationStore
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
            throw new \InvalidArgumentException('Invalid verification record');
        }
        $user = hex2bin($userId);
        return $this->transaction(function () use ($user, $digest): bool {
            if (!$this->eligible($user)) { return false; }
            // All verification writes lock the account first, including resend and consume.
            $this->query("UPDATE identity_tokens SET revoked_at=UTC_TIMESTAMP(6) WHERE user_id=? AND purpose='VERIFY_EMAIL' AND consumed_at IS NULL AND revoked_at IS NULL", [$user]);
            $insert = $this->query("INSERT INTO identity_tokens (token_digest,user_id,purpose,created_at,expires_at) VALUES (?,?,'VERIFY_EMAIL',UTC_TIMESTAMP(6),UTC_TIMESTAMP(6)+INTERVAL 24 HOUR)", [$digest,$user]);
            if ($insert->rowCount() !== 1) { throw new \RuntimeException('Verification insert not confirmed'); }
            return true;
        });
    }

    public function consume(#[\SensitiveParameter] string $digest): bool
    {
        if (strlen($digest) !== 32) { return false; }
        return $this->transaction(function () use ($digest): bool {
            // This lookup only resolves the account. It grants no authority; UPDATE rechecks current state.
            $user = $this->query("SELECT user_id FROM identity_tokens WHERE token_digest=? AND purpose='VERIFY_EMAIL'", [$digest])->fetchColumn();
            if (!is_string($user) || strlen($user) !== 16 || !$this->eligible($user)) { return false; }
            $claim = $this->query("UPDATE identity_tokens SET consumed_at=UTC_TIMESTAMP(6) WHERE token_digest=? AND user_id=? AND purpose='VERIFY_EMAIL' AND consumed_at IS NULL AND revoked_at IS NULL AND expires_at>UTC_TIMESTAMP(6)", [$digest,$user]);
            if ($claim->rowCount() !== 1) { return false; }
            $verified = $this->query("UPDATE users SET email_verified_at=UTC_TIMESTAMP(6) WHERE id=? AND state='ACTIVE' AND email_verified_at IS NULL", [$user]);
            if ($verified->rowCount() !== 1) { throw new \RuntimeException('Verification update not confirmed'); }
            $this->query("UPDATE identity_tokens SET revoked_at=UTC_TIMESTAMP(6) WHERE user_id=? AND purpose='VERIFY_EMAIL' AND consumed_at IS NULL AND revoked_at IS NULL", [$user]);
            return true;
        });
    }

    private function eligible(string $user): bool
    {
        return $this->query("SELECT id FROM users WHERE id=? AND state='ACTIVE' AND email_verified_at IS NULL FOR UPDATE", [$user])->fetchColumn() === $user;
    }

    private function query(string $sql, #[\SensitiveParameter] array $params): \PDOStatement
    {
        $stmt = $this->pdo->prepare($sql);
        if (!$stmt->execute($params)) { throw new \RuntimeException('Verification write not confirmed'); }
        return $stmt;
    }

    private function transaction(#[\SensitiveParameter] callable $operation): bool
    {
        if ($this->pdo->inTransaction()) { throw new \LogicException('Verification requires its own transaction'); }
        try {
            if ((int)$this->pdo->query('SELECT @@autocommit')->fetchColumn()!==1 || !$this->pdo->beginTransaction()) {
                throw new \RuntimeException('Independent autocommit connection required');
            }
            $result = $operation();
            if (!$this->pdo->commit()) { throw new \RuntimeException('Commit not confirmed'); }
            return $result;
        } catch (\Throwable) {
            try { if ($this->pdo->inTransaction()) { $this->pdo->rollBack(); } } catch (\Throwable) {}
            // Discard the connection after errors; ambiguous commit is not a retry signal.
            throw new \RuntimeException('Verification operation not confirmed');
        }
    }
}
