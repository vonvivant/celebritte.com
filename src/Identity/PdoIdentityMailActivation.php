<?php
declare(strict_types=1);
namespace Celebritte\Identity;

interface IdentityMailActivation
{
    public function activate(string $token,string $password):bool;
}

/** Mailbox proof and chosen credential commit together. The legacy verification adapter is not mounted here. */
final class PdoIdentityMailActivation implements IdentityMailActivation
{
    public function __construct(private readonly \PDO $pdo){IdentityMailPdo::ready($pdo);}
    public function activate(#[\SensitiveParameter] string $token,#[\SensitiveParameter] string $password):bool
    {
        $hash=Credentials::hashPassword($password);
        try{$digest=Credentials::tokenDigest($token);}catch(\InvalidArgumentException){return false;}
        IdentityMailPdo::ready($this->pdo);
        try{
            if(!$this->pdo->beginTransaction())throw new \RuntimeException('Activation transaction unavailable');
            $user=IdentityMailPdo::q($this->pdo,"SELECT user_id FROM identity_tokens WHERE token_digest=? AND purpose='VERIFY_EMAIL'",[$digest])->fetchColumn();
            $done=false;
            if(is_string($user)&&strlen($user)===16){
                $email=IdentityMailPdo::q($this->pdo,"SELECT email_key FROM users WHERE id=? AND state='ACTIVE' AND email_verified_at IS NULL FOR UPDATE",[$user])->fetchColumn();
                if(is_string($email)){
                    $address=IdentityMailPdo::q($this->pdo,'SELECT email_digest FROM identity_mail_outbox WHERE token_digest=?',[$digest])->fetchColumn();
                    if(is_string($address)&&hash_equals(hash('sha256',$email,true),$address)){
                        $claim=IdentityMailPdo::q($this->pdo,"UPDATE identity_tokens SET consumed_at=UTC_TIMESTAMP(6) WHERE token_digest=? AND user_id=? AND purpose='VERIFY_EMAIL' AND consumed_at IS NULL AND revoked_at IS NULL AND expires_at>UTC_TIMESTAMP(6)",[$digest,$user]);
                        if($claim->rowCount()===1){
                            IdentityMailPdo::one($this->pdo,"UPDATE users SET password_hash=?,email_verified_at=UTC_TIMESTAMP(6) WHERE id=? AND state='ACTIVE' AND email_verified_at IS NULL",[$hash,$user]);
                            IdentityMailPdo::q($this->pdo,"UPDATE identity_tokens SET revoked_at=UTC_TIMESTAMP(6) WHERE user_id=? AND purpose='VERIFY_EMAIL' AND consumed_at IS NULL AND revoked_at IS NULL",[$user]);
                            $done=true;
                        }
                    }
                }
            }
            if(!$this->pdo->commit())throw new \RuntimeException('Activation commit not confirmed');
            return $done;
        }catch(\Throwable){try{if($this->pdo->inTransaction())$this->pdo->rollBack();}catch(\Throwable){}throw new \RuntimeException('Activation not confirmed');}
    }
}
