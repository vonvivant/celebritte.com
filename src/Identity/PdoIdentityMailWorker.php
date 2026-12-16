<?php
declare(strict_types=1);
namespace Celebritte\Identity;

use Celebritte\Event\OrganizerMailTransport;
use Celebritte\Security\RateLimitStore;

/** Bounded worker for identity tokens only. Never automatically retries an uncertain SMTP result. */
final class PdoIdentityMailWorker
{
    public function __construct(private readonly \PDO $pdo,private readonly IdentityMailVault $vault,private readonly OrganizerMailTransport $mail,private readonly ?RateLimitStore $quota=null,private readonly int $perMinute=10,private readonly int $perQuarterHour=30){
        if($perMinute<1||$perMinute>20||$perQuarterHour<$perMinute||$perQuarterHour>120)throw new \InvalidArgumentException('Invalid worker quota');
        IdentityMailPdo::ready($pdo);
    }
    public function run(int $limit=10):array
    {
        if($limit<1||$limit>20)throw new \InvalidArgumentException('Invalid batch');
        IdentityMailPdo::ready($this->pdo);
        $counts=['quarantined'=>0,'claimed'=>0,'accepted'=>0,'transient_failure'=>0,'permanent_failure'=>0,'uncertain'=>0,'suppressed'=>0,'quotaLimited'=>false];
        try{
            $counts['quarantined']=IdentityMailPdo::q($this->pdo,"UPDATE identity_mail_outbox SET state='AMBIGUOUS',envelope=NULL,lease_until=NULL WHERE state='LEASED' AND lease_until<=UTC_TIMESTAMP(6) ORDER BY lease_until,token_digest LIMIT 100")->rowCount();
            for($i=0;$i<$limit;++$i){
                if($this->quota!==null&&!$this->quota->consume([[hash('sha256','celebritte-identity-mail-minute-v1'),$this->perMinute,60],[hash('sha256','celebritte-identity-mail-quarter-v1'),$this->perQuarterHour,900]])){
                    $counts['quotaLimited']=true;break;
                }
                $lease=$this->claim();if($lease===null)break;
                ++$counts['claimed'];[$digest,$attempt]=$lease;
                $result=$this->deliver($digest,$attempt);
                $this->complete($digest,$attempt,$result);
                ++$counts[$result];
            }
            return $counts;
        }catch(\Throwable){try{if($this->pdo->inTransaction())$this->pdo->rollBack();}catch(\Throwable){}throw new \RuntimeException('Identity mail batch not confirmed; do not resend uncertain lease');}
    }
    private function claim():?array
    {
        if(!$this->pdo->beginTransaction())throw new \RuntimeException('Transaction unavailable');
        $row=IdentityMailPdo::q($this->pdo,"SELECT token_digest,attempts FROM identity_mail_outbox WHERE state='PENDING' AND attempts<3 AND available_at<=UTC_TIMESTAMP(6) ORDER BY available_at,token_digest LIMIT 1 FOR UPDATE")->fetch(\PDO::FETCH_ASSOC);
        $lease=null;
        if($row!==false){
            $digest=$row['token_digest'];$attempt=(int)$row['attempts']+1;
            if(!is_string($digest)||strlen($digest)!==32||$attempt<1||$attempt>3)throw new \RuntimeException('Invalid claim');
            IdentityMailPdo::one($this->pdo,"UPDATE identity_mail_outbox SET state='LEASED',attempts=?,available_at=NULL,lease_until=UTC_TIMESTAMP(6)+INTERVAL 120 SECOND WHERE token_digest=? AND state='PENDING' AND attempts=?",[$attempt,$digest,$attempt-1]);
            $lease=[$digest,$attempt];
        }
        if(!$this->pdo->commit())throw new \RuntimeException('Claim commit not confirmed');
        return $lease;
    }
    private function current(string $digest,int $attempt):?array
    {
        $row=IdentityMailPdo::q($this->pdo,"SELECT o.envelope,o.email_digest,o.locale,t.user_id,t.purpose,u.email_key FROM identity_mail_outbox o JOIN identity_tokens t ON t.token_digest=o.token_digest JOIN users u ON u.id=t.user_id WHERE o.token_digest=? AND o.state='LEASED' AND o.attempts=? AND o.lease_until>UTC_TIMESTAMP(6) AND t.revoked_at IS NULL AND t.consumed_at IS NULL AND t.expires_at>UTC_TIMESTAMP(6) AND u.state='ACTIVE' AND ((t.purpose='VERIFY_EMAIL' AND u.email_verified_at IS NULL) OR (t.purpose='RESET_PASSWORD' AND u.email_verified_at IS NOT NULL AND u.password_hash IS NOT NULL))",[$digest,$attempt])->fetch(\PDO::FETCH_ASSOC);
        if($row===false)return null;
        if(!is_string($row['email_key']??null)||!is_string($row['email_digest']??null)||!hash_equals($row['email_digest'],hash('sha256',$row['email_key'],true)))return null;
        return $row;
    }
    private function deliver(string $digest,int $attempt):string
    {
        $token=null;$body=null;
        try{
            $row=$this->current($digest,$attempt);if($row===null)return 'suppressed';
            try{$token=$this->vault->open($row['envelope'],$digest,$row['user_id'],$row['purpose'],$row['email_digest'],$row['locale']);}
            catch(\Throwable){return 'permanent_failure';}
            $verify=$row['purpose']==='VERIFY_EMAIL';
            $copy=match($row['locale']){
                'es'=>$verify?['Verificá tu correo','Ingresá este código en el formulario de verificación y elegí tu contraseña:']:['Recuperá tu contraseña','Ingresá este código en el formulario de recuperación:'],
                'en'=>$verify?['Verify your email','Enter this code in the verification form and choose your password:']:['Reset your password','Enter this code in the password reset form:'],
                'pt'=>$verify?['Verifique seu e-mail','Digite este código no formulário de verificação e escolha sua senha:']:['Recupere sua senha','Digite este código no formulário de recuperação:'],
            };
            $body=$copy[1]."\n\n".$token."\n\nhttps://celebritte.com/identity-mail-lab/".($verify?'verify':'reset')."\n";
            // Recheck the entire lease and recipient immediately before transport. A revoked token is never re-enabled.
            if($this->current($digest,$attempt)!==$row)return 'suppressed';
            try{$r=$this->mail->send($row['email_key'],'Celebritte · '.$copy[0],$body);}
            catch(\Throwable){return 'uncertain';}
            return in_array($r,['accepted','transient_failure','permanent_failure','uncertain','suppressed'],true)?$r:'uncertain';
        }catch(\Throwable){return 'transient_failure';}
        finally{if(is_string($token))sodium_memzero($token);if(is_string($body))sodium_memzero($body);}
    }
    private function complete(string $digest,int $attempt,string $result):void
    {
        $retry=$result==='transient_failure'&&$attempt<3;
        $state=match($result){'accepted'=>'SENT','uncertain'=>'AMBIGUOUS','suppressed'=>'SUPPRESSED',default=>$retry?'PENDING':'FAILED'};
        $delay=$retry?($attempt===1?60:300):null;
        IdentityMailPdo::one($this->pdo,"UPDATE identity_mail_outbox SET state=?,available_at=TIMESTAMPADD(SECOND,?,UTC_TIMESTAMP(6)),lease_until=NULL,envelope=IF(?='PENDING',envelope,NULL) WHERE token_digest=? AND attempts=? AND state='LEASED' AND lease_until>UTC_TIMESTAMP(6)",[$state,$delay,$state,$digest,$attempt]);
    }
}
