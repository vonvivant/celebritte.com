<?php
declare(strict_types=1);
namespace Celebritte\Publication;

use Celebritte\Billing\PriceQuote;
use Celebritte\Identity\Credentials;

/** Internal guest credentials, not HTTP transport. Callers must enforce quotas and explicit POST redemption. */
final class PdoGuestAccess
{
    public const MAX_TTL=2592000;
    public const SESSION_TTL=43200;
    public const MAX_RECORDS=5000;
    private readonly PdoPublicationSnapshot $publication;
    public function __construct(private readonly \PDO $pdo,string $merchant,string $environment)
    { $this->publication=new PdoPublicationSnapshot($pdo,$merchant,$environment); }

    /** Only a current owner can issue. Return bearer once, to a trusted delivery path; never log it. */
    public function issue(#[\SensitiveParameter] string $ownerDigest,string $workspace,string $event,?string $invitation,int $ttl): ?array
    {
        [$w,$e]=$this->scope($workspace,$event);
        if (strlen($ownerDigest)!==32 || $ttl<1 || $ttl>self::MAX_TTL) throw new \InvalidArgumentException('Invalid issue context');
        if ($invitation!==null) PriceQuote::identifier($invitation);
        return $this->write(function () use ($ownerDigest,$workspace,$event,$w,$e,$invitation,$ttl): ?array {
            if (!$this->owner($ownerDigest,$w,$e)) return null;
            $s=$this->publication->withinTransaction($workspace,$event);
            if ($s===null || !Policy::isLive($s['event']) || $s['event']->visibility===Visibility::Public) return null;
            $scope=$s['event']->visibility;
            if (($scope===Visibility::InviteOnly)!==($invitation!==null)) return null;
            $i=$invitation===null?null:hex2bin($invitation);
            if ($i!==null && $this->q('SELECT id FROM organizer_invitations WHERE workspace_id=? AND event_id=? AND id=? FOR UPDATE',[$w,$e,$i])->fetchColumn()!==$i) return null;
            $count=$this->number($this->q('SELECT COUNT(*) FROM event_guest_grants WHERE workspace_id=? AND event_id=?',[$w,$e])->fetchColumn());
            if ($count>=self::MAX_RECORDS) return null;
            $now=$s['asOf'];$expires=min($now+$ttl,$s['activeUntil']);
            $id=random_bytes(16);$token=Credentials::issueToken();
            $this->one('INSERT INTO event_guest_grants (workspace_id,event_id,id,invitation_id,scope,policy_version,token_digest,issued_at,expires_at) VALUES (?,?,?,?,?,?,?,?,?)',[$w,$e,$id,$i,$scope->value,$s['event']->policyVersion,Credentials::tokenDigest($token),$now,$expires]);
            return ['id'=>bin2hex($id),'token'=>$token,'expiresAt'=>$expires];
        });
    }

    /** One successful redemption, independent session bearer; ambiguous commit requires fresh invitation. */
    public function redeem(string $workspace,string $event,#[\SensitiveParameter] string $token): ?array
    {
        [$w,$e]=$this->scope($workspace,$event);
        try {$digest=Credentials::tokenDigest($token);} catch (\InvalidArgumentException) {return null;}
        return $this->write(function () use ($workspace,$event,$w,$e,$digest): ?array {
            if ($this->q('SELECT id FROM events WHERE workspace_id=? AND id=? FOR UPDATE',[$w,$e])->fetchColumn()!==$e) return null;
            $s=$this->publication->withinTransaction($workspace,$event);
            if ($s===null || !Policy::isLive($s['event']) || $s['event']->visibility===Visibility::Public) return null;
            $r=$this->q('SELECT id,scope,policy_version,expires_at FROM event_guest_grants WHERE workspace_id=? AND event_id=? AND token_digest=? AND redeemed_at IS NULL AND revoked_at IS NULL FOR UPDATE',[$w,$e,$digest])->fetch(\PDO::FETCH_ASSOC);
            if ($r===false || !$this->matches($s,$r)) return null;
            if (!is_string($r['id']) || strlen($r['id'])!==16) throw new \RuntimeException('Invalid grant id');
            $session=Credentials::issueToken();$now=$s['asOf'];$until=min($now+self::SESSION_TTL,$this->number($r['expires_at']),$s['activeUntil']);
            $this->one('UPDATE event_guest_grants SET redeemed_at=?,session_digest=?,session_expires_at=? WHERE workspace_id=? AND event_id=? AND id=? AND redeemed_at IS NULL AND revoked_at IS NULL',[$now,Credentials::tokenDigest($session),$until,$w,$e,$r['id']]);
            return ['session'=>$session,'expiresAt'=>$until];
        });
    }

    /** Caller must supply its own fresh coherent publication snapshot in the same transaction. Read only. */
    public function resolve(string $workspace,string $event,#[\SensitiveParameter] string $session,array $snapshot): ?GuestGrant
    {
        [$w,$e]=$this->scope($workspace,$event,false);
        if (!$this->pdo->inTransaction()) throw new \LogicException('Guest access requires a coherent transaction');
        try {$digest=Credentials::tokenDigest($session);} catch (\InvalidArgumentException) {return null;}
        if ($snapshot['event']->id!==$event || !Policy::isLive($snapshot['event']) || $snapshot['event']->visibility===Visibility::Public) return null;
        $r=$this->q('SELECT scope,policy_version,expires_at,session_expires_at FROM event_guest_grants WHERE workspace_id=? AND event_id=? AND session_digest=? AND redeemed_at IS NOT NULL AND revoked_at IS NULL',[$w,$e,$digest])->fetch(\PDO::FETCH_ASSOC);
        if ($r===false || !$this->matches($snapshot,$r)) return null;
        $until=min($this->number($r['session_expires_at']),$this->number($r['expires_at']),$snapshot['activeUntil']);
        if ($until<=$snapshot['asOf']) return null;
        return new GuestGrant($event,$snapshot['event']->visibility,new \DateTimeImmutable('@'.$until),false,$snapshot['event']->policyVersion);
    }

    /** Guest may end only their own redeemed session; no owner privileges or other grants are touched. */
    public function leave(string $workspace,string $event,#[\SensitiveParameter] string $session): void
    {
        [$w,$e]=$this->scope($workspace,$event);$digest=Credentials::tokenDigest($session);
        $this->write(function () use ($w,$e,$digest): void {
            if ($this->q('SELECT id FROM events WHERE workspace_id=? AND id=? FOR UPDATE',[$w,$e])->fetchColumn()!==$e) return;
            $n=$this->q('UPDATE event_guest_grants SET revoked_at=UNIX_TIMESTAMP() WHERE workspace_id=? AND event_id=? AND session_digest=? AND redeemed_at IS NOT NULL AND revoked_at IS NULL',[$w,$e,$digest])->rowCount();
            if ($n>1) throw new \RuntimeException('Session revocation scope mismatch');
        });
    }

    /** Revocation works even after expiry/withdrawal. Repeated requests make no additional change. */
    public function revoke(#[\SensitiveParameter] string $ownerDigest,string $workspace,string $event,string $id): bool
    {
        [$w,$e]=$this->scope($workspace,$event);PriceQuote::identifier($id);
        if (strlen($ownerDigest)!==32) throw new \InvalidArgumentException('Invalid owner digest');
        return $this->write(function () use ($ownerDigest,$w,$e,$id): bool {
            if (!$this->owner($ownerDigest,$w,$e)) return false;
            $n=$this->q('UPDATE event_guest_grants SET revoked_at=UNIX_TIMESTAMP() WHERE workspace_id=? AND event_id=? AND id=? AND revoked_at IS NULL',[$w,$e,hex2bin($id)])->rowCount();
            if ($n>1) throw new \RuntimeException('Revocation scope mismatch');
            return $n===1;
        });
    }
    private function matches(array $snapshot,array $row): bool
    { return $row['scope']===$snapshot['event']->visibility->value && $this->number($row['policy_version'])===$snapshot['event']->policyVersion && $this->number($row['expires_at'])>$snapshot['asOf']; }
    private function scope(string $workspace,string $event,bool $independent=true): array
    { PriceQuote::identifier($workspace);PriceQuote::identifier($event);if ($independent && $this->pdo->inTransaction()) throw new \LogicException('Independent guest transaction required');return [hex2bin($workspace),hex2bin($event)]; }
    private function owner(#[\SensitiveParameter] string $digest,string $w,string $e): bool
    { return $this->q("SELECT e.id FROM events e JOIN memberships m ON m.workspace_id=e.workspace_id AND m.user_id=e.owner_user_id JOIN users u ON u.id=m.user_id JOIN sessions s ON s.user_id=u.id WHERE e.workspace_id=? AND e.id=? AND s.token_digest=? AND m.role='OWNER' AND m.state='ACTIVE' AND u.state='ACTIVE' AND u.email_verified_at IS NOT NULL AND s.revoked_at IS NULL AND s.expires_at>UTC_TIMESTAMP(6) FOR UPDATE",[$w,$e,$digest])->fetchColumn()===$e; }
    private function number(mixed $v): int
    { if ((!is_int($v)&&!is_string($v)) || !preg_match('/\A(?:0|[1-9][0-9]{0,17})\z/D',(string)$v)) throw new \RuntimeException('Invalid guest numeric snapshot');return (int)$v; }
    private function q(string $sql,#[\SensitiveParameter] array $params): \PDOStatement
    { $s=$this->pdo->prepare($sql);if (!$s->execute($params)) throw new \RuntimeException('Guest operation unconfirmed');return $s; }
    private function one(string $sql,#[\SensitiveParameter] array $params): void
    { if ($this->q($sql,$params)->rowCount()!==1) throw new \RuntimeException('Guest write unconfirmed'); }
    private function write(#[\SensitiveParameter] callable $fn): mixed
    {
        try {
            if ((int)$this->pdo->query('SELECT @@autocommit')->fetchColumn()!==1 || !$this->pdo->beginTransaction()) throw new \RuntimeException('Guest transaction unavailable');
            $value=$fn();if (!$this->pdo->commit()) throw new \RuntimeException('Commit unconfirmed');return $value;
        } catch (\Throwable) {
            try {if ($this->pdo->inTransaction()) $this->pdo->rollBack();} catch (\Throwable) {}
            throw new \RuntimeException('Guest operation not confirmed');
        }
    }
}
