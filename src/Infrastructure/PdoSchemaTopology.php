<?php
declare(strict_types=1);
namespace Celebritte\Infrastructure;

/** Experimental read-only metadata audit. Run offline on an isolated, quiescent schema. */
final class PdoSchemaTopology
{
    public static function verify(\PDO $pdo): void
    {
        try {
            if ($pdo->getAttribute(\PDO::ATTR_DRIVER_NAME)!=='mysql'
                || $pdo->getAttribute(\PDO::ATTR_ERRMODE)!==\PDO::ERRMODE_EXCEPTION
                || $pdo->getAttribute(\PDO::ATTR_EMULATE_PREPARES) || $pdo->getAttribute(\PDO::ATTR_PERSISTENT)
                || $pdo->inTransaction() || (int)$pdo->query('SELECT @@autocommit')->fetchColumn()!==1) {
                throw new \RuntimeException('Dedicated native autocommit connection required');
            }
            // Static queries only. Metadata visibility and a quiescent database are operator prerequisites.
            $tables=$pdo->query('SELECT TABLE_NAME AS table_name,TABLE_TYPE AS table_type,ENGINE AS engine,TABLE_COLLATION AS collation FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE()')->fetchAll(\PDO::FETCH_ASSOC);
            $unique=$pdo->query('SELECT TABLE_NAME AS table_name,INDEX_NAME AS index_name,COLUMN_NAME AS column_name,SEQ_IN_INDEX AS position,SUB_PART AS prefix_length,INDEX_TYPE AS index_type,COLLATION AS direction FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND NON_UNIQUE=0')->fetchAll(\PDO::FETCH_ASSOC);
            $foreign=$pdo->query('SELECT k.TABLE_NAME AS table_name,k.CONSTRAINT_NAME AS constraint_name,k.COLUMN_NAME AS column_name,k.ORDINAL_POSITION AS position,k.REFERENCED_TABLE_NAME AS referenced_table,k.REFERENCED_COLUMN_NAME AS referenced_column,(k.REFERENCED_TABLE_SCHEMA=DATABASE()) AS local_schema,r.UPDATE_RULE AS update_rule,r.DELETE_RULE AS delete_rule FROM information_schema.KEY_COLUMN_USAGE k JOIN information_schema.REFERENTIAL_CONSTRAINTS r ON r.CONSTRAINT_SCHEMA=k.CONSTRAINT_SCHEMA AND r.TABLE_NAME=k.TABLE_NAME AND r.CONSTRAINT_NAME=k.CONSTRAINT_NAME WHERE k.TABLE_SCHEMA=DATABASE() AND k.REFERENCED_TABLE_NAME IS NOT NULL')->fetchAll(\PDO::FETCH_ASSOC);
            SchemaTopology::verify($tables,$unique,$foreign);
        } catch (\Throwable) {
            // Do not leak schema names, provider diagnostics or connection details to callers.
            throw new \RuntimeException('Schema topology audit not confirmed');
        }
    }
}
