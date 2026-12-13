<?php
declare(strict_types=1);
namespace Celebritte\Admin;

use Celebritte\Identity\Credentials;

/** Administrative authentication is additional to a live customer session, never a workspace privilege. */
final class PdoAdminAccess
{
    public function __construct(private readonly \PDO $pdo,private readonly AdminSeedVault $vault,private readonly AdminThrottle $quota)
    {
        if($pdo->getAttribute(\PDO::ATTR_DRIVER_NAME)!=='mysql'||$pdo->getAttribute(\PDO::ATTR_ERRMODE)!==\PDO::ERRMODE_EXCEPTION||$pdo->getAttribute(\PDO::ATTR_EMULATE_PREPARES)||$pdo->getAttribute(\PDO::ATTR_PERSISTENT))throw new \InvalidArgumentException('Dedicated native PDO required');
    }
    /** Separate global/peer/session and account quotas precede password and MFA checks. */
    public function elevate(#[\SensitiveParameter] string $base,#[\SensitiveParameter] string $password,#[\SensitiveParameter] string $code,string $peer):?array
    {
        if(strlen($base)!==32||strlen($password)<1||strlen($password)>1024||!preg_match('/\A[0-9]{6}\z/D',$code))return null;
        if(!$this->quota->allow('elevate',$peer,$base))throw new AdminThrottled('Administrative quota exhausted');
        $this->independent();
        // Expensive password check outside a transaction. Recheck the identical hash under lock.
        $candidate=$this->q("SELECT u.id,u.password_hash FROM sessions s JOIN users u ON u.id=s.user_id JOIN admin_principals a ON a.user_id=u.id WHERE s.token_digest=? AND s.revoked_at IS NULL AND s.expires_at>UTC_TIMESTAMP(6) AND u.state='ACTIVE' AND u.email_verified_at IS NOT NULL AND a.enabled=1",[$base])->fetch(\PDO::FETCH_ASSOC);
        if($candidate===false)return null;
        self::user($candidate['id']);if(!$this->quota->account($candidate['id']))throw new AdminThrottled('Administrative quota exhausted');
        if(!is_string($candidate['password_hash'])||!Credentials::verifyPassword($password,$candidate['password_hash']))return null;
        try{
            $this->begin();
            $row=$this->q("SELECT u.id,u.password_hash,a.role,a.seed_envelope,a.last_counter,a.generation,FLOOR(UNIX_TIMESTAMP(s.expires_at)) AS base_expiry FROM sessions s JOIN users u ON u.id=s.user_id JOIN admin_principals a ON a.user_id=u.id WHERE s.token_digest=? AND s.revoked_at IS NULL AND s.expires_at>UTC_TIMESTAMP(6) AND u.state='ACTIVE' AND u.email_verified_at IS NOT NULL AND a.enabled=1 FOR UPDATE",[$base])->fetch(\PDO::FETCH_ASSOC);
            if($row===false||!is_string($row['password_hash'])||$candidate['id']!==$row['id']||!hash_equals($candidate['password_hash'],$row['password_hash']))return $this->finish(null);
            $user=self::user($row['id']);$generation=self::number($row['generation'],1,999999999999999999);
            if(!in_array($row['role'],AdminPolicy::ROLES,true))throw new \RuntimeException('Invalid role');
            $last=self::number($row['last_counter'],-1,8446743359);
            $now=$this->clock();$expiry=min($now+900,self::number($row['base_expiry'],1,253402300799));
            if($expiry<=$now)return $this->finish(null);
            $seed=$this->vault->open($user,$row['seed_envelope']);
            try{$counter=AdminTotp::accept($seed,$code,$now,$last);}finally{sodium_memzero($seed);}
            if($counter===null)return $this->finish(null);
            $this->one('UPDATE admin_principals SET last_counter=? WHERE user_id=? AND generation=? AND last_counter=? AND enabled=1',[$counter,$row['id'],$generation,$last]);
            // A new password+TOTP elevation replaces prior admin sessions, not customer sessions.
            $this->q('UPDATE admin_sessions SET revoked_at=? WHERE user_id=? AND revoked_at IS NULL',[$now,$row['id']]);
            $token=Credentials::issueToken();$digest=Credentials::tokenDigest($token);
            $this->one('INSERT INTO admin_sessions(token_digest,user_id,base_digest,generation,issued_at,expires_at,mfa_at) VALUES(?,?,?,?,?,?,?)',[$digest,$row['id'],$base,$generation,$now,$expiry,$now]);
            $this->auditWithin($row['id'],'admin.elevate',$row['id'],'MFA verified',['generation'=>(string)$generation],$now);
            return $this->finish(['token'=>$token,'expiresAt'=>$expiry,'role'=>$row['role']]);
        }catch(\Throwable){$this->fail();}
    }

    /** Must be called on this exact connection inside the protected operation's transaction. */
    public function actorWithin(#[\SensitiveParameter] string $admin,#[\SensitiveParameter] string $base,string $permission,bool $stepUp):?array
    {
        if(!$this->pdo->inTransaction())throw new \LogicException('Administrative operation requires a transaction');
        if(strlen($admin)!==32||strlen($base)!==32)return null;
        $row=$this->q("SELECT u.id,a.role,ad.mfa_at,ad.issued_at,ad.expires_at,FLOOR(UNIX_TIMESTAMP(s.expires_at)) AS base_expiry FROM admin_sessions ad JOIN admin_principals a ON a.user_id=ad.user_id AND a.generation=ad.generation JOIN users u ON u.id=a.user_id JOIN sessions s ON s.token_digest=ad.base_digest AND s.user_id=u.id WHERE ad.token_digest=? AND ad.base_digest=? AND ad.revoked_at IS NULL AND ad.expires_at>UNIX_TIMESTAMP() AND a.enabled=1 AND s.revoked_at IS NULL AND s.expires_at>UTC_TIMESTAMP(6) AND u.state='ACTIVE' AND u.email_verified_at IS NOT NULL FOR UPDATE",[$admin,$base])->fetch(\PDO::FETCH_ASSOC);
        if($row===false||!AdminPolicy::permits($row['role'],$permission))return null;
        $now=$this->clock();$issued=self::number($row['issued_at'],1,253402300799);$mfa=self::number($row['mfa_at'],1,253402300799);$expiry=self::number($row['expires_at'],1,253402300799);
        $baseExpiry=self::number($row['base_expiry'],1,253402300799);
        if(!AdminWindow::permits($now,$issued,$mfa,$expiry,$baseExpiry,$stepUp))return null;
        return ['id'=>self::user($row['id']),'role'=>$row['role'],'now'=>$now,'issuedAt'=>$issued,'mfaAt'=>$mfa,'expiresAt'=>$expiry,'baseExpiresAt'=>$baseExpiry];
    }

    /** Principal and session locks are retained until commit; check time again after dependent locks/writes. */
    public function freshNow(array $actor):int
    {
        if(!$this->pdo->inTransaction())throw new \LogicException('Administrative write requires transaction');
        $now=$this->clock();
        if($now<$actor['now']||!AdminWindow::permits($now,$actor['issuedAt'],$actor['mfaAt'],$actor['expiresAt'],$actor['baseExpiresAt'],true))throw new AdminStepUpRequired('Administrative elevation expired');
        return $now;
    }

    public function revoke(#[\SensitiveParameter] string $admin,#[\SensitiveParameter] string $base):void
    {
        if(strlen($admin)!==32||strlen($base)!==32)return;
        $this->independent();
        $this->q('UPDATE admin_sessions SET revoked_at=UNIX_TIMESTAMP() WHERE token_digest=? AND base_digest=? AND revoked_at IS NULL',[$admin,$base]);
    }

    /** Append-only, structured, no user-supplied secrets or before/after credentials. */
    public function auditWithin(string $actor,string $operation,string $subject,string $reason,array $detail,int $now):void
    {
        if(!$this->pdo->inTransaction())throw new \LogicException('Audit requires transaction');
        self::user($actor);self::user($subject);
        if(!preg_match('/\A[a-z][a-z0-9.]{0,47}\z/D',$operation)||strlen($reason)<3||strlen($reason)>240||preg_match('//u',$reason)!==1||preg_match('/[\x00-\x1f\x7f]/',$reason)||$now<1||$now>253402300799)throw new \InvalidArgumentException('Invalid audit entry');
        $json=json_encode($detail,JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES);
        if(strlen($json)>16384)throw new \InvalidArgumentException('Audit detail exceeds budget');
        $this->one('INSERT INTO admin_audit(id,actor_id,operation,subject_id,reason,detail_json,created_at) VALUES(?,?,?,?,?,?,?)',[random_bytes(16),$actor,$operation,$subject,$reason,$json,$now]);
    }
    public function connectionIs(\PDO $pdo):bool{return $pdo===$this->pdo;}
    private function independent():void{if($this->pdo->inTransaction()||(int)$this->pdo->query('SELECT @@autocommit')->fetchColumn()!==1)throw new \LogicException('Independent admin transaction required');}
    private function begin():void{if(!$this->pdo->beginTransaction())throw new \RuntimeException('Admin transaction unavailable');}
    private function q(string $sql,#[\SensitiveParameter] array $params):\PDOStatement{$s=$this->pdo->prepare($sql);if(!$s->execute($params))throw new \RuntimeException('Admin query not confirmed');return $s;}
    private function one(string $sql,#[\SensitiveParameter] array $params):void{if($this->q($sql,$params)->rowCount()!==1)throw new \RuntimeException('Admin write not confirmed');}
    private function clock():int{return self::number($this->pdo->query('SELECT UNIX_TIMESTAMP()')->fetchColumn(),30,253402300799);}
    private static function user(mixed $id):string{if(!is_string($id)||strlen($id)!==16)throw new \RuntimeException('Invalid administrator identity');return bin2hex($id);}
    private static function number(mixed $v,int $min,int $max):int{if((!is_int($v)&&!is_string($v))||!preg_match('/\A(?:-1|0|[1-9][0-9]{0,17})\z/D',(string)$v)||(int)$v<$min||(int)$v>$max)throw new \RuntimeException('Invalid admin numeric state');return (int)$v;}
    private function finish(?array $result):?array{if(!$this->pdo->commit())throw new \RuntimeException('Admin commit unconfirmed');return $result;}
    private function fail():never{try{if($this->pdo->inTransaction())$this->pdo->rollBack();}catch(\Throwable){}throw new \RuntimeException('Administrative operation not confirmed');}
}
