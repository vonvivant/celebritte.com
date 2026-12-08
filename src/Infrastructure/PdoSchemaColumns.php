<?php
declare(strict_types=1);
namespace Celebritte\Infrastructure;

/** Read-only column/index audit; metadata formats must be accepted on target MariaDB. */
final class PdoSchemaColumns
{
    public static function verify(\PDO $pdo): void
    {
        try {
            if ($pdo->getAttribute(\PDO::ATTR_DRIVER_NAME)!=='mysql'||$pdo->getAttribute(\PDO::ATTR_ERRMODE)!==\PDO::ERRMODE_EXCEPTION
                ||$pdo->getAttribute(\PDO::ATTR_EMULATE_PREPARES)||$pdo->getAttribute(\PDO::ATTR_PERSISTENT)||$pdo->inTransaction()
                ||(int)$pdo->query('SELECT @@autocommit')->fetchColumn()!==1) { throw new \RuntimeException('Dedicated native autocommit connection required'); }
            $ledger=$pdo->query("SELECT c.CHARACTER_SET_NAME AS charset,t.TABLE_COLLATION AS collation FROM information_schema.TABLES t JOIN information_schema.COLLATIONS c ON c.COLLATION_NAME=t.TABLE_COLLATION WHERE t.TABLE_SCHEMA=DATABASE() AND t.TABLE_NAME='celebritte_schema_ledger'")->fetchAll(\PDO::FETCH_ASSOC);
            if (count($ledger)!==1) { throw new \RuntimeException('Ledger metadata unavailable'); }
            $columns=$pdo->query('SELECT TABLE_NAME AS table_name,COLUMN_NAME AS column_name,COLUMN_TYPE AS column_type,IS_NULLABLE AS nullable,COLUMN_DEFAULT AS column_default,CHARACTER_SET_NAME AS charset,COLLATION_NAME AS collation,EXTRA AS extra,GENERATION_EXPRESSION AS generation FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE()')->fetchAll(\PDO::FETCH_ASSOC);
            $indexes=$pdo->query('SELECT TABLE_NAME AS table_name,INDEX_NAME AS index_name,COLUMN_NAME AS column_name,SEQ_IN_INDEX AS position,SUB_PART AS prefix_length,INDEX_TYPE AS index_type,COLLATION AS direction FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND NON_UNIQUE=1')->fetchAll(\PDO::FETCH_ASSOC);
            SchemaColumns::verify($columns,$indexes,$ledger[0]['charset'],$ledger[0]['collation']);
        } catch (\Throwable) { throw new \RuntimeException('Schema column audit not confirmed'); }
    }
}
