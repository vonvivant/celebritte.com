<?php
declare(strict_types=1);

namespace Celebritte\Identity;

/** MariaDB 001 adapter validated in disposable CI; dedicated DML connection, not the migrator. */
final class PdoRegistrationStore implements RegistrationStore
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

    public function create(string $userId, string $workspaceId, #[\SensitiveParameter] string $emailKey,
        #[\SensitiveParameter] string $passwordHash, string $slug, string $locale): void
    {
        if (preg_match('/\A[0-9a-f]{32}\z/D', $userId) !== 1
            || preg_match('/\A[0-9a-f]{32}\z/D', $workspaceId) !== 1 || $userId === $workspaceId) {
            throw new \InvalidArgumentException('Invalid account identifiers');
        }
        if (EmailKey::normalize($emailKey) !== $emailKey || ProfileSlug::validate($slug) !== $slug
            || !in_array($locale, ['es','en','pt'], true)
            || password_get_info($passwordHash)['algoName'] !== 'argon2id') {
            throw new \InvalidArgumentException('Invalid account record');
        }
        // Never commit or roll back another caller's transaction.
        if ($this->pdo->inTransaction()) { throw new \LogicException('Registration requires its own transaction'); }
        $user = hex2bin($userId);
        $workspace = hex2bin($workspaceId);
        try {
            if ((int)$this->pdo->query('SELECT @@autocommit')->fetchColumn()!==1 || !$this->pdo->beginTransaction()) {
                throw new \RuntimeException('Independent autocommit connection required');
            }
            // 001 fixes the initial email verification, state and profile visibility defaults.
            // Do not grant the signup account INSERT on those policy columns.
            $this->insert('INSERT INTO users (id,email_key,password_hash,locale,created_at) VALUES (?,?,?,?,UTC_TIMESTAMP(6))', [$user,$emailKey,$passwordHash,$locale]);
            $this->insert('INSERT INTO workspaces (id,created_at) VALUES (?,UTC_TIMESTAMP(6))', [$workspace]);
            $this->insert('INSERT INTO memberships (workspace_id,user_id,role,state,created_at) VALUES (?,?,\'OWNER\',\'ACTIVE\',UTC_TIMESTAMP(6))', [$workspace,$user]);
            $this->insert('INSERT INTO profiles (user_id,workspace_id,slug,created_at) VALUES (?,?,?,UTC_TIMESTAMP(6))', [$user,$workspace,$slug]);
            if (!$this->pdo->commit()) { throw new \RuntimeException('Commit not confirmed'); }
        } catch (\Throwable) {
            try { if ($this->pdo->inTransaction()) { $this->pdo->rollBack(); } } catch (\Throwable) {}
            // Duplicate keys, provider details and uncertain commits are not disclosed or retried here.
            // The caller must discard the connection after an error; reconciliation remains separate.
            throw new \RuntimeException('Account provisioning not confirmed');
        }
    }

    private function insert(string $sql, #[\SensitiveParameter] array $values): void
    {
        $statement = $this->pdo->prepare($sql);
        if (!$statement->execute($values) || $statement->rowCount() !== 1) {
            throw new \RuntimeException('Account write not confirmed');
        }
    }
}
