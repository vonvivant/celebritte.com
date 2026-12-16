<?php
declare(strict_types=1);
namespace Celebritte\Identity;

interface IdentityMailRequests
{
    /** Uniform caller response: no address/account existence, token or queue ID is returned. */
    public function request(string $email,string $purpose):void;
}
final class IdentityMailConflict extends \RuntimeException {}

/** Common transaction-only insertion; expiry is the same contract as the existing token consumers. */
final readonly class IdentityMailInsert
{
    public function __construct(private \PDO $pdo,private IdentityMailVault $vault){}
    public function enqueue(string $user,string $email,string $purpose,string $locale):void
    {
        if(!$this->pdo->inTransaction()||strlen($user)!==16||EmailKey::normalize($email)!==$email||!in_array($purpose,['VERIFY_EMAIL','RESET_PASSWORD'],true)||!in_array($locale,['es','en','pt'],true))throw new \LogicException('Invalid identity mail insert');
        $token=Credentials::issueToken();
        try{
            $digest=Credentials::tokenDigest($token);$address=hash('sha256',$email,true);
            $envelope=$this->vault->seal($token,$user,$purpose,$address,$locale);
            $ttl=$purpose==='VERIFY_EMAIL'?86400:1800;
            $this->one('INSERT INTO identity_tokens(token_digest,user_id,purpose,created_at,expires_at) VALUES(?,?,?,UTC_TIMESTAMP(6),TIMESTAMPADD(SECOND,?,UTC_TIMESTAMP(6)))',[$digest,$user,$purpose,$ttl]);
            $this->one('INSERT INTO identity_mail_outbox(token_digest,email_digest,locale,envelope,available_at,created_at) VALUES(?,?,?,?,UTC_TIMESTAMP(6),UTC_TIMESTAMP(6))',[$digest,$address,$locale,$envelope]);
        }finally{sodium_memzero($token);}
    }
    private function one(string $sql,#[\SensitiveParameter] array $args):void
    {$q=$this->pdo->prepare($sql);if(!$q->execute($args)||$q->rowCount()!==1)throw new \RuntimeException('Mail insert not confirmed');}
}

final class PdoIdentityMailSignup implements RegistrationStore
{
    public function __construct(private readonly \PDO $pdo,private readonly IdentityMailVault $vault){IdentityMailPdo::ready($pdo);}
    public function create(string $userId,string $workspaceId,string $emailKey,#[\SensitiveParameter] string $passwordHash,string $slug,string $locale):void
    {
        if(!preg_match('/\A[0-9a-f]{32}\z/D',$userId)||!preg_match('/\A[0-9a-f]{32}\z/D',$workspaceId)||$userId===$workspaceId||EmailKey::normalize($emailKey)!==$emailKey||ProfileSlug::validate($slug)!==$slug||!in_array($locale,['es','en','pt'],true)||Credentials::needsRehash($passwordHash))throw new \InvalidArgumentException('Invalid account record');
        IdentityMailPdo::ready($this->pdo);
        $u=hex2bin($userId);$w=hex2bin($workspaceId);$committing=false;
        try{
            if(!$this->pdo->beginTransaction())throw new \RuntimeException('Transaction unavailable');
            IdentityMailPdo::one($this->pdo,'INSERT INTO users(id,email_key,password_hash,locale,created_at) VALUES(?,?,?,?,UTC_TIMESTAMP(6))',[$u,$emailKey,$passwordHash,$locale]);
            IdentityMailPdo::one($this->pdo,'INSERT INTO workspaces(id,created_at) VALUES(?,UTC_TIMESTAMP(6))',[$w]);
            IdentityMailPdo::one($this->pdo,"INSERT INTO memberships(workspace_id,user_id,role,created_at) VALUES(?,?,'OWNER',UTC_TIMESTAMP(6))",[$w,$u]);
            IdentityMailPdo::one($this->pdo,'INSERT INTO profiles(user_id,workspace_id,slug,created_at) VALUES(?,?,?,UTC_TIMESTAMP(6))',[$u,$w,$slug]);
            (new IdentityMailInsert($this->pdo,$this->vault))->enqueue($u,$emailKey,'VERIFY_EMAIL',$locale);
            $committing=true;if(!$this->pdo->commit())throw new \RuntimeException('Commit not confirmed');
        }catch(\Throwable $e){
            $rolled=false;try{if($this->pdo->inTransaction())$rolled=$this->pdo->rollBack();}catch(\Throwable){}
            if(!$committing&&$rolled&&$e instanceof \PDOException&&in_array($e->errorInfo[1]??null,[1062,'1062'],true))throw new IdentityMailConflict('Account not created');
            throw new \RuntimeException('Signup mail transaction not confirmed');
        }
    }
}

/** Account lookup, token rotation and encrypted outbox insertion commit together. */
final class PdoIdentityMailRequests implements IdentityMailRequests
{
    public function __construct(private readonly \PDO $pdo,private readonly IdentityMailVault $vault){IdentityMailPdo::ready($pdo);}
    public function request(#[\SensitiveParameter] string $email,string $purpose):void
    {
        $email=EmailKey::normalize($email);
        if(!in_array($purpose,['VERIFY_EMAIL','RESET_PASSWORD'],true))throw new \InvalidArgumentException('Invalid mail purpose');
        IdentityMailPdo::ready($this->pdo);
        try{
            if(!$this->pdo->beginTransaction())throw new \RuntimeException('Transaction unavailable');
            $eligibility=$purpose==='VERIFY_EMAIL'?'email_verified_at IS NULL':'email_verified_at IS NOT NULL AND password_hash IS NOT NULL';
            $row=IdentityMailPdo::q($this->pdo,"SELECT id,locale FROM users WHERE email_key=? AND state='ACTIVE' AND ".$eligibility." FOR UPDATE",[$email])->fetch(\PDO::FETCH_ASSOC);
            if($row!==false){
                if(!is_string($row['id']??null)||strlen($row['id'])!==16||!in_array($row['locale']??null,['es','en','pt'],true))throw new \RuntimeException('Invalid account');
                // Database-side cooldown under the same account lock: an unauthenticated resend
                // cannot continuously invalidate a recently issued code, even across quota stores.
                $recent=IdentityMailPdo::q($this->pdo,'SELECT 1 FROM identity_tokens WHERE user_id=? AND purpose=? AND created_at>UTC_TIMESTAMP(6)-INTERVAL 60 SECOND LIMIT 1 FOR UPDATE',[$row['id'],$purpose])->fetchColumn();
                if($recent===false){
                    IdentityMailPdo::q($this->pdo,'UPDATE identity_tokens SET revoked_at=UTC_TIMESTAMP(6) WHERE user_id=? AND purpose=? AND consumed_at IS NULL AND revoked_at IS NULL',[$row['id'],$purpose]);
                    (new IdentityMailInsert($this->pdo,$this->vault))->enqueue($row['id'],$email,$purpose,$row['locale']);
                }
            }
            if(!$this->pdo->commit())throw new \RuntimeException('Commit not confirmed');
        }catch(\Throwable){try{if($this->pdo->inTransaction())$this->pdo->rollBack();}catch(\Throwable){}throw new \RuntimeException('Identity mail request not confirmed');}
    }
}
final class IdentityMailPdo
{
    public static function ready(\PDO $pdo):void
    {
        if($pdo->getAttribute(\PDO::ATTR_DRIVER_NAME)!=='mysql'||$pdo->getAttribute(\PDO::ATTR_ERRMODE)!==\PDO::ERRMODE_EXCEPTION||$pdo->getAttribute(\PDO::ATTR_EMULATE_PREPARES)||$pdo->getAttribute(\PDO::ATTR_PERSISTENT)||$pdo->inTransaction()||(int)$pdo->query('SELECT @@autocommit')->fetchColumn()!==1)throw new \RuntimeException('Dedicated native autocommit PDO required');
    }
    public static function q(\PDO $pdo,string $sql,#[\SensitiveParameter] array $args=[]):\PDOStatement
    {$q=$pdo->prepare($sql);if(!$q->execute($args))throw new \RuntimeException('Identity mail query not confirmed');return $q;}
    public static function one(\PDO $pdo,string $sql,#[\SensitiveParameter] array $args=[]):void
    {if(self::q($pdo,$sql,$args)->rowCount()!==1)throw new \RuntimeException('Identity mail write not confirmed');}
}
