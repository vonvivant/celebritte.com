<?php
declare(strict_types=1);

namespace Celebritte\Infrastructure;

/** All operations must use one dedicated, non-reconnecting, autocommit connection. */
interface MigrationBackend
{
    public function acquire(): void;
    public function release(): void;
    public function ledger(): array;
    public function begin(string $name, string $sha256): void;
    public function execute(string $statement): void;
    public function verifyTables(array $tables): void;
    public function finish(string $name, string $sha256, string $state): void;
}

/** Initial migration only. New migration formats require an explicit reviewed implementation. */
final class MigrationRunner
{
    private const NAME = '001_identity_tenancy.sql';
    private const SHA256 = '4468a4e35610721c22e2fa866ba0bbc98c9f58f9fdb4f19dccbe7cd3bfdd0a04';
    private const TABLES = ['users','identities','workspaces','memberships','profiles','events','event_members','sessions','identity_tokens'];

    public function __construct(private readonly MigrationBackend $backend) {}

    /** No automatic retries or rollback of DDL. Supply exact trusted release bytes, never HTTP input. */
    public function run(string $sql): bool
    {
        // Pin the exact reviewed bytes and also persist SHA-256 in the ledger.
        if (!hash_equals(self::SHA256, hash('sha256', $sql))) {
            throw new \RuntimeException('Unreviewed migration source');
        }
        return $this->runReviewed($sql, self::NAME, self::TABLES);
    }

    private function runReviewed(string $sql, string $name, array $tables): bool
    {
        $hash = hash('sha256', $sql);
        // The pinned migration contains only CREATE TABLE statements with no embedded semicolons.
        $body = preg_replace('/^--[^\r\n]*(?:\r?\n|$)/m', '', $sql);
        $statements = array_map('trim', explode(';', (string)$body));
        if (array_pop($statements) !== '' || count($statements) !== count($tables)) {
            throw new \RuntimeException('Unexpected migration statement count');
        }
        foreach ($statements as $i => $statement) {
            if (!str_starts_with($statement, 'CREATE TABLE ' . $tables[$i] . ' (')) {
                throw new \RuntimeException('Unexpected migration statement');
            }
        }
        $this->backend->acquire();
        try {
            $pending = MigrationPlan::pending([$name=>$hash], $this->backend->ledger());
            if (!$pending) {
                $this->backend->verifyTables($tables);
                return false;
            }
            // begin() must durably record APPLYING before any application DDL.
            $this->backend->begin($name, $hash);
            try {
                foreach ($statements as $statement) { $this->backend->execute($statement); }
                $this->backend->verifyTables($tables);
                $this->backend->finish($name, $hash, 'APPLIED');
            } catch (\Throwable) {
                // If the connection is lost or commit status is ambiguous, APPLYING remains a stop sign.
                try { $this->backend->finish($name, $hash, 'FAILED'); } catch (\Throwable) {}
                throw new \RuntimeException('Migration stopped; inspect ledger and restore or repair manually');
            }
            return true;
        } finally {
            $this->backend->release();
        }
    }
}
