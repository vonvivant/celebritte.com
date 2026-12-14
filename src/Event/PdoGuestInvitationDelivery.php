<?php
declare(strict_types=1);
namespace Celebritte\Event;

use Celebritte\Publication\{PdoPublicationSnapshot,Policy,Visibility};

require_once __DIR__.'/GuestInvitationDelivery.php';

/** Draft 026. Serialized by event lock; no DB transaction spans SMTP. */
final class PdoGuestInvitationDelivery implements GuestInvitationDeliveryStore,GuestInvitationMailRecovery
{
    private readonly PdoPublicationSnapshot $publication;
    public function __construct(private readonly \PDO $pdo,string $merchant,string $environment)
    { $this->publication=new PdoPublicationSnapshot($pdo,$merchant,$environment); }

    public function reserve(#[\SensitiveParameter] string $owner,string $workspace,string $event,string $grant,#[\SensitiveParameter] string $tokenDigest):?string
    {
        $scope=self::scope($workspace,$event,$grant);self::digests($owner,$tokenDigest);
        return $this->transaction(function()use($owner,$workspace,$event,$scope,$tokenDigest):?string{
            if (($snapshot=$this->authorized($owner,$workspace,$event,$scope,$tokenDigest))===null) return null;
            if ($this->q('SELECT claim_id FROM guest_invitation_mail_attempts WHERE workspace_id=? AND event_id=? AND grant_id=? FOR UPDATE',$scope)->fetchColumn()!==false) return null;
            $now=$this->clock($snapshot);
            $budget=$this->q('SELECT COUNT(*) AS total,COALESCE(SUM(reserved_at>=?),0) AS recent FROM guest_invitation_mail_attempts WHERE workspace_id=? AND event_id=?',[max(1,$now-86400),...array_slice($scope,0,2)])->fetch(\PDO::FETCH_ASSOC);
            if (!is_array($budget)||self::number($budget['total'])>=10000||self::number($budget['recent'])>=20) return null;
            if (!$this->owner($owner,$scope)) return null;
            $now=$this->clock($snapshot);
            if (!$this->hasTime($snapshot,$now)) return null;
            $claim=random_bytes(16);
            $this->one("INSERT INTO guest_invitation_mail_attempts (workspace_id,event_id,grant_id,claim_id,reserved_at,status) VALUES (?,?,?,?,?,'RESERVED')",[...$scope,$claim,$now]);
            return bin2hex($claim);
        });
    }
    public function eligible(#[\SensitiveParameter] string $owner,string $workspace,string $event,string $grant,#[\SensitiveParameter] string $tokenDigest,string $claim):bool
    {
        $scope=self::scope($workspace,$event,$grant);self::digests($owner,$tokenDigest);$claim=self::id($claim);
        return $this->transaction(function()use($owner,$workspace,$event,$scope,$tokenDigest,$claim):bool{
            if (($snapshot=$this->authorized($owner,$workspace,$event,$scope,$tokenDigest))===null) return false;
            $reserved=$this->q("SELECT reserved_at FROM guest_invitation_mail_attempts WHERE workspace_id=? AND event_id=? AND grant_id=? AND claim_id=? AND status='RESERVED' FOR UPDATE",[...$scope,$claim])->fetchColumn();
            if ($reserved===false||!$this->owner($owner,$scope)) return false;
            $now=$this->clock($snapshot);$reserved=self::number($reserved);
            return $reserved<=$now&&$now-$reserved<60&&$this->hasTime($snapshot,$now);
        });
    }
    public function complete(string $workspace,string $event,string $grant,string $claim,string $status):bool
    {
        $scope=self::scope($workspace,$event,$grant);$claim=self::id($claim);
        if (!in_array($status,['SMTP_ACCEPTED','TRANSIENT_FAILURE','PERMANENT_FAILURE','UNCERTAIN','SUPPRESSED'],true)) throw new \InvalidArgumentException('Invalid mail outcome');
        return $this->transaction(function()use($scope,$claim,$status):bool{
            $n=$this->q("UPDATE guest_invitation_mail_attempts SET status=?,finished_at=UNIX_TIMESTAMP() WHERE workspace_id=? AND event_id=? AND grant_id=? AND claim_id=? AND status='RESERVED' AND reserved_at<=UNIX_TIMESTAMP()",[$status,...$scope,$claim])->rowCount();
            if ($n>1) throw new \RuntimeException('Invitation completion scope mismatch');
            return $n===1;
        });
    }
    /** Explicit owner recovery, never proof of SMTP acceptance. The one-attempt tombstone is permanent. */
    public function markUncertain(#[\SensitiveParameter] string $owner,string $workspace,string $event,string $grant,int $reservedAt):string
    {
        $scope=self::scope($workspace,$event,$grant);
        if (strlen($owner)!==32||$reservedAt<1||$reservedAt>253402300799) throw new \InvalidArgumentException('Invalid mail recovery');
        return $this->transaction(function()use($owner,$scope,$reservedAt):string{
            if (!$this->owner($owner,$scope)) return 'DENIED';
            $row=$this->q('SELECT status,reserved_at,finished_at FROM guest_invitation_mail_attempts WHERE workspace_id=? AND event_id=? AND grant_id=? FOR UPDATE',$scope)->fetch(\PDO::FETCH_ASSOC);
            if ($row===false) return 'DENIED';
            if (self::number($row['reserved_at'])!==$reservedAt) return 'CONFLICT';
            if ($row['status']==='UNCERTAIN'&&$row['finished_at']!==null) return 'UNCHANGED';
            if ($row['status']!=='RESERVED'||$row['finished_at']!==null) return 'CONFLICT';
            if (!$this->owner($owner,$scope)) return 'DENIED';
            $now=$this->publication->clock();
            // Fifteen minutes is intentionally much longer than the normal 60 s eligibility and 45 s SMTP budgets.
            // A paused worker may still resume: preserve uncertainty and never issue a replacement reservation.
            if ($now<$reservedAt||$now-$reservedAt<900) return 'CONFLICT';
            $this->one("UPDATE guest_invitation_mail_attempts SET status='UNCERTAIN',finished_at=? WHERE workspace_id=? AND event_id=? AND grant_id=? AND status='RESERVED' AND reserved_at=? AND finished_at IS NULL",[$now,...$scope,$reservedAt]);
            return 'UNCERTAIN';
        });
    }
    public function history(#[\SensitiveParameter] string $owner,string $workspace,string $event):?array
    {
        $scope=[self::id($workspace),self::id($event)];
        if (strlen($owner)!==32) throw new \InvalidArgumentException('Invalid owner context');
        return $this->transaction(function()use($owner,$scope):?array{
            if (!$this->owner($owner,$scope)) return null;
            $rows=$this->q('SELECT LOWER(HEX(grant_id)) AS grant_id,status,reserved_at,finished_at FROM guest_invitation_mail_attempts WHERE workspace_id=? AND event_id=? ORDER BY reserved_at DESC,grant_id LIMIT 10001',$scope)->fetchAll(\PDO::FETCH_ASSOC);
            if (count($rows)>10000) throw new \RuntimeException('Mail inventory exceeds limit');
            $items=[];foreach($rows as $row){
                self::id($row['grant_id']);
                $start=self::number($row['reserved_at']);$end=$row['finished_at']===null?null:self::number($row['finished_at']);
                if (!in_array($row['status'],['RESERVED','SMTP_ACCEPTED','TRANSIENT_FAILURE','PERMANENT_FAILURE','UNCERTAIN','SUPPRESSED'],true)||$start<1||($row['status']==='RESERVED')!==($end===null)||($end!==null&&$end<$start)) throw new \RuntimeException('Invalid mail inventory');
                $items[]=['id'=>$row['grant_id'],'status'=>$row['status'],'reservedAt'=>$start,'finishedAt'=>$end];
            }
            if (!$this->owner($owner,$scope)) return null;
            return $items;
        });
    }
    private function authorized(#[\SensitiveParameter] string $owner,string $workspace,string $event,array $scope,#[\SensitiveParameter] string $digest):?array
    {
        if (!$this->owner($owner,$scope)) return null;
        $s=$this->publication->withinTransaction($workspace,$event);
        if ($s===null||!Policy::isLive($s['event'])||$s['event']->visibility===Visibility::Public) return null;
        $grant=$this->q('SELECT scope,policy_version,expires_at FROM event_guest_grants WHERE workspace_id=? AND event_id=? AND id=? AND token_digest=? AND redeemed_at IS NULL AND revoked_at IS NULL FOR UPDATE',[...$scope,$digest])->fetch(\PDO::FETCH_ASSOC);
        if ($grant===false||$grant['scope']!==$s['event']->visibility->value||self::number($grant['policy_version'])!==$s['event']->policyVersion) return null;
        $s['grantUntil']=self::number($grant['expires_at']);return $s;
    }
    private function owner(#[\SensitiveParameter] string $digest,array $scope):bool
    {
        return $this->q("SELECT e.id FROM events e JOIN memberships m ON m.workspace_id=e.workspace_id AND m.user_id=e.owner_user_id JOIN users u ON u.id=m.user_id JOIN sessions s ON s.user_id=u.id WHERE e.workspace_id=? AND e.id=? AND s.token_digest=? AND m.role='OWNER' AND m.state='ACTIVE' AND u.state='ACTIVE' AND u.email_verified_at IS NOT NULL AND s.revoked_at IS NULL AND s.expires_at>UTC_TIMESTAMP(6) FOR UPDATE",[$scope[0],$scope[1],$digest])->fetchColumn()===$scope[1];
    }
    private function clock(array $s):int{$now=$this->publication->clock();if($now<$s['asOf'])throw new \RuntimeException('Clock moved backwards');return $now;}
    private function hasTime(array $s,int $now):bool{return min($s['activeUntil'],$s['grantUntil'])>$now+60;}
    private static function id(string $id):string{if(preg_match('/\A[0-9a-f]{32}\z/D',$id)!==1)throw new \InvalidArgumentException('Invalid mail scope');return hex2bin($id);}
    private static function scope(string $workspace,string $event,string $grant):array{return [self::id($workspace),self::id($event),self::id($grant)];}
    private static function digests(#[\SensitiveParameter] string $owner,#[\SensitiveParameter] string $token):void{if(strlen($owner)!==32||strlen($token)!==32)throw new \InvalidArgumentException('Invalid mail context');}
    private static function number(mixed $v):int{if((!is_int($v)&&!is_string($v))||preg_match('/\A(?:0|[1-9][0-9]{0,17})\z/D',(string)$v)!==1)throw new \RuntimeException('Invalid mail number');return (int)$v;}
    private function q(string $sql,#[\SensitiveParameter] array $params):\PDOStatement{$s=$this->pdo->prepare($sql);if(!$s->execute($params))throw new \RuntimeException('Mail operation unconfirmed');return $s;}
    private function one(string $sql,#[\SensitiveParameter] array $params):void{if($this->q($sql,$params)->rowCount()!==1)throw new \RuntimeException('Mail reservation unconfirmed');}
    private function transaction(#[\SensitiveParameter] callable $fn):mixed
    {
        if($this->pdo->inTransaction())throw new \LogicException('Independent mail transaction required');
        try{if((int)$this->pdo->query('SELECT @@autocommit')->fetchColumn()!==1||!$this->pdo->beginTransaction())throw new \RuntimeException('Mail transaction unavailable');
            $out=$fn();if(!$this->pdo->commit())throw new \RuntimeException('Mail commit unconfirmed');return $out;
        }catch(\Throwable){try{if($this->pdo->inTransaction())$this->pdo->rollBack();}catch(\Throwable){}throw new \RuntimeException('Invitation delivery state unconfirmed');}
    }
}
