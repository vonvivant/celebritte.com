<?php
declare(strict_types=1);

namespace Celebritte\Identity;

/** Experimental 001 persistence adapter; HTTP cookie transport is handled separately. No idle expiry, MFA or OAuth. */
final class PdoPasswordSessionStore implements PasswordSessionStore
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

    public function candidate(#[\SensitiveParameter] string $emailKey): ?array
    {
        $this->requireIndependentConnection();
        $row = $this->query("SELECT id,password_hash FROM users WHERE email_key=? AND state='ACTIVE' AND email_verified_at IS NOT NULL AND password_hash IS NOT NULL", [$emailKey])->fetch(\PDO::FETCH_ASSOC);
        if ($row === false) { return null; }
        if (!is_string($row['id']) || strlen($row['id']) !== 16 || !is_string($row['password_hash'])) {
            throw new \RuntimeException('Invalid account snapshot');
        }
        return ['userId'=>bin2hex($row['id']), 'passwordHash'=>$row['password_hash']];
    }

    public function issue(string $userId, #[\SensitiveParameter] string $expectedHash, #[\SensitiveParameter] string $digest): bool
    {
        if (preg_match('/\A[0-9a-f]{32}\z/D', $userId) !== 1 || strlen($digest) !== 32
            || password_get_info($expectedHash)['algoName'] !== 'argon2id') { throw new \InvalidArgumentException('Invalid session input'); }
        $this->requireIndependentConnection();
        $user = hex2bin($userId);
        try {
            if (!$this->pdo->beginTransaction()) { throw new \RuntimeException('Transaction unavailable'); }
            // Hash can change after the expensive comparison; recheck current value under user lock.
            $current = $this->query("SELECT password_hash FROM users WHERE id=? AND state='ACTIVE' AND email_verified_at IS NOT NULL FOR UPDATE", [$user])->fetchColumn();
            $eligible = is_string($current) && hash_equals($expectedHash, $current);
            if ($eligible) {
                $stmt = $this->query('INSERT INTO sessions (token_digest,user_id,created_at,expires_at) VALUES (?,?,UTC_TIMESTAMP(6),UTC_TIMESTAMP(6)+INTERVAL 12 HOUR)', [$digest,$user]);
                if ($stmt->rowCount() !== 1) { throw new \RuntimeException('Session insert not confirmed'); }
            }
            if (!$this->pdo->commit()) { throw new \RuntimeException('Commit not confirmed'); }
            return $eligible;
        } catch (\Throwable) {
            try { if ($this->pdo->inTransaction()) { $this->pdo->rollBack(); } } catch (\Throwable) {}
            // Discard connection on errors; no bearer or blind retry after ambiguous commit.
            throw new \RuntimeException('Session issue not confirmed');
        }
    }

    public function resolve(#[\SensitiveParameter] string $digest): ?string
    {
        if (strlen($digest) !== 32) { return null; }
        $this->requireIndependentConnection();
        $id = $this->query("SELECT u.id FROM sessions s JOIN users u ON u.id=s.user_id WHERE s.token_digest=? AND s.revoked_at IS NULL AND s.expires_at>UTC_TIMESTAMP(6) AND u.state='ACTIVE' AND u.email_verified_at IS NOT NULL", [$digest])->fetchColumn();
        return is_string($id) && strlen($id) === 16 ? bin2hex($id) : null;
    }

    public function revoke(#[\SensitiveParameter] string $digest): void
    {
        if (strlen($digest) !== 32) { return; }
        $this->requireIndependentConnection();
        $this->query('UPDATE sessions SET revoked_at=UTC_TIMESTAMP(6) WHERE token_digest=? AND revoked_at IS NULL', [$digest]);
    }

    private function requireIndependentConnection(): void
    {
        if ($this->pdo->inTransaction()) { throw new \LogicException('Independent session connection required'); }
        try {
            if ((int)$this->pdo->query('SELECT @@autocommit')->fetchColumn() !== 1) { throw new \RuntimeException('Autocommit required'); }
        } catch (\PDOException) { throw new \RuntimeException('Session connection unavailable'); }
    }

    private function query(string $sql, #[\SensitiveParameter] array $params): \PDOStatement
    {
        try {
            $stmt = $this->pdo->prepare($sql);
            if (!$stmt->execute($params)) { throw new \RuntimeException('Session query not confirmed'); }
            return $stmt;
        } catch (\PDOException) { throw new \RuntimeException('Session query not confirmed'); }
    }
}
