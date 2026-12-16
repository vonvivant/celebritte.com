<?php
declare(strict_types=1);
namespace Celebritte\Infrastructure;

use Celebritte\Publication\Policy;

/** Offline quarantine of a disposable restored database, NOT a production recovery authorization.
 * Restored credentials and published pointers may predate revocations. Preserve business records,
 * disable access, and leave all payment/mail workers stopped for independent reconciliation.
 */
final class PdoRestoredAccessFence
{
    public static function apply(\PDO $db):array
    {
        PdoSchemaSecurity::objects($db);
        $name=$db->query('SELECT DATABASE()')->fetchColumn();
        if(!is_string($name))throw new \RuntimeException('Restore target unavailable');
        MariaDbLab::target($name);
        if(!str_contains((string)$db->query('SELECT VERSION()')->fetchColumn(),'MariaDB'))throw new \RuntimeException('MariaDB required');
        $lock='cele:'.substr(hash('sha256',$name),0,58);
        $q=$db->prepare('SELECT GET_LOCK(?,0)');
        if(!$q->execute([$lock])||(int)$q->fetchColumn()!==1)throw new \RuntimeException('Recovery lock unavailable');
        try{
            $metadata=$db->query('SELECT TABLE_NAME,TABLE_TYPE,ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE()')->fetchAll(\PDO::FETCH_ASSOC);
            $tables=[];
            foreach($metadata as $row){
                if($row['TABLE_TYPE']!=='BASE TABLE'||$row['ENGINE']!=='InnoDB'||isset($tables[$row['TABLE_NAME']]))throw new \RuntimeException('Nontransactional restored schema');
                $tables[$row['TABLE_NAME']]=true;
            }
            $tables=array_keys($tables);
            foreach([...MariaDbLab::TABLES,'celebritte_schema_ledger'] as $table)if(!in_array($table,$tables,true))throw new \RuntimeException('Incomplete restored schema');
            $ledger=$db->query('SELECT name,sha256,state FROM celebritte_schema_ledger ORDER BY name')->fetchAll(\PDO::FETCH_ASSOC);
            if(count($ledger)!==1||$ledger[0]!==['name'=>'001_identity_tenancy.sql','sha256'=>'4468a4e35610721c22e2fa866ba0bbc98c9f58f9fdb4f19dccbe7cd3bfdd0a04','state'=>'APPLIED'])throw new \RuntimeException('Unrecognized recovery ledger');
            if(in_array('admin_sessions',$tables,true)!==in_array('admin_principals',$tables,true))throw new \RuntimeException('Incomplete administrative schema');
            if(!$db->beginTransaction())throw new \RuntimeException('Recovery transaction unavailable');
            $clock=$db->query('SELECT UNIX_TIMESTAMP()')->fetchColumn();
            if((!is_int($clock)&&!is_string($clock))||!preg_match('/\A[1-9][0-9]{0,11}\z/D',(string)$clock)||(int)$clock>253402300799)throw new \RuntimeException('Invalid recovery clock');
            $max=Policy::MAX_POLICY_VERSION;
            if((int)$db->query('SELECT COUNT(*) FROM events WHERE policy_version<1 OR policy_version>'.$max)->fetchColumn()!==0)throw new \RuntimeException('Invalid restored policy version');
            // Static statements, no dynamic user-provided identifiers. All optional tables are draft-specific.
            $steps=[
                'sessions'=>['UPDATE sessions SET revoked_at=UTC_TIMESTAMP(6) WHERE revoked_at IS NULL','SELECT COUNT(*) FROM sessions WHERE revoked_at IS NULL'],
                'identity_tokens'=>['UPDATE identity_tokens SET revoked_at=UTC_TIMESTAMP(6) WHERE revoked_at IS NULL AND consumed_at IS NULL','SELECT COUNT(*) FROM identity_tokens WHERE revoked_at IS NULL AND consumed_at IS NULL'],
                'identity_mail_outbox'=>["UPDATE identity_mail_outbox SET state='SUPPRESSED',envelope=NULL,available_at=NULL,lease_until=NULL WHERE state IN ('PENDING','LEASED')","SELECT COUNT(*) FROM identity_mail_outbox WHERE state IN ('PENDING','LEASED') OR envelope IS NOT NULL"],
                'profiles'=>['UPDATE profiles SET public_opt_in=0 WHERE public_opt_in<>0','SELECT COUNT(*) FROM profiles WHERE public_opt_in<>0'],
                'events'=>["UPDATE events SET lifecycle=CASE WHEN lifecycle='PUBLISHED' THEN 'UNPUBLISHED' ELSE lifecycle END,index_opt_in=0,policy_version=LEAST(policy_version+1,$max) WHERE lifecycle='PUBLISHED' OR index_opt_in<>0","SELECT COUNT(*) FROM events WHERE lifecycle='PUBLISHED' OR index_opt_in<>0"],
                'event_publications'=>['DELETE FROM event_publications','SELECT COUNT(*) FROM event_publications'],
                'event_guest_grants'=>['UPDATE event_guest_grants SET revoked_at='.(int)$clock.' WHERE revoked_at IS NULL','SELECT COUNT(*) FROM event_guest_grants WHERE revoked_at IS NULL'],
                'admin_sessions'=>['UPDATE admin_sessions SET revoked_at='.(int)$clock.' WHERE revoked_at IS NULL','SELECT COUNT(*) FROM admin_sessions WHERE revoked_at IS NULL'],
                'admin_principals'=>['UPDATE admin_principals SET enabled=0 WHERE enabled<>0','SELECT COUNT(*) FROM admin_principals WHERE enabled<>0'],
                'oidc_attempts'=>['DELETE FROM oidc_attempts','SELECT COUNT(*) FROM oidc_attempts'],
            ];
            $out=[];
            foreach($steps as $table=>[$write,$read]){
                if(!in_array($table,$tables,true))continue;
                $changed=$db->exec($write);
                if(!is_int($changed)||(int)$db->query($read)->fetchColumn()!==0)throw new \RuntimeException('Recovery fence not confirmed');
                $out[$table]=$changed;
            }
            if(!$db->commit())throw new \RuntimeException('Recovery commit not confirmed');
            return $out;
        }catch(\Throwable){
            if($db->inTransaction())$db->rollBack();
            throw new \RuntimeException('Recovery fence not confirmed; discard restored clone');
        }finally{
            $q=$db->prepare('SELECT RELEASE_LOCK(?)');
            if(!$q->execute([$lock])||(int)$q->fetchColumn()!==1)throw new \RuntimeException('Recovery lock release not confirmed; close connection');
        }
    }
}
