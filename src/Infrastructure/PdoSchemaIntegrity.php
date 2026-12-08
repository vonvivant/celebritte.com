<?php
declare(strict_types=1);
namespace Celebritte\Infrastructure;

/** Experimental MariaDB metadata/ledger reader. Not an enforcement or privilege audit. */
final class PdoSchemaIntegrity
{
    public static function verify(\PDO $pdo,array $inventory): void
    {
        try {
            if ($pdo->getAttribute(\PDO::ATTR_DRIVER_NAME)!=='mysql' || $pdo->getAttribute(\PDO::ATTR_ERRMODE)!==\PDO::ERRMODE_EXCEPTION
                || $pdo->getAttribute(\PDO::ATTR_EMULATE_PREPARES) || $pdo->getAttribute(\PDO::ATTR_PERSISTENT) || $pdo->inTransaction()
                || (int)$pdo->query('SELECT @@autocommit')->fetchColumn()!==1) { throw new \RuntimeException('Dedicated native autocommit connection required'); }
            // MariaDB-specific metadata includes TABLE_NAME. Run only on a quiescent schema.
            $checks=$pdo->query('SELECT TABLE_NAME AS table_name,CONSTRAINT_NAME AS constraint_name,CHECK_CLAUSE AS check_clause FROM information_schema.CHECK_CONSTRAINTS WHERE CONSTRAINT_SCHEMA=DATABASE()')->fetchAll(\PDO::FETCH_ASSOC);
            $ledger=$pdo->query('SELECT name,sha256,state,started_at,finished_at FROM celebritte_schema_ledger ORDER BY name')->fetchAll(\PDO::FETCH_ASSOC);
            SchemaIntegrity::verify($checks,$ledger,$inventory);
        } catch (\Throwable) { throw new \RuntimeException('Schema integrity audit not confirmed'); }
    }
}
