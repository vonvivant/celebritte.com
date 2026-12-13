<?php
declare(strict_types=1);
namespace Celebritte\Admin;

/** Explicit trusted offline operator only; never expose through web API. */
final class PdoAdminProvisioner
{
    public function __construct(private readonly \PDO $pdo,private readonly AdminSeedVault $vault)
    {
        if(PHP_SAPI!=='cli'||$pdo->getAttribute(\PDO::ATTR_DRIVER_NAME)!=='mysql'||$pdo->getAttribute(\PDO::ATTR_ERRMODE)!==\PDO::ERRMODE_EXCEPTION||$pdo->getAttribute(\PDO::ATTR_EMULATE_PREPARES)||$pdo->getAttribute(\PDO::ATTR_PERSISTENT))throw new \RuntimeException('Offline native PDO required');
    }
    public function enroll(string $user,string $role,int $expected,#[\SensitiveParameter] string $seed,#[\SensitiveParameter] string $proof,string $reason,int $operator):string
    {
        if(!in_array($role,AdminPolicy::ROLES,true)||strlen($seed)!==20||!preg_match('/\A[0-9]{6}\z/D',$proof))throw new \InvalidArgumentException('Invalid enrollment');
        return $this->change($user,$expected,$reason,$operator,$role,$seed,$proof);
    }
    public function disable(string $user,int $expected,string $reason,int $operator):string
    {if($expected<1)throw new \InvalidArgumentException('Existing generation required');return $this->change($user,$expected,$reason,$operator,null,null,null);}
    private function change(string $user,int $expected,string $reason,int $operator,?string $role,#[\SensitiveParameter] ?string $seed,#[\SensitiveParameter] ?string $proof):string
    {
        if(!preg_match('/\A[0-9a-f]{32}\z/D',$user)||$expected<0||$expected>=999999999999999999||$operator<0||strlen($reason)<3||strlen($reason)>240||trim($reason)!==$reason||preg_match('//u',$reason)!==1||preg_match('/[\x00-\x1f\x7f]/',$reason))throw new \InvalidArgumentException('Invalid operator request');
        if($this->pdo->inTransaction()||(int)$this->pdo->query('SELECT @@autocommit')->fetchColumn()!==1)throw new \LogicException('Independent provisioning required');
        $id=hex2bin($user);
        try{
            if(!$this->pdo->beginTransaction())throw new \RuntimeException('Provisioning unavailable');
            $account=$this->q('SELECT state,email_verified_at,password_hash IS NOT NULL AS has_password FROM users WHERE id=? FOR UPDATE',[$id])->fetch(\PDO::FETCH_ASSOC);
            if($account===false)return $this->finish('NOT_FOUND');
            if($role!==null&&($account['state']!=='ACTIVE'||$account['email_verified_at']===null||!in_array($account['has_password'],[1,'1'],true)))return $this->finish('DENIED');
            $old=$this->q('SELECT role,enabled,generation,seed_envelope FROM admin_principals WHERE user_id=? FOR UPDATE',[$id])->fetch(\PDO::FETCH_ASSOC);
            if($old===false?$expected!==0:(string)$old['generation']!==(string)$expected)return $this->finish('CONFLICT');
            $now=$this->pdo->query('SELECT UNIX_TIMESTAMP()')->fetchColumn();if((!is_int($now)&&!is_string($now))||!preg_match('/\A[1-9][0-9]{0,11}\z/D',(string)$now)||(int)$now>253402300799)throw new \RuntimeException('Invalid database clock');$now=(int)$now;
            $next=$expected+1;
            if($role!==null){
                if($old!==false){$prior=$this->vault->open($user,$old['seed_envelope']);try{if(hash_equals($prior,$seed))return $this->finish('REUSED_SEED');}finally{sodium_memzero($prior);}}
                $counter=AdminTotp::accept($seed,$proof,$now,-1);if($counter===null)return $this->finish('INVALID_PROOF');
                $envelope=$this->vault->seal($user,$seed);
                if($old===false)$this->one('INSERT INTO admin_principals(user_id,role,enabled,seed_envelope,last_counter,generation) VALUES(?,?,1,?,?,1)',[$id,$role,$envelope,$counter]);
                else $this->one('UPDATE admin_principals SET role=?,enabled=1,seed_envelope=?,last_counter=?,generation=? WHERE user_id=? AND generation=?',[$role,$envelope,$counter,$next,$id,$expected]);
                $operation=$old===false?'ENROLL':'ROTATE';
            }else{
                if($old===false)return $this->finish('NOT_FOUND');
                if(in_array($old['enabled'],[0,'0'],true))return $this->finish('UNCHANGED');
                $this->one('UPDATE admin_principals SET enabled=0,generation=? WHERE user_id=? AND generation=?',[$next,$id,$expected]);$operation='DISABLE';
            }
            $this->q('UPDATE admin_sessions SET revoked_at=? WHERE user_id=? AND revoked_at IS NULL',[$now,$id]);
            $this->one('INSERT INTO admin_provision_audit(id,user_id,operator_uid,operation,generation,reason,created_at) VALUES(?,?,?,?,?,?,?)',[random_bytes(16),$id,$operator,$operation,$next,$reason,$now]);
            return $this->finish($operation);
        }catch(\Throwable){try{if($this->pdo->inTransaction())$this->pdo->rollBack();}catch(\Throwable){}throw new \RuntimeException('Provisioning not confirmed; inspect generation before retry');}
    }
    private function q(string $sql,#[\SensitiveParameter] array $params):\PDOStatement{$s=$this->pdo->prepare($sql);if(!$s->execute($params))throw new \RuntimeException('Provisioning query not confirmed');return $s;}
    private function one(string $sql,#[\SensitiveParameter] array $params):void{if($this->q($sql,$params)->rowCount()!==1)throw new \RuntimeException('Provisioning write not confirmed');}
    private function finish(string $out):string{if(!$this->pdo->commit())throw new \RuntimeException('Provisioning commit not confirmed');return $out;}
}
