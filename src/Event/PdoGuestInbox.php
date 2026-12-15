<?php
declare(strict_types=1);
namespace Celebritte\Event;

use Celebritte\Billing\PriceQuote;
use Celebritte\Identity\Credentials;
use Celebritte\Publication\{PdoPublicationSnapshot,Policy,Visibility};

interface GuestInboxBackend
{
    public function read(string $workspace,string $event,#[\SensitiveParameter] ?string $session,int $page=0): ?array;
    public function submit(string $workspace,string $event,#[\SensitiveParameter] string $session,string $requestId,string $kind,#[\SensitiveParameter] string $body): ?array;
}

/** Guest inbox: private delivery, explicit moderation, scoped idempotency, no public anonymous submissions. */
final class PdoGuestInbox implements GuestInboxBackend
{
    public const MAX_PER_GRANT=20;
    public const MAX_ROWS=1000;
    public const PAGE_SIZE=100;
    private readonly PdoPublicationSnapshot $publication;
    public function __construct(private readonly \PDO $pdo,string $merchant,string $environment)
    { $this->publication=new PdoPublicationSnapshot($pdo,$merchant,$environment); }

    public function read(string $workspace,string $event,#[\SensitiveParameter] ?string $session,int $page=0): ?array
    { if ($page<0 || $page>=10) throw new \InvalidArgumentException('Invalid wish page');return $this->operate($workspace,$event,$session,null,null,null,$page); }

    public function submit(string $workspace,string $event,#[\SensitiveParameter] string $session,string $requestId,string $kind,#[\SensitiveParameter] string $body): ?array
    {
        PriceQuote::identifier($requestId);if (!in_array($kind,['message','wish'],true)) throw new \InvalidArgumentException('Invalid inbox kind');
        GuestInbox::body($body);
        return $this->operate($workspace,$event,$session,$requestId,$kind,$body,0);
    }

    private function operate(string $workspace,string $event,#[\SensitiveParameter] ?string $session,?string $requestId,?string $kind,#[\SensitiveParameter] ?string $body,int $page): ?array
    {
        PriceQuote::identifier($workspace);PriceQuote::identifier($event);
        try {$digest=$session===null?null:Credentials::tokenDigest($session);} catch (\InvalidArgumentException) {return null;}
        if ($this->pdo->inTransaction()) throw new \LogicException('Independent inbox transaction required');
        $scope=[hex2bin($workspace),hex2bin($event)];
        try {
            if ((int)$this->pdo->query('SELECT @@autocommit')->fetchColumn()!==1 || !$this->pdo->beginTransaction()) throw new \RuntimeException('Inbox transaction unavailable');
            $owner=$this->q("SELECT LOWER(HEX(u.id)) AS owner_id,u.locale FROM events e JOIN memberships m ON m.workspace_id=e.workspace_id AND m.user_id=e.owner_user_id JOIN users u ON u.id=m.user_id WHERE e.workspace_id=? AND e.id=? AND m.role='OWNER' AND m.state='ACTIVE' AND u.state='ACTIVE' AND u.email_verified_at IS NOT NULL FOR UPDATE",$scope)->fetch(\PDO::FETCH_ASSOC);
            if ($owner===false) return $this->finish(null);
            PriceQuote::identifier($owner['owner_id']);if (!in_array($owner['locale'],['es','en','pt'],true)) throw new \RuntimeException('Invalid owner locale');
            $s=$this->publication->withinTransaction($workspace,$event);
            if ($s===null || !Policy::isLive($s['event'])) return $this->finish(null);
            $grant=null;$until=$s['activeUntil'];
            if ($s['event']->visibility!==Visibility::Public) {
                if ($digest===null) return $this->finish(null);
                $row=$this->q('SELECT id,LEAST(expires_at,session_expires_at) AS grant_until FROM event_guest_grants WHERE workspace_id=? AND event_id=? AND session_digest=? AND scope=? AND policy_version=? AND redeemed_at IS NOT NULL AND revoked_at IS NULL AND expires_at>? AND session_expires_at>? FOR UPDATE',[...$scope,$digest,$s['event']->visibility->value,$s['event']->policyVersion,$s['asOf'],$s['asOf']])->fetch(\PDO::FETCH_ASSOC);
                if ($row===false) return $this->finish(null);
                $grant=$row['id'];$until=self::number($row['grant_until']);
                if($until<=$s['asOf']||$until>253402300799)throw new \RuntimeException('Invalid grant deadline');
                if (!is_string($grant)||strlen($grant)!==16) throw new \RuntimeException('Invalid inbox grant');
            }
            if ($requestId===null) {
                $share=$this->q('SELECT share_wishes FROM organizer_settings WHERE workspace_id=? AND event_id=?',$scope)->fetchColumn();
                if (!in_array($share,[false,0,1,'0','1'],true)) throw new \RuntimeException('Invalid wish sharing preference');
                $items=[];$hasMore=false;
                if ($share===1||$share==='1') {
                    // Fetch only eligible wishes; private messages and pending/rejected content never enter the guest projection.
                    $rows=$this->q("SELECT body,created_at FROM organizer_inbox WHERE workspace_id=? AND event_id=? AND kind='wish' AND moderation='approved' AND archived=0 ORDER BY created_at DESC,id DESC LIMIT 101 OFFSET ".($page*self::PAGE_SIZE),$scope)->fetchAll(\PDO::FETCH_ASSOC);
                    if (count($rows)>self::PAGE_SIZE+1) throw new \RuntimeException('Wish page limit exceeded');
                    $hasMore=count($rows)>self::PAGE_SIZE && $page<9;
                    foreach (array_slice($rows,0,self::PAGE_SIZE) as $row) {$created=self::number($row['created_at']);if ($created<1||$created>253402300799) throw new \RuntimeException('Invalid wish time');$items[]=['body'=>GuestInbox::body($row['body']),'createdAt'=>$created];}
                }
                return $this->finishAuthorized($s,$until,['canSend'=>$grant!==null,'wishes'=>$items,'page'=>$page,'hasMore'=>$hasMore]);
            }
            if ($grant===null) return $this->finish(null);
            $req=hex2bin($requestId);$hash=hash('sha256',$kind."\0".$body,true);
            $receipt=$this->q('SELECT payload_hash FROM guest_inbox_receipts WHERE workspace_id=? AND event_id=? AND grant_id=? AND request_id=? FOR UPDATE',[...$scope,$grant,$req])->fetchColumn();
            if ($receipt!==false) {
                if (!is_string($receipt)||strlen($receipt)!==32) throw new \RuntimeException('Invalid inbox receipt');
                return $this->finishAuthorized($s,$until,['result'=>hash_equals($receipt,$hash)?'ALREADY_SUBMITTED':'CONFLICT']);
            }
            // Lifetime quota per grant plus the dashboard's existing event-wide cap. Serialized by the event lock.
            if (self::number($this->q('SELECT COUNT(*) FROM guest_inbox_receipts WHERE workspace_id=? AND event_id=? AND grant_id=?',[...$scope,$grant])->fetchColumn())>=self::MAX_PER_GRANT || self::number($this->q('SELECT COUNT(*) FROM organizer_inbox WHERE workspace_id=? AND event_id=?',$scope)->fetchColumn())>=self::MAX_ROWS) return $this->finishAuthorized($s,$until,['result'=>'LIMIT']);
            $id=random_bytes(16);$intent=NotificationIntent::build($workspace,$event,bin2hex($id),$owner['owner_id'],$kind==='wish'?'wish.received':'message.received',$owner['locale']);
            $this->one("INSERT INTO organizer_inbox (workspace_id,event_id,id,kind,body,moderation,is_read,archived,created_at,version) VALUES (?,?,?,?,?,'pending',0,0,?,1)",[...$scope,$id,$kind,$body,$s['asOf']]);
            $this->one('INSERT INTO guest_inbox_receipts (workspace_id,event_id,grant_id,request_id,message_id,payload_hash) VALUES (?,?,?,?,?,?)',[...$scope,$grant,$req,$id,$hash]);
            $this->one("INSERT INTO organizer_outbox (dedupe_key,workspace_id,event_id,occurrence_id,recipient_id,kind,locale,state,available_at,created_at) VALUES (?,?,?,?,?,?,?,'PENDING',UTC_TIMESTAMP(6),UTC_TIMESTAMP(6))",[hex2bin($intent['key']),...$scope,$id,hex2bin($owner['owner_id']),$intent['kind'],$owner['locale']]);
            return $this->finishAuthorized($s,$until,['result'=>'SUBMITTED']);
        } catch (\Throwable) {
            try {if ($this->pdo->inTransaction()) $this->pdo->rollBack();} catch (\Throwable) {}
            throw new \RuntimeException('Guest inbox not confirmed; reuse the same request ID');
        }
    }
    private static function number(mixed $v): int
    { if ((!is_int($v)&&!is_string($v))||!preg_match('/\A(?:0|[1-9][0-9]{0,17})\z/D',(string)$v)) throw new \RuntimeException('Invalid inbox number');return (int)$v; }
    private function q(string $sql,#[\SensitiveParameter] array $params): \PDOStatement
    { $s=$this->pdo->prepare($sql);if (!$s->execute($params)) throw new \RuntimeException('Inbox query unavailable');return $s; }
    private function one(string $sql,#[\SensitiveParameter] array $params): void
    { if ($this->q($sql,$params)->rowCount()!==1) throw new \RuntimeException('Inbox write unconfirmed'); }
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
