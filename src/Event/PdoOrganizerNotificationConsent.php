<?php
declare(strict_types=1);
namespace Celebritte\Event;

/** Optional schema draft 003. No implicit opt-in and no user-supplied destination. */
final class PdoOrganizerNotificationConsent implements OrganizerRecipientResolver
{
    private const MAX_VERSION=999999999999999999;
    public function __construct(private readonly \PDO $pdo,private readonly bool $mailSuppression=false)
    {
        if ($pdo->getAttribute(\PDO::ATTR_DRIVER_NAME)!=='mysql' || $pdo->getAttribute(\PDO::ATTR_ERRMODE)!==\PDO::ERRMODE_EXCEPTION
            || $pdo->getAttribute(\PDO::ATTR_EMULATE_PREPARES) || $pdo->getAttribute(\PDO::ATTR_PERSISTENT)) throw new \RuntimeException('Dedicated native MySQL PDO connection required');
    }
    public static function values(array $fields): array
    {
        if (count($fields)!==1 || !is_bool($fields['enabled']??null)) throw new \InvalidArgumentException('Invalid notification choice');
        return [(int)$fields['enabled']];
    }
    /** Read only inside the already-authorized owner dashboard snapshot; never exposes an address. */
    public function snapshot(string $workspace,string $event,string $owner): array
    {
        $scope=self::scope($workspace,$event); $owner=self::id($owner);
        if (!$this->pdo->inTransaction()) throw new \LogicException('Owner snapshot required');
        $row=$this->statement("SELECT c.version,CASE WHEN c.enabled=1 AND c.recipient_id=u.id AND c.email_digest=UNHEX(SHA2(u.email_key,256)) AND c.verified_at=u.email_verified_at THEN 1 ELSE 0 END AS enabled FROM organizer_notification_consent c JOIN events e ON e.workspace_id=c.workspace_id AND e.id=c.event_id JOIN users u ON u.id=e.owner_user_id WHERE c.workspace_id=? AND c.event_id=? AND u.id=? LIMIT 1",[...$scope,$owner])->fetch(\PDO::FETCH_ASSOC);
        if ($row===false) return ['enabled'=>false,'version'=>'0'];
        $version=self::version($row['version']??null); $enabled=$row['enabled']??null;
        if (!in_array($enabled,[0,1,'0','1'],true)) throw new \RuntimeException('Invalid notification snapshot');
        return ['enabled'=>(int)$enabled===1,'version'=>(string)$version];
    }
    /** Explicit owner choice, serialized on the event. Re-enabling starts a new consent window. */
    public function edit(#[\SensitiveParameter] string $digest,string $workspace,string $event,string $id,string $op,int $version,array $fields): string
    {
        $scope=self::scope($workspace,$event); [$enabled]=self::values($fields);
        if (strlen($digest)!==32 || $event!==$id || !in_array($op,['create','update'],true) || $version<0 || $version>=self::MAX_VERSION || ($op==='create'?$version!==0:$version===0)) throw new \InvalidArgumentException('Invalid notification mutation');
        $this->independent();
        try {
            if (!$this->pdo->beginTransaction()) throw new \RuntimeException('Transaction unavailable');
            $owner=$this->statement("SELECT LOWER(HEX(u.id)) AS recipientId,u.email_key AS emailKey,DATE_FORMAT(u.email_verified_at,'%Y-%m-%d %H:%i:%s.%f') AS verifiedAt FROM events e JOIN users u ON u.id=e.owner_user_id JOIN memberships m ON m.workspace_id=e.workspace_id AND m.user_id=u.id JOIN sessions s ON s.user_id=u.id WHERE e.workspace_id=? AND e.id=? AND s.token_digest=? AND s.revoked_at IS NULL AND s.expires_at>UTC_TIMESTAMP(6) AND u.state='ACTIVE' AND u.email_verified_at IS NOT NULL AND m.state='ACTIVE' AND m.role='OWNER' AND e.lifecycle IN ('DRAFT','PUBLISHED','UNPUBLISHED') FOR UPDATE",[...$scope,$digest])->fetch(\PDO::FETCH_ASSOC);
            if ($owner===false) return $this->finish('DENIED');
            $recipient=self::id($owner['recipientId']??''); $address=$owner['emailKey']??null; $verified=$owner['verifiedAt']??null;
            if (!self::address($address) || !is_string($verified) || !preg_match('/\A[0-9]{4}-[0-9]{2}-[0-9]{2} [0-9]{2}:[0-9]{2}:[0-9]{2}\.[0-9]{6}\z/D',$verified)) throw new \RuntimeException('Invalid verified owner');
            $old=$this->statement('SELECT version FROM organizer_notification_consent WHERE workspace_id=? AND event_id=? FOR UPDATE',$scope)->fetchColumn();
            if ($old!==false) $old=self::version($old);
            $binding=[$recipient,hash('sha256',$address,true),$verified,$enabled,$enabled];
            if ($op==='create') {
                if ($old!==false) return $this->finish('CONFLICT');
                $changed=$this->statement('INSERT INTO organizer_notification_consent (workspace_id,event_id,recipient_id,email_digest,verified_at,enabled,enabled_at,version) VALUES (?,?,?,?,?,?,IF(?=1,UTC_TIMESTAMP(6),NULL),1)',[...$scope,...$binding]);
            } else {
                if ($old===false || $old!==$version) return $this->finish('CONFLICT');
                $changed=$this->statement('UPDATE organizer_notification_consent SET recipient_id=?,email_digest=?,verified_at=?,enabled=?,enabled_at=IF(?=1,UTC_TIMESTAMP(6),NULL),version=version+1 WHERE workspace_id=? AND event_id=? AND version=?',[...$binding,...$scope,$version]);
            }
            if ($changed->rowCount()!==1) throw new \RuntimeException('Mutation not confirmed');
            return $this->finish($op==='create'?'CREATED':'UPDATED');
        } catch (\Throwable) {
            try { if ($this->pdo->inTransaction()) $this->pdo->rollBack(); } catch (\Throwable) {}
            throw new \RuntimeException('Notification choice not confirmed; reload before retry');
        }
    }
    /** Resolve only the exact live lease, owner, verified address and consent. No pre-opt-in backlog. */
    public function resolve(array $lease): ?string
    {
        if (($lease['kind']??null)==='remember.due') throw new \InvalidArgumentException('Wrong notification category');
        $scope=self::scope($lease['workspaceId']??'',$lease['eventId']??'');
        $recipient=self::id($lease['recipientId']??''); $occurrence=self::id($lease['occurrenceId']??'');
        $intent=NotificationIntent::build($lease['workspaceId'],$lease['eventId'],$lease['occurrenceId'],$lease['recipientId'],$lease['kind']??'',$lease['locale']??'');
        if (!is_string($lease['key']??null) || !hash_equals($intent['key'],$lease['key']) || !is_int($lease['generation']??null) || $lease['generation']<1 || !is_int($lease['attempt']??null) || $lease['attempt']<1 || $lease['attempt']>6) throw new \InvalidArgumentException('Invalid notification lease');
        $this->independent();
        try {
            // The 50-second margin is deliberately conservative; the transport budget is at most 45s.
            $suppression=$this->mailSuppression?" AND NOT EXISTS (SELECT 1 FROM organizer_mail_suppression b WHERE b.email_digest=UNHEX(SHA2(LOWER(CONVERT(u.email_key USING ascii)),256)) AND (b.blocked=1 OR b.changed_at>=o.created_at))":'';
            $address=$this->statement("SELECT u.email_key FROM organizer_outbox o JOIN events e ON e.workspace_id=o.workspace_id AND e.id=o.event_id AND e.owner_user_id=o.recipient_id JOIN users u ON u.id=o.recipient_id JOIN memberships m ON m.workspace_id=o.workspace_id AND m.user_id=u.id JOIN organizer_notification_consent c ON c.workspace_id=o.workspace_id AND c.event_id=o.event_id AND c.recipient_id=u.id WHERE o.dedupe_key=? AND o.workspace_id=? AND o.event_id=? AND o.recipient_id=? AND o.occurrence_id=? AND o.kind=? AND o.locale=? AND o.lease_generation=? AND o.attempts=? AND o.state='LEASED' AND o.lease_until>UTC_TIMESTAMP(6)+INTERVAL 50 SECOND AND u.state='ACTIVE' AND u.email_verified_at IS NOT NULL AND m.state='ACTIVE' AND m.role='OWNER' AND e.lifecycle IN ('DRAFT','PUBLISHED','UNPUBLISHED') AND c.enabled=1 AND c.email_digest=UNHEX(SHA2(u.email_key,256)) AND c.verified_at=u.email_verified_at AND o.created_at>c.enabled_at$suppression LIMIT 1",[hex2bin($intent['key']),...$scope,$recipient,$occurrence,$intent['kind'],$intent['locale'],$lease['generation'],$lease['attempt']])->fetchColumn();
            if ($address===false) return null;
            if (!self::address($address)) throw new \RuntimeException('Invalid destination');
            return $address;
        } catch (\Throwable) { throw new \RuntimeException('Notification destination unavailable'); }
    }
    private static function id(string $id): string
    {
        if (!preg_match('/\A[0-9a-f]{32}\z/D',$id)) throw new \InvalidArgumentException('Invalid notification scope');
        return hex2bin($id);
    }
    private static function scope(string $workspace,string $event): array { return [self::id($workspace),self::id($event)]; }
    private static function version(mixed $v): int
    {
        if ((!is_int($v) && !is_string($v)) || !preg_match('/\A[1-9][0-9]{0,17}\z/D',(string)$v)) throw new \RuntimeException('Invalid consent version');
        return (int)$v;
    }
    private static function address(mixed $address): bool
    {
        return is_string($address) && strlen($address)<=254 && preg_match('/\A[\x21-\x7e]+\z/D',$address)===1 && filter_var($address,FILTER_VALIDATE_EMAIL)!==false;
    }
    private function independent(): void
    {
        if ($this->pdo->inTransaction()) throw new \LogicException('Independent notification connection required');
        try { if ((int)$this->pdo->query('SELECT @@autocommit')->fetchColumn()!==1) throw new \RuntimeException('Autocommit required'); }
        catch (\Throwable) { throw new \RuntimeException('Notification connection unavailable'); }
    }
    private function statement(string $sql,#[\SensitiveParameter] array $parameters): \PDOStatement
    {
        $stmt=$this->pdo->prepare($sql);
        if (!$stmt->execute($parameters)) throw new \RuntimeException('Statement failed');
        return $stmt;
    }
    private function finish(string $result): string
    {
        if (!$this->pdo->commit()) throw new \RuntimeException('Commit not confirmed');
        return $result;
    }
}
