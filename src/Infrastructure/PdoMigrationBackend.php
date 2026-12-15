<?php
declare(strict_types=1);

namespace Celebritte\Infrastructure;

/** MariaDB adapter exercised with migration 001 in disposable CI. No production CLI or hosting acceptance. */
final class PdoMigrationBackend implements MigrationBackend
{
    private ?string $lock = null;
    public function __construct(private readonly \PDO $pdo)
    {
        if ($pdo->getAttribute(\PDO::ATTR_DRIVER_NAME) !== 'mysql'
            || $pdo->getAttribute(\PDO::ATTR_ERRMODE) !== \PDO::ERRMODE_EXCEPTION
            || $pdo->getAttribute(\PDO::ATTR_EMULATE_PREPARES)
            || $pdo->getAttribute(\PDO::ATTR_PERSISTENT)) {
            throw new \RuntimeException('Dedicated native MySQL PDO connection required');
        }
    }

    public function acquire(): void
    {
        if ($this->lock !== null || $this->pdo->inTransaction() || (int)$this->pdo->query('SELECT @@autocommit')->fetchColumn() !== 1) {
            throw new \RuntimeException('Dedicated autocommit connection required');
        }
        $db = $this->pdo->query('SELECT DATABASE()')->fetchColumn();
        if (!is_string($db) || $db === '') { throw new \RuntimeException('Database required'); }
        $name = 'cele:' . substr(hash('sha256', $db), 0, 58);
        $stmt = $this->pdo->prepare('SELECT GET_LOCK(?, 0)');
        $stmt->execute([$name]);
        if ((int)$stmt->fetchColumn() !== 1) { throw new \RuntimeException('Migration lock unavailable'); }
        $this->lock = $name;
        try {
            $tables = $this->tableNames();
            if (!in_array('celebritte_schema_ledger', $tables, true)) {
                if ($tables !== []) { throw new \RuntimeException('Nonempty database without ledger'); }
                $this->pdo->exec("CREATE TABLE celebritte_schema_ledger (name VARCHAR(128) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY, sha256 CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL, state ENUM('APPLYING','APPLIED','FAILED') NOT NULL, started_at DATETIME(6) NOT NULL, finished_at DATETIME(6) NULL) ENGINE=InnoDB");
            }
        } catch (\Throwable) { $this->release(); throw new \RuntimeException('Ledger initialization failed'); }
    }

    private function assertLock(): void
    {
        if ($this->lock === null || $this->pdo->inTransaction() || (int)$this->pdo->query('SELECT @@autocommit')->fetchColumn() !== 1) {
            throw new \RuntimeException('Migration connection not ready');
        }
        $stmt = $this->pdo->prepare('SELECT IS_USED_LOCK(?) = CONNECTION_ID()');
        $stmt->execute([$this->lock]);
        if ((int)$stmt->fetchColumn() !== 1) { throw new \RuntimeException('Migration lock lost'); }
    }

    private function tableNames(): array
    {
        $this->assertLock();
        $names = $this->pdo->query('SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()')->fetchAll(\PDO::FETCH_COLUMN);
        sort($names, SORT_STRING);
        return $names;
    }

    public function ledger(): array
    {
        $this->assertLock();
        return $this->pdo->query('SELECT name, sha256, state FROM celebritte_schema_ledger ORDER BY name')->fetchAll(\PDO::FETCH_ASSOC);
    }

    public function begin(string $name, string $sha256): void
    {
        if ($this->tableNames() !== ['celebritte_schema_ledger']) { throw new \RuntimeException('Initial migration requires empty schema'); }
        $stmt = $this->pdo->prepare("INSERT INTO celebritte_schema_ledger (name,sha256,state,started_at) VALUES (?,?,'APPLYING',UTC_TIMESTAMP(6))");
        $stmt->execute([$name,$sha256]);
        if ($stmt->rowCount() !== 1) { throw new \RuntimeException('Ledger insert failed'); }
    }

    public function execute(string $statement): void
    {
        $this->assertLock();
        $this->pdo->exec($statement);
    }

    public function verifyTables(array $tables): void
    {
        $tables[] = 'celebritte_schema_ledger';
        sort($tables, SORT_STRING);
        // Presence only, not a verification of columns, constraints, engines or privileges.
        if ($this->tableNames() !== $tables) { throw new \RuntimeException('Unexpected schema table inventory'); }
    }

    public function finish(string $name, string $sha256, string $state): void
    {
        $this->assertLock();
        if (!in_array($state, ['APPLIED','FAILED'], true)) { throw new \InvalidArgumentException('Invalid terminal state'); }
        $stmt = $this->pdo->prepare("UPDATE celebritte_schema_ledger SET state=?, finished_at=UTC_TIMESTAMP(6) WHERE name=? AND sha256=? AND state='APPLYING'");
        $stmt->execute([$state,$name,$sha256]);
        if ($stmt->rowCount() !== 1) { throw new \RuntimeException('Ledger transition not confirmed'); }
    }

    public function release(): void
    {
        if ($this->lock === null) { return; }
        $name = $this->lock;
        $this->lock = null;
        $stmt = $this->pdo->prepare('SELECT RELEASE_LOCK(?)');
        $stmt->execute([$name]);
        if ((int)$stmt->fetchColumn() !== 1) { throw new \RuntimeException('Migration lock release not confirmed; close connection'); }
    }
}
