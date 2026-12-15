<?php
declare(strict_types=1);
namespace Celebritte\Identity;

/** Never joins an existing account by email. Link requires explicit authenticated intent. */
final class PdoFederatedAccounts implements FederatedAccountStore,OidcLinkGate
{
    public function __construct(private readonly \PDO $pdo)
    {
        if($pdo->getAttribute(\PDO::ATTR_DRIVER_NAME)!=='mysql'||$pdo->getAttribute(\PDO::ATTR_ERRMODE)!==\PDO::ERRMODE_EXCEPTION||$pdo->getAttribute(\PDO::ATTR_EMULATE_PREPARES)||$pdo->getAttribute(\PDO::ATTR_PERSISTENT))throw new \InvalidArgumentException('Dedicated native PDO required');
    }
    public function permitsLink(#[\SensitiveParameter] string $baseDigest,#[\SensitiveParameter] string $password):bool
    {
        if(strlen($baseDigest)!==32||strlen($password)<1||strlen($password)>1024||$this->pdo->inTransaction())return false;
        // Do not verify a password against a stale caller snapshot. Recheck after expensive Argon2id.
        try{
            if((int)$this->pdo->query('SELECT @@autocommit')->fetchColumn()!==1)return false;
            $sql="SELECT u.password_hash FROM users u JOIN sessions s ON s.user_id=u.id LEFT JOIN admin_principals a ON a.user_id=u.id WHERE s.token_digest=? AND s.revoked_at IS NULL AND s.expires_at>UTC_TIMESTAMP(6) AND s.created_at>UTC_TIMESTAMP(6)-INTERVAL 5 MINUTE AND u.state='ACTIVE' AND u.email_verified_at IS NOT NULL AND a.user_id IS NULL";
            $hash=$this->q($sql,[$baseDigest])->fetchColumn();
            if(!is_string($hash)||!Credentials::verifyPassword($password,$hash))return false;
            $fresh=$this->q($sql,[$baseDigest])->fetchColumn();
            return is_string($fresh)&&hash_equals($hash,$fresh);
        }catch(\Throwable){throw new \RuntimeException('Link proof not confirmed');}
    }

    public function authenticate(OidcIdentity $identity,string $mode,?string $slug,string $locale,?string $baseDigest):array
    {
        if(!in_array($mode,['login','signup','link'],true)||!in_array($locale,['es','en','pt'],true)||($mode==='signup')!==($slug!==null)||($mode==='link')!==($baseDigest!==null)||($baseDigest!==null&&strlen($baseDigest)!==32))throw new \InvalidArgumentException('Invalid identity intent');
        if($slug!==null)ProfileSlug::validate($slug);
        if($this->pdo->inTransaction())throw new \LogicException('Independent account transaction required');
        try{
            if((int)$this->pdo->query('SELECT @@autocommit')->fetchColumn()!==1||!$this->pdo->beginTransaction())throw new \RuntimeException('Identity transaction unavailable');
            if(!$this->live($identity))return $this->finish(['result'=>'DENIED']);
            // Lookup resolves an ID only. Login rechecks link and account under account-first lock.
            $candidate=$this->q('SELECT user_id FROM identities WHERE issuer=? AND subject=?',[$identity->issuer,$identity->subject])->fetchColumn();
            if($mode==='link'){
                $u=$this->q("SELECT u.id FROM users u JOIN sessions s ON s.user_id=u.id WHERE s.token_digest=? AND s.revoked_at IS NULL AND s.expires_at>UTC_TIMESTAMP(6) AND s.created_at>UTC_TIMESTAMP(6)-INTERVAL 5 MINUTE AND u.state='ACTIVE' AND u.email_verified_at IS NOT NULL FOR UPDATE",[$baseDigest])->fetchColumn();
                if(!is_string($u)||strlen($u)!==16)return $this->finish(['result'=>'DENIED']);
                // Do not let a federated login become an administrative authentication shortcut.
                if($this->q('SELECT user_id FROM admin_principals WHERE user_id=? FOR UPDATE',[$u])->fetchColumn()!==false)return $this->finish(['result'=>'DENIED']);
                $current=$this->q('SELECT user_id FROM identities WHERE issuer=? AND subject=? FOR UPDATE',[$identity->issuer,$identity->subject])->fetchColumn();
                if($current!==false)return $this->finishLive($identity,['result'=>$current===$u?'ALREADY_LINKED':'DENIED']);
                if(!$this->live($identity))return $this->finish(['result'=>'DENIED']);
                $this->one('INSERT INTO identities(user_id,issuer,subject,created_at) VALUES(?,?,?,UTC_TIMESTAMP(6))',[$u,$identity->issuer,$identity->subject]);
                // Session may expire while the identity insert waits. Check before revoking it.
                $fresh=$this->q("SELECT u.id FROM users u JOIN sessions s ON s.user_id=u.id WHERE s.token_digest=? AND s.revoked_at IS NULL AND s.expires_at>UTC_TIMESTAMP(6) AND s.created_at>UTC_TIMESTAMP(6)-INTERVAL 5 MINUTE AND u.state='ACTIVE' AND u.email_verified_at IS NOT NULL FOR UPDATE",[$baseDigest])->fetchColumn();
                if($fresh!==$u)return $this->abort();
                // Rotate all sessions after adding a new login method. Require fresh login.
                $this->q('UPDATE sessions SET revoked_at=UTC_TIMESTAMP(6) WHERE user_id=? AND revoked_at IS NULL',[$u]);
                return $this->finishLive($identity,['result'=>'LINKED']);
            }
            if($candidate!==false){
                if(!is_string($candidate)||strlen($candidate)!==16)throw new \RuntimeException('Invalid identity mapping');
                if($this->q("SELECT id FROM users WHERE id=? AND state='ACTIVE' AND email_verified_at IS NOT NULL FOR UPDATE",[$candidate])->fetchColumn()!==$candidate)return $this->finish(['result'=>'DENIED']);
                if($this->q('SELECT user_id FROM identities WHERE issuer=? AND subject=? FOR UPDATE',[$identity->issuer,$identity->subject])->fetchColumn()!==$candidate)return $this->finish(['result'=>'DENIED']);
                if($this->q('SELECT user_id FROM admin_principals WHERE user_id=? FOR UPDATE',[$candidate])->fetchColumn()!==false)return $this->finish(['result'=>'DENIED']);
                if(!$this->live($identity))return $this->finish(['result'=>'DENIED']);
                return $this->session($candidate,$identity);
            }
            if($mode!=='signup')return $this->finish(['result'=>'DENIED']);
            // Non-authoritative emails must be locally verified before creating any account row.
            if(!$identity->authoritativeEmail||$identity->email===null)return $this->finish(['result'=>'EMAIL_PROOF_REQUIRED']);
            if($this->q('SELECT id FROM users WHERE email_key=? FOR UPDATE',[$identity->email])->fetchColumn()!==false)return $this->finish(['result'=>'DENIED']);
            if($this->q('SELECT user_id FROM profiles WHERE slug=? FOR UPDATE',[$slug])->fetchColumn()!==false)return $this->finish(['result'=>'DENIED']);
            if(!$this->live($identity))return $this->finish(['result'=>'DENIED']);
            $u=random_bytes(16);$w=random_bytes(16);
            $this->one("INSERT INTO users(id,email_key,password_hash,email_verified_at,state,locale,created_at) VALUES(?,?,NULL,UTC_TIMESTAMP(6),'ACTIVE',?,UTC_TIMESTAMP(6))",[$u,$identity->email,$locale]);
            $this->one('INSERT INTO identities(user_id,issuer,subject,created_at) VALUES(?,?,?,UTC_TIMESTAMP(6))',[$u,$identity->issuer,$identity->subject]);
            $this->one('INSERT INTO workspaces(id,created_at) VALUES(?,UTC_TIMESTAMP(6))',[$w]);
            $this->one("INSERT INTO memberships(workspace_id,user_id,role,state,created_at) VALUES(?,?,'OWNER','ACTIVE',UTC_TIMESTAMP(6))",[$w,$u]);
            $this->one('INSERT INTO profiles(user_id,workspace_id,slug,public_opt_in,created_at) VALUES(?,?,?,0,UTC_TIMESTAMP(6))',[$u,$w,$slug]);
            return $this->session($u,$identity);
        }catch(\Throwable){try{if($this->pdo->inTransaction())$this->pdo->rollBack();}catch(\Throwable){}throw new \RuntimeException('Federated account not confirmed');}
    }
    private function live(OidcIdentity $identity):bool
    {
        $now=$this->pdo->query('SELECT UNIX_TIMESTAMP()')->fetchColumn();
        if((!is_int($now)&&!is_string($now))||!preg_match('/\A[1-9][0-9]{0,11}\z/D',(string)$now)||(int)$now>253402300799)throw new \RuntimeException('Invalid identity clock');
        return (int)$now<$identity->validUntil;
    }
    private function session(string $u,OidcIdentity $identity):array
    {
        $token=Credentials::issueToken();$this->one('INSERT INTO sessions(token_digest,user_id,created_at,expires_at) VALUES(?,?,UTC_TIMESTAMP(6),UTC_TIMESTAMP(6)+INTERVAL 12 HOUR)',[Credentials::tokenDigest($token),$u]);
        return $this->finishLive($identity,['result'=>'AUTHENTICATED','token'=>$token]);
    }
    /** A proof that expired during writes cannot authorize a durable link, account or session. */
    private function finishLive(OidcIdentity $identity,array $out):array
    {
        return $this->live($identity)?$this->finish($out):$this->abort();
    }
    private function abort():array
    {
        if(!$this->pdo->rollBack())throw new \RuntimeException('Federated rollback not confirmed');
        return ['result'=>'DENIED'];
    }
    private function q(string $sql,#[\SensitiveParameter] array $params):\PDOStatement{$q=$this->pdo->prepare($sql);if(!$q->execute($params))throw new \RuntimeException('Identity query not confirmed');return $q;}
    private function one(string $sql,array $params):void{if($this->q($sql,$params)->rowCount()!==1)throw new \RuntimeException('Identity write not confirmed');}
    private function finish(array $out):array{if(!$this->pdo->commit())throw new \RuntimeException('Identity commit not confirmed');return $out;}
}
