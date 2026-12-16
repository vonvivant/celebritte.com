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

    /** Read-only grant audit plus proof of one live MariaDB server/schema and independent principals.
     * A randomly named, request-local advisory lock is visible only on its server. No application
     * lock, durable row, privilege escalation or transaction is used. Never return the lock name.
     */
    public static function columnRoles(array $roles,?string $expectedDatabase=null,bool $disposable=false):void
    {
        $first=null;$lock=null;$held=false;
        try{
            if(count($roles)<2||count($roles)>16)throw new \RuntimeException('Invalid capability set');
            $database=$expectedDatabase;$accounts=[];$ids=[];
            foreach($roles as $role=>$pdo){
                if(!is_string($role)||!$pdo instanceof \PDO)throw new \RuntimeException('Invalid capability connection');
                self::columnRole($pdo,$role);
                $row=$pdo->query('SELECT DATABASE() AS db,CURRENT_USER() AS principal,CONNECTION_ID() AS connection_id,VERSION() AS version')->fetch(\PDO::FETCH_ASSOC);
                if(!is_array($row)||!is_string($row['db']??null)||!is_string($row['principal']??null)||!is_string($row['version']??null)||!str_contains($row['version'],'MariaDB'))throw new \RuntimeException('Invalid connection metadata');
                $id=$row['connection_id']??null;
                if((!is_int($id)&&!is_string($id))||!preg_match('/\A[1-9][0-9]{0,19}\z/D',(string)$id)||isset($accounts[$row['principal']]))throw new \RuntimeException('Independent accounts required');
                $database??=$row['db'];
                if($row['db']!==$database||($disposable&&!preg_match('/\Acelebritte_lab_[a-zA-Z0-9_]{1,40}\z/D',$database)))throw new \RuntimeException('Database scope mismatch');
                $accounts[$row['principal']]=true;$ids[$role]=(string)$id;$first??=$pdo;
            }
            $lock='cele-role:'.bin2hex(random_bytes(24));
            $q=$first->prepare('SELECT GET_LOCK(?,0)');
            if(!$q->execute([$lock])||!in_array($q->fetchColumn(),[1,'1'],true))throw new \RuntimeException('Server proof unavailable');
            $held=true;$owner=$ids[array_key_first($roles)];
            if(count(array_unique($ids))!==count($ids))throw new \RuntimeException('Independent connections required');
            foreach($roles as $pdo){
                $q=$pdo->prepare('SELECT IS_USED_LOCK(?)');
                if(!$q->execute([$lock])||(string)$q->fetchColumn()!==$owner)throw new \RuntimeException('Server mismatch');
            }
        }catch(\Throwable){throw new \RuntimeException('Capability set audit not confirmed');}
        finally{
            if($held){
                try{$q=$first->prepare('SELECT RELEASE_LOCK(?)');if(!$q->execute([$lock])||!in_array($q->fetchColumn(),[1,'1'],true))throw new \RuntimeException('Release unconfirmed');}
                catch(\Throwable){throw new \RuntimeException('Capability audit lock release not confirmed');}
            }
        }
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
