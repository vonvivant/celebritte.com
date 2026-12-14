<?php
declare(strict_types=1);
namespace Celebritte\Event;

use Celebritte\Publication\{PdoPublicationSnapshot,Policy,Visibility};
use Celebritte\Identity\Credentials;

require_once __DIR__.'/InvitationRecipientConsent.php';
require_once __DIR__.'/PdoInvitationRecipientPolicy.php';

/** Draft 028. Opt-in requires possession of a current, unused invitation code; never consumes it or sends mail. */
final class PdoInvitationRecipientConsent implements InvitationRecipientConsentBackend,InvitationConsentGate
{
    public const MAX_VERSION=2147483647;
    private readonly PdoPublicationSnapshot $publication;
    public function __construct(private readonly \PDO $pdo,string $merchant,string $environment)
    {
        $this->publication=new PdoPublicationSnapshot($pdo,$merchant,$environment);
    }
    public function view(#[\SensitiveParameter] string $recipientSession,string $workspace,string $event):?array
    {
        $scope=self::scope($workspace,$event);self::session($recipientSession);
        return $this->transaction(function()use($recipientSession,$scope):?array{
            $user=$this->recipient($recipientSession);if ($user===null) return null;
            $row=$this->selection($scope,$user['id']);
            $now=$this->publication->clock();
            if ($this->recipient($recipientSession)!==$user) return null;
            if ($row===null) return ['version'=>'0','enabled'=>false,'expiresAt'=>null];
            // This is a recipient's recorded preference, not an authorization to send.
            $enabled=$row['enabled']&&$row['expiresAt']>$now&&hash_equals($row['emailDigest'],$user['emailDigest'])&&$row['verifiedAt']===$user['verifiedAt'];
            return ['version'=>(string)$row['version'],'enabled'=>$enabled,'expiresAt'=>$enabled?$row['expiresAt']:null];
        });
    }
    public function set(#[\SensitiveParameter] string $recipientSession,string $workspace,string $event,int $version,bool $enabled,#[\SensitiveParameter] ?string $token):string
    {
        $scope=self::scope($workspace,$event);self::session($recipientSession);
        if ($version<0||$version>self::MAX_VERSION||($enabled&&($token===null||preg_match('/\A[0-9a-f]{64}\z/D',$token)!==1))||(!$enabled&&$token!==null)) throw new \InvalidArgumentException('Invalid consent choice');
        $digest=$enabled?Credentials::tokenDigest($token):null;
        return $this->transaction(function()use($recipientSession,$workspace,$event,$scope,$version,$enabled,$digest):string{
            $s=null;$grant=null;
            // Consistent event-before-grant lock order with issuance and redemption. Withdrawal needs no grant or paid right.
            if ($enabled) {
                if ($this->q('SELECT id FROM events WHERE workspace_id=? AND id=? FOR UPDATE',$scope)->fetchColumn()!==$scope[1]) return 'DENIED';
                $s=$this->publication->withinTransaction($workspace,$event);
                if ($s===null||!Policy::isLive($s['event'])||$s['event']->visibility===Visibility::Public) return 'DENIED';
                $grant=$this->q('SELECT scope,policy_version,expires_at FROM event_guest_grants WHERE workspace_id=? AND event_id=? AND token_digest=? AND redeemed_at IS NULL AND revoked_at IS NULL FOR UPDATE',[...$scope,$digest])->fetch(\PDO::FETCH_ASSOC);
                if ($grant===false||$grant['scope']!==$s['event']->visibility->value||self::number($grant['policy_version'],Policy::MAX_POLICY_VERSION)!==$s['event']->policyVersion) return 'DENIED';
            }
            $user=$this->recipient($recipientSession);if ($user===null) return 'DENIED';
            $old=$this->selection($scope,$user['id']);
            if (($old['version']??0)!==$version) return 'CONFLICT';
            if (!$enabled&&($old===null||!$old['enabled'])) return 'UNCHANGED';
            if ($enabled&&$version>=self::MAX_VERSION-1) return 'LIMIT';
            if ($enabled&&$old===null) {
                $count=$this->q('SELECT COUNT(*) FROM guest_invitation_recipient_consent WHERE workspace_id=? AND event_id=?',$scope)->fetchColumn();
                if ((!is_int($count)&&!is_string($count))||!preg_match('/\A(?:0|[1-9][0-9]{0,9})\z/D',(string)$count)) throw new \RuntimeException('Invalid consent count');
                if ((int)$count>=5000) return 'LIMIT';
            }
            if ($this->recipient($recipientSession)!==$user) return 'DENIED';
            $now=$this->publication->clock();$next=min(self::MAX_VERSION,$version+1);
            if ($enabled) {
                if ($now<$s['asOf']) throw new \RuntimeException('Consent clock moved backwards');
                $until=min($s['activeUntil'],self::number($grant['expires_at'],253402300799),$now+2592000);
                if ($until<=$now+60) return 'DENIED';
                $fields=[1,$user['emailDigest'],$user['verifiedAt'],$s['event']->policyVersion,$until];
            } else $fields=[0,null,null,null,null];
            if ($old===null) $this->one('INSERT INTO guest_invitation_recipient_consent (workspace_id,event_id,recipient_id,version,enabled,email_digest,verified_at,policy_version,expires_at,changed_at) VALUES (?,?,?,?,?,?,?,?,?,?)',[...$scope,$user['id'],$next,...$fields,$now]);
            else $this->one('UPDATE guest_invitation_recipient_consent SET version=?,enabled=?,email_digest=?,verified_at=?,policy_version=?,expires_at=?,changed_at=? WHERE workspace_id=? AND event_id=? AND recipient_id=? AND version=?',[$next,...$fields,$now,...$scope,$user['id'],$version]);
            return $enabled?'ENABLED':'WITHDRAWN';
        });
    }
    /** Single autocommit query, with a conservative 60 s remaining consent margin before SMTP. */
    public function permitsInvitation(string $workspace,string $event,#[\SensitiveParameter] string $address):bool
    {
        $scope=self::scope($workspace,$event);$digest=hex2bin(PdoOrganizerMailSuppression::digest($address));$this->independent();
        $result=$this->q("SELECT 1 FROM guest_invitation_recipient_consent c JOIN users u ON u.id=c.recipient_id JOIN events e ON e.workspace_id=c.workspace_id AND e.id=c.event_id WHERE c.workspace_id=? AND c.event_id=? AND c.enabled=1 AND c.email_digest=? AND u.email_key=? AND c.verified_at=u.email_verified_at AND u.state='ACTIVE' AND u.email_verified_at IS NOT NULL AND c.policy_version=e.policy_version AND e.lifecycle='PUBLISHED' AND e.visibility IN ('PRIVATE','INVITE_ONLY') AND c.expires_at>UNIX_TIMESTAMP()+60 LIMIT 1",[...$scope,$digest,strtolower($address)])->fetchColumn();
        if ($result===false) return false;
        if (!in_array($result,[1,'1'],true)) throw new \RuntimeException('Invalid invitation consent gate');
        return true;
    }
    private function recipient(#[\SensitiveParameter] string $digest):?array
    {
        $row=$this->q("SELECT u.id,u.email_key,DATE_FORMAT(u.email_verified_at,'%Y-%m-%d %H:%i:%s.%f') AS verified_at FROM sessions s JOIN users u ON u.id=s.user_id WHERE s.token_digest=? AND s.revoked_at IS NULL AND s.expires_at>UTC_TIMESTAMP(6) AND u.state='ACTIVE' AND u.email_verified_at IS NOT NULL FOR UPDATE",[$digest])->fetch(\PDO::FETCH_ASSOC);
        if ($row===false) return null;
        if (!is_string($row['id'])||strlen($row['id'])!==16||!is_string($row['email_key'])||$row['email_key']!==strtolower($row['email_key'])||!is_string($row['verified_at'])||!preg_match('/\A[0-9]{4}-[0-9]{2}-[0-9]{2} [0-9]{2}:[0-9]{2}:[0-9]{2}\.[0-9]{6}\z/D',$row['verified_at'])) throw new \RuntimeException('Invalid recipient identity');
        return ['id'=>$row['id'],'emailDigest'=>hex2bin(PdoOrganizerMailSuppression::digest($row['email_key'])),'verifiedAt'=>$row['verified_at']];
    }
    private function selection(array $scope,string $user):?array
    {
        $row=$this->q("SELECT version,enabled,email_digest,DATE_FORMAT(verified_at,'%Y-%m-%d %H:%i:%s.%f') AS verified_at,policy_version,expires_at,changed_at FROM guest_invitation_recipient_consent WHERE workspace_id=? AND event_id=? AND recipient_id=? FOR UPDATE",[...$scope,$user])->fetch(\PDO::FETCH_ASSOC);
        if ($row===false) return null;
        if (!in_array($row['enabled'],[0,1,'0','1'],true)) throw new \RuntimeException('Invalid consent row');
        $enabled=(int)$row['enabled']===1;$version=self::number($row['version'],self::MAX_VERSION);$changed=self::number($row['changed_at'],253402300799);
        if (!$enabled) {
            foreach (['email_digest','verified_at','policy_version','expires_at'] as $key) if ($row[$key]!==null) throw new \RuntimeException('Invalid consent tombstone');
            return ['version'=>$version,'enabled'=>false];
        }
        $until=self::number($row['expires_at'],253402300799);self::number($row['policy_version'],Policy::MAX_POLICY_VERSION);
        if ($until<=$changed||!is_string($row['email_digest'])||strlen($row['email_digest'])!==32||!is_string($row['verified_at'])||!preg_match('/\A[0-9]{4}-[0-9]{2}-[0-9]{2} [0-9]{2}:[0-9]{2}:[0-9]{2}\.[0-9]{6}\z/D',$row['verified_at'])) throw new \RuntimeException('Invalid enabled consent');
        return ['version'=>$version,'enabled'=>true,'emailDigest'=>$row['email_digest'],'verifiedAt'=>$row['verified_at'],'expiresAt'=>$until];
    }
    private static function scope(string $workspace,string $event):array
    {foreach([$workspace,$event] as $id)if(preg_match('/\A[0-9a-f]{32}\z/D',$id)!==1)throw new \InvalidArgumentException('Invalid consent scope');return [hex2bin($workspace),hex2bin($event)];}
    private static function session(#[\SensitiveParameter] string $digest):void{if(strlen($digest)!==32)throw new \InvalidArgumentException('Invalid recipient session');}
    private static function number(mixed $v,int $max):int{if((!is_int($v)&&!is_string($v))||!preg_match('/\A[1-9][0-9]{0,17}\z/D',(string)$v)||(int)$v>$max)throw new \RuntimeException('Invalid consent number');return (int)$v;}
    private function q(string $sql,#[\SensitiveParameter] array $params):\PDOStatement{$s=$this->pdo->prepare($sql);if(!$s->execute($params))throw new \RuntimeException('Consent query unconfirmed');return $s;}
    private function one(string $sql,#[\SensitiveParameter] array $params):void{if($this->q($sql,$params)->rowCount()!==1)throw new \RuntimeException('Consent write unconfirmed');}
    private function independent():void{if($this->pdo->inTransaction()||(int)$this->pdo->query('SELECT @@autocommit')->fetchColumn()!==1)throw new \LogicException('Independent consent operation required');}
    private function transaction(#[\SensitiveParameter] callable $fn):mixed
    {
        $this->independent();
        try{if(!$this->pdo->beginTransaction())throw new \RuntimeException('Consent transaction unavailable');$out=$fn();if(!$this->pdo->commit())throw new \RuntimeException('Consent commit unconfirmed');return $out;}
        catch(\Throwable){try{if($this->pdo->inTransaction())$this->pdo->rollBack();}catch(\Throwable){}throw new \RuntimeException('Recipient choice unconfirmed');}
    }
}
