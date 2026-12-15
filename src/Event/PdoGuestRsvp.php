<?php
declare(strict_types=1);
namespace Celebritte\Event;

use Celebritte\Billing\PriceQuote;
use Celebritte\Identity\Credentials;
use Celebritte\Publication\{PdoPublicationSnapshot,Policy,Visibility};

interface GuestRsvpBackend
{
    public function read(string $workspace,string $event,#[\SensitiveParameter] string $session): ?array;
    public function update(string $workspace,string $event,#[\SensitiveParameter] string $session,int $version,string $status,int $confirmed): ?array;
}

/** RSVP for a redeemed family grant only. No invitation identifier or recipient is accepted from the guest. */
final class PdoGuestRsvp implements GuestRsvpBackend
{
    private readonly PdoPublicationSnapshot $publication;
    public function __construct(private readonly \PDO $pdo,string $merchant,string $environment)
    { $this->publication=new PdoPublicationSnapshot($pdo,$merchant,$environment); }

    public function read(string $workspace,string $event,#[\SensitiveParameter] string $session): ?array
    { return $this->operate($workspace,$event,$session,null,null,0); }

    public function update(string $workspace,string $event,#[\SensitiveParameter] string $session,int $version,string $status,int $confirmed): ?array
    {
        if ($version<1 || $version>=Policy::MAX_POLICY_VERSION || !self::validResponse(1000000,$status,$confirmed)) throw new \InvalidArgumentException('Invalid guest RSVP');
        return $this->operate($workspace,$event,$session,$version,$status,$confirmed);
    }

    /** The event lock precedes the first consistent read, serializing publication, grant and RSVP writers. */
    private function operate(string $workspace,string $event,#[\SensitiveParameter] string $session,?int $version,?string $status,int $confirmed): ?array
    {
        PriceQuote::identifier($workspace);PriceQuote::identifier($event);
        try {$digest=Credentials::tokenDigest($session);} catch (\InvalidArgumentException) {return null;}
        if ($this->pdo->inTransaction()) throw new \LogicException('Independent RSVP transaction required');
        $scope=[hex2bin($workspace),hex2bin($event)];
        try {
            if ((int)$this->pdo->query('SELECT @@autocommit')->fetchColumn()!==1 || !$this->pdo->beginTransaction()) throw new \RuntimeException('RSVP transaction unavailable');
            $owner=$this->q("SELECT LOWER(HEX(u.id)) AS owner_id,u.locale FROM events e JOIN memberships m ON m.workspace_id=e.workspace_id AND m.user_id=e.owner_user_id JOIN users u ON u.id=m.user_id WHERE e.workspace_id=? AND e.id=? AND m.role='OWNER' AND m.state='ACTIVE' AND u.state='ACTIVE' AND u.email_verified_at IS NOT NULL FOR UPDATE",$scope)->fetch(\PDO::FETCH_ASSOC);
            if ($owner===false) return $this->finish(null);
            PriceQuote::identifier($owner['owner_id']);
            if (!in_array($owner['locale'],['es','en','pt'],true)) throw new \RuntimeException('Invalid owner locale');
            $s=$this->publication->withinTransaction($workspace,$event);
            if ($s===null || !Policy::isLive($s['event']) || $s['event']->visibility!==Visibility::InviteOnly) return $this->finish(null);
            // Lock the exact redeemed grant and its invitation. A private read grant cannot mutate RSVP.
            $r=$this->q("SELECT i.id,i.capacity,i.confirmed,i.status,i.version,LEAST(g.expires_at,g.session_expires_at) AS grant_until FROM event_guest_grants g JOIN organizer_invitations i ON i.workspace_id=g.workspace_id AND i.event_id=g.event_id AND i.id=g.invitation_id WHERE g.workspace_id=? AND g.event_id=? AND g.session_digest=? AND g.scope='INVITE_ONLY' AND g.policy_version=? AND g.redeemed_at IS NOT NULL AND g.revoked_at IS NULL AND g.expires_at>? AND g.session_expires_at>? FOR UPDATE",[...$scope,$digest,$s['event']->policyVersion,$s['asOf'],$s['asOf']])->fetch(\PDO::FETCH_ASSOC);
            if ($r===false) return $this->finish(null);
            if (!is_string($r['id']) || strlen($r['id'])!==16) throw new \RuntimeException('Invalid invitation snapshot');
            $until=self::number($r['grant_until']);
            if($until<=$s['asOf']||$until>253402300799)throw new \RuntimeException('Invalid grant deadline');
            $cap=self::number($r['capacity']);$old=self::number($r['confirmed']);$current=self::number($r['version']);
            if (!self::validResponse($cap,$r['status'],$old) || $current<1 || $current>Policy::MAX_POLICY_VERSION) throw new \RuntimeException('Invalid RSVP snapshot');
            $view=['capacity'=>$cap,'confirmed'=>$old,'status'=>$r['status'],'version'=>(string)$current];
            if ($version===null) return $this->finishAuthorized($s,$until,$view);
            if ($version!==$current) return $this->finishAuthorized($s,$until,['result'=>'CONFLICT']);
            if (!self::validResponse($cap,$status,$confirmed)) return $this->finishAuthorized($s,$until,['result'=>'INVALID_CAPACITY']);
            if ($status===$r['status'] && $confirmed===$old) return $this->finishAuthorized($s,$until,['result'=>'UNCHANGED']);
            $kind=$status==='confirmed' && $r['status']!=='confirmed'?'rsvp.confirmed':'rsvp.changed';
            $intent=NotificationIntent::build($workspace,$event,bin2hex(random_bytes(16)),$owner['owner_id'],$kind,$owner['locale']);
            $this->one('UPDATE organizer_invitations SET status=?,confirmed=?,version=version+1 WHERE workspace_id=? AND event_id=? AND id=? AND version=?',[$status,$confirmed,...$scope,$r['id'],$version]);
            $this->one("INSERT INTO organizer_outbox (dedupe_key,workspace_id,event_id,occurrence_id,recipient_id,kind,locale,state,available_at,created_at) VALUES (?,?,?,?,?,?,?,'PENDING',UTC_TIMESTAMP(6),UTC_TIMESTAMP(6))",[hex2bin($intent['key']),...$scope,hex2bin($intent['occurrenceId']),hex2bin($owner['owner_id']),$kind,$owner['locale']]);
            return $this->finishAuthorized($s,$until,['result'=>'UPDATED']);
        } catch (\Throwable) {
            try {if ($this->pdo->inTransaction()) $this->pdo->rollBack();} catch (\Throwable) {}
            throw new \RuntimeException('Guest RSVP not confirmed; reload before retry');
        }
    }
    private static function validResponse(int $capacity,string $status,int $confirmed): bool
    { return $capacity>=1 && $capacity<=1000000 && $confirmed>=0 && $confirmed<=$capacity && in_array($status,['pending','confirmed','declined'],true) && ($status==='confirmed'?$confirmed>0:$confirmed===0); }
    private static function number(mixed $v): int
    { if ((!is_int($v)&&!is_string($v)) || !preg_match('/\A(?:0|[1-9][0-9]{0,17})\z/D',(string)$v)) throw new \RuntimeException('Invalid RSVP number');return (int)$v; }
    private function q(string $sql,#[\SensitiveParameter] array $params): \PDOStatement
    { $s=$this->pdo->prepare($sql);if (!$s->execute($params)) throw new \RuntimeException('Guest RSVP query unavailable');return $s; }
    private function one(string $sql,#[\SensitiveParameter] array $params): void
    { if ($this->q($sql,$params)->rowCount()!==1) throw new \RuntimeException('Guest RSVP write unconfirmed'); }
    /** Recheck elapsed deadlines immediately before returning or committing protected data.
     * Roll back any uncommitted writes if the paid right or guest session expired during the operation.
     * Event/grant locks preserve state; they do not stop the database clock.
     */
    private function finishAuthorized(array $snapshot,int $until,array $value):?array
    {
        $now=$this->publication->clock();
        if($now<$snapshot['asOf'])throw new \RuntimeException('Publication clock moved backwards');
        if($now>=min($snapshot['activeUntil'],$until)){
            if(!$this->pdo->rollBack())throw new \RuntimeException('Expired guest transaction rollback unconfirmed');
            return null;
        }
        return $this->finish($value);
    }
    private function finish(?array $value): ?array
    { if (!$this->pdo->commit()) throw new \RuntimeException('Commit unconfirmed');return $value; }
}
