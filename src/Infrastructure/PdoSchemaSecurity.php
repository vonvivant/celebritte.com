<?php
declare(strict_types=1);
namespace Celebritte\Infrastructure;

/** Read-only checks on dedicated MariaDB connections. */
final class PdoSchemaSecurity
{
    private static function ready(\PDO $pdo): void
    {
        if ($pdo->getAttribute(\PDO::ATTR_DRIVER_NAME)!=='mysql' || $pdo->getAttribute(\PDO::ATTR_ERRMODE)!==\PDO::ERRMODE_EXCEPTION
            || $pdo->getAttribute(\PDO::ATTR_EMULATE_PREPARES) || $pdo->getAttribute(\PDO::ATTR_PERSISTENT) || $pdo->inTransaction()
            || (int)$pdo->query('SELECT @@autocommit')->fetchColumn()!==1) { throw new \RuntimeException('Dedicated native autocommit connection required'); }
        $row=$pdo->query('SELECT @@SESSION.foreign_key_checks AS foreign_keys,@@SESSION.check_constraint_checks AS checks,@@SESSION.unique_checks AS unique_keys')->fetch(\PDO::FETCH_ASSOC);
        if (!is_array($row)) { throw new \RuntimeException('Session checks unavailable'); }
        SchemaSecurity::session($row);
    }

    public static function objects(\PDO $pdo): void
    {
        try {
            self::ready($pdo);
            // Counts are only as complete as this account's metadata visibility.
            $counts=[];
            foreach (['triggers'=>'TRIGGERS','routines'=>'ROUTINES','events'=>'EVENTS','views'=>'VIEWS'] as $key=>$table) {
                $schema=match($key) {'triggers'=>'TRIGGER_SCHEMA','routines'=>'ROUTINE_SCHEMA','events'=>'EVENT_SCHEMA','views'=>'TABLE_SCHEMA'};
                $counts[$key]=$pdo->query('SELECT COUNT(*) FROM information_schema.'.$table.' WHERE '.$schema.'=DATABASE()')->fetchColumn();
            }
            SchemaSecurity::objects($counts);
        } catch (\Throwable) { throw new \RuntimeException('Schema object audit not confirmed'); }
    }

    public static function login(\PDO $pdo,string $database): void
    {
        try {
            self::ready($pdo);
            $row=$pdo->query('SELECT DATABASE() AS db,CURRENT_USER() AS account,CURRENT_ROLE() AS active_role')->fetch(\PDO::FETCH_ASSOC);
            if (!is_array($row) || ($row['db']??null)!==$database || !is_string($row['account']??null) || !array_key_exists('active_role',$row)) { throw new \RuntimeException('Login account metadata unavailable'); }
            // SHOW GRANTS can contain authentication verifiers: no printing, logging or exception chaining.
            $grants=$pdo->query('SHOW GRANTS')->fetchAll(\PDO::FETCH_COLUMN);
            SchemaSecurity::loginGrants($database,$row['account'],$row['active_role'],$grants);
        } catch (\Throwable) { throw new \RuntimeException('Login grant audit not confirmed'); }
    }

    public static function publicationReader(\PDO $pdo):void
    {
        self::columnRole($pdo,'public');
    }

    public static function columnRole(\PDO $pdo,string $service):void
    {
        try{
            self::ready($pdo);
            $row=$pdo->query('SELECT DATABASE() AS db,CURRENT_USER() AS account,CURRENT_ROLE() AS active_role')->fetch(\PDO::FETCH_ASSOC);
            if(!is_array($row)||!is_string($row['db']??null)||!is_string($row['account']??null)||!array_key_exists('active_role',$row))throw new \RuntimeException('Reader metadata unavailable');
            SchemaSecurity::columnGrants($service,$row['db'],$row['account'],$row['active_role'],$pdo->query('SHOW GRANTS')->fetchAll(\PDO::FETCH_COLUMN));
        }catch(\Throwable){throw new \RuntimeException('Column grant audit not confirmed');}
    }
}
