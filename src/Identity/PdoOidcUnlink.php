<?php
declare(strict_types=1);
namespace Celebritte\Identity;

interface OidcUnlinkStore
{
    public function unlink(OidcProvider $provider,string $digest,string $password):bool;
}

/** Remove all identities of the selected issuer from the current account only.
 * A verified local password must remain usable. No provider network call.
 */
final class PdoOidcUnlink implements OidcUnlinkStore
{
    public function __construct(private readonly \PDO $pdo)
    {
        if($pdo->getAttribute(\PDO::ATTR_DRIVER_NAME)!=='mysql'||$pdo->getAttribute(\PDO::ATTR_ERRMODE)!==\PDO::ERRMODE_EXCEPTION||$pdo->getAttribute(\PDO::ATTR_EMULATE_PREPARES)||$pdo->getAttribute(\PDO::ATTR_PERSISTENT))throw new \InvalidArgumentException('Dedicated native PDO required');
    }

    public function unlink(OidcProvider $provider,#[\SensitiveParameter] string $digest,#[\SensitiveParameter] string $password):bool
    {
        if(strlen($digest)!==32||strlen($password)<1||strlen($password)>1024||$this->pdo->inTransaction())return false;
        try{
            if((int)$this->pdo->query('SELECT @@autocommit')->fetchColumn()!==1)return false;
            // Expensive password verification outside the transaction. Revalidate under account-first lock.
            $sql="SELECT u.id,u.password_hash FROM users u JOIN sessions s ON s.user_id=u.id WHERE s.token_digest=? AND s.revoked_at IS NULL AND s.expires_at>UTC_TIMESTAMP(6) AND s.created_at>UTC_TIMESTAMP(6)-INTERVAL 5 MINUTE AND u.state='ACTIVE' AND u.email_verified_at IS NOT NULL";
            $row=$this->q($sql,[$digest])->fetch(\PDO::FETCH_ASSOC);
            if(!is_array($row)||!is_string($row['id']??null)||strlen($row['id'])!==16||!is_string($row['password_hash']??null)||!Credentials::verifyPassword($password,$row['password_hash']))return false;
            $u=$row['id'];$hash=$row['password_hash'];
            if(!$this->pdo->beginTransaction())throw new \RuntimeException('Transaction unavailable');
            $locked=$this->q("SELECT password_hash FROM users WHERE id=? AND state='ACTIVE' AND email_verified_at IS NOT NULL FOR UPDATE",[$u])->fetchColumn();
            if(!is_string($locked)||!hash_equals($hash,$locked)||$this->q('SELECT user_id FROM admin_principals WHERE user_id=? FOR UPDATE',[$u])->fetchColumn()!==false||!$this->fresh($sql,$digest,$u,$hash))return $this->abort();
            $removed=$this->q('DELETE FROM identities WHERE user_id=? AND issuer=?',[$u,$provider->issuer])->rowCount();
            if($removed<1||!$this->fresh($sql,$digest,$u,$hash))return $this->abort();
            $this->q('UPDATE sessions SET revoked_at=UTC_TIMESTAMP(6) WHERE user_id=? AND revoked_at IS NULL',[$u]);
            if(!$this->pdo->commit())throw new \RuntimeException('Commit not confirmed');
            return true;
        }catch(\Throwable){try{if($this->pdo->inTransaction())$this->pdo->rollBack();}catch(\Throwable){}throw new \RuntimeException('Identity unlink not confirmed');}
    }

    private function fresh(string $sql,string $digest,string $u,string $hash):bool
    {
        $row=$this->q($sql.' FOR UPDATE',[$digest])->fetch(\PDO::FETCH_ASSOC);
        return is_array($row)&&($row['id']??null)===$u&&is_string($row['password_hash']??null)&&hash_equals($hash,$row['password_hash']);
    }
    private function abort():bool
    {
        if(!$this->pdo->rollBack())throw new \RuntimeException('Rollback not confirmed');
        return false;
    }
    private function q(string $sql,#[\SensitiveParameter] array $args):\PDOStatement
    {
        $q=$this->pdo->prepare($sql);if(!$q->execute($args))throw new \RuntimeException('Query not confirmed');return $q;
    }
}
