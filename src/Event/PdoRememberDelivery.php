<?php
declare(strict_types=1);
namespace Celebritte\Event;

use Celebritte\Publication\{PdoPublicationSnapshot,Policy};

/** Separate, single-event Remember queue. Generic notification consent never authorizes these leases. */
final class PdoRememberDelivery implements OrganizerOutboxStore,OrganizerRecipientResolver
{
    private readonly array $scope;
    private readonly PdoPublicationSnapshot $publication;
    private int $expiredPending=0;
    private int $obsoletePending=0;

    public function __construct(private readonly \PDO $pdo,private readonly string $workspace,private readonly string $event,private readonly string $merchant,private readonly string $environment,private readonly bool $eventTiming=false,private readonly bool $mailSuppression=false)
    {
        $this->scope=[OwnerEvents::id($workspace),OwnerEvents::id($event)];
        $this->publication=new PdoPublicationSnapshot($pdo,$merchant,$environment);
    }

    /** Explicit bounded enqueue, never a bulk historical backfill. The resolver rechecks every send. */
    public function enqueue():int
    {
        $this->independent();
        try {
            if (!$this->pdo->beginTransaction()) throw new \RuntimeException('Transaction unavailable');
            if (!$this->lockEvent()||!$this->live()) {$this->commit();return 0;}
            $suppression=$this->mailSuppression?" AND NOT EXISTS (SELECT 1 FROM organizer_mail_suppression b WHERE b.email_digest=UNHEX(SHA2(LOWER(CONVERT(u.email_key USING ascii)),256)) AND (b.blocked=1 OR b.changed_at>=o.planned_at))":'';
            $rows=$this->stmt("SELECT LOWER(HEX(o.occurrence_id)) AS occurrenceId,LOWER(HEX(o.recipient_id)) AS recipientId,u.locale FROM organizer_remember_occurrences o JOIN events e ON e.workspace_id=o.workspace_id AND e.id=o.event_id AND e.owner_user_id=o.recipient_id JOIN event_publications p ON p.workspace_id=o.workspace_id AND p.event_id=o.event_id JOIN users u ON u.id=o.recipient_id JOIN organizer_remember_consent c ON c.workspace_id=o.workspace_id AND c.event_id=o.event_id AND c.recipient_id=u.id AND c.version=o.consent_version LEFT JOIN organizer_remember_delivery d ON d.occurrence_id=o.occurrence_id WHERE o.workspace_id=? AND o.event_id=? AND TIMESTAMPDIFF(SECOND,'1970-01-01 00:00:00',o.planned_at)>p.published_at AND c.enabled=1 AND c.email_digest=UNHEX(SHA2(u.email_key,256)) AND c.verified_at=u.email_verified_at AND o.planned_at>UTC_TIMESTAMP(6)-INTERVAL 850 SECOND AND o.planned_at<=UTC_TIMESTAMP(6) AND d.occurrence_id IS NULL$suppression ORDER BY o.planned_at,o.occurrence_id LIMIT 100",$this->scope)->fetchAll(\PDO::FETCH_ASSOC);
            if (count($rows)>100) throw new \RuntimeException('Queue budget exceeded');
            foreach ($rows as $row) {
                $intent=$this->intent($row);
                $s=$this->stmt("INSERT INTO organizer_remember_delivery (occurrence_id,dedupe_key,merchant,environment,locale,state,available_at,created_at) VALUES (?,?,?,?,?,'PENDING',UTC_TIMESTAMP(6),UTC_TIMESTAMP(6))",[OwnerEvents::id($intent['occurrenceId']),hex2bin($intent['key']),$this->merchant,$this->environment,$intent['locale']]);
                if ($s->rowCount()!==1) throw new \RuntimeException('Enqueue not confirmed');
            }
            $this->commit();return count($rows);
        } catch (\Throwable) {$this->fail('Remember enqueue not confirmed');}
    }

    /** Cheap scoped check before charging a global claim quota during a multi-event sweep. */
    public function hasDue():bool
    {
        $this->independent();
        $v=$this->stmt("SELECT 1 FROM organizer_remember_delivery d JOIN organizer_remember_occurrences o ON o.occurrence_id=d.occurrence_id WHERE o.workspace_id=? AND o.event_id=? AND d.merchant=? AND d.environment=? AND d.state='PENDING' AND d.attempts<6 AND d.available_at<=UTC_TIMESTAMP(6) AND o.planned_at>UTC_TIMESTAMP(6)-INTERVAL 850 SECOND AND o.planned_at<=UTC_TIMESTAMP(6) LIMIT 1",[...$this->scope,$this->merchant,$this->environment])->fetchColumn();
        return $v===1||$v==='1';
    }

    public function claim():?array
    {
        $this->independent();
        try {
            if (!$this->pdo->beginTransaction()) throw new \RuntimeException('Transaction unavailable');
            $row=$this->stmt("SELECT LOWER(HEX(d.dedupe_key)) AS \x60key\x60,LOWER(HEX(o.occurrence_id)) AS occurrenceId,LOWER(HEX(o.recipient_id)) AS recipientId,d.locale,d.attempts,d.lease_generation AS generation FROM organizer_remember_delivery d JOIN organizer_remember_occurrences o ON o.occurrence_id=d.occurrence_id WHERE o.workspace_id=? AND o.event_id=? AND d.merchant=? AND d.environment=? AND d.state='PENDING' AND d.attempts<6 AND d.available_at<=UTC_TIMESTAMP(6) AND o.planned_at>UTC_TIMESTAMP(6)-INTERVAL 850 SECOND AND o.planned_at<=UTC_TIMESTAMP(6) ORDER BY d.available_at,d.dedupe_key LIMIT 1 FOR UPDATE",[...$this->scope,$this->merchant,$this->environment])->fetch(\PDO::FETCH_ASSOC);
            if ($row===false) {$this->commit();return null;}
            $intent=$this->intent($row);$attempt=self::integer($row['attempts'],5);$generation=self::integer($row['generation'],OwnerEvents::MAX_VERSION-1);
            if (!is_string($row['key'])||!hash_equals($intent['key'],$row['key'])) throw new \RuntimeException('Invalid Remember queue key');
            $s=$this->stmt("UPDATE organizer_remember_delivery SET state='LEASED',attempts=attempts+1,lease_generation=lease_generation+1,available_at=NULL,lease_until=UTC_TIMESTAMP(6)+INTERVAL 120 SECOND WHERE dedupe_key=? AND merchant=? AND environment=? AND state='PENDING' AND attempts=? AND lease_generation=?",[hex2bin($intent['key']),$this->merchant,$this->environment,$attempt,$generation]);
            if ($s->rowCount()!==1) throw new \RuntimeException('Lease not confirmed');
            $this->commit();return $intent+['attempt'=>$attempt+1,'generation'=>$generation+1];
        } catch (\Throwable) {$this->fail('Remember lease not confirmed');}
    }

    public function eligible(string $key,int $generation,int $attempt):bool
    {
        $params=$this->fence($key,$generation,$attempt);$this->independent();
        $v=$this->stmt("SELECT 1 FROM organizer_remember_delivery d JOIN organizer_remember_occurrences o ON o.occurrence_id=d.occurrence_id WHERE o.workspace_id=? AND o.event_id=? AND d.merchant=? AND d.environment=? AND d.dedupe_key=? AND d.lease_generation=? AND d.attempts=? AND d.state='LEASED' AND d.lease_until>UTC_TIMESTAMP(6)+INTERVAL 50 SECOND AND o.planned_at>UTC_TIMESTAMP(6)-INTERVAL 850 SECOND AND o.planned_at<=UTC_TIMESTAMP(6)",$params)->fetchColumn();
        return $v===1||$v==='1';
    }

    /** Last DB operation before SMTP: exact fence, current rule, anchor, consent, owner and publication. */
    public function resolve(array $lease):?string
    {
        if (($lease['workspaceId']??null)!==$this->workspace||($lease['eventId']??null)!==$this->event||($lease['kind']??null)!=='remember.due') throw new \InvalidArgumentException('Invalid Remember lease scope');
        $intent=$this->intent($lease);
        if (!is_string($lease['key']??null)||!hash_equals($intent['key'],$lease['key'])||!is_int($lease['generation']??null)||!is_int($lease['attempt']??null)) throw new \InvalidArgumentException('Invalid Remember lease');
        $params=$this->fence($intent['key'],$lease['generation'],$lease['attempt']);$this->independent();
        try {
            if (!$this->pdo->beginTransaction()) throw new \RuntimeException('Transaction unavailable');
            if (!$this->lockEvent()||!$this->live()) return $this->finish(null);
            $suppression=$this->mailSuppression?" AND NOT EXISTS (SELECT 1 FROM organizer_mail_suppression b WHERE b.email_digest=UNHEX(SHA2(LOWER(CONVERT(u.email_key USING ascii)),256)) AND (b.blocked=1 OR b.changed_at>=o.planned_at))":'';
            $row=$this->stmt("SELECT LOWER(HEX(o.rule_id)) AS ruleId,o.ordinal,o.rule_version AS ruleVersion,DATE_FORMAT(o.planned_at,'%Y-%m-%d %H:%i:%s.%f') AS plannedAt,DATE_FORMAT(o.created_at,'%Y-%m-%d %H:%i:%s.%f') AS createdAt,DATE_FORMAT(o.anchor_at,'%Y-%m-%dT%H:%i:%sZ') AS anchorAt,r.rule_json,DATE_FORMAT(r.created_at,'%Y-%m-%d %H:%i:%s.%f') AS ruleCreated,DATE_FORMAT(c.enabled_at,'%Y-%m-%d %H:%i:%s.%f') AS consentEnabled,u.email_key AS address FROM organizer_remember_delivery d JOIN organizer_remember_occurrences o ON o.occurrence_id=d.occurrence_id JOIN events e ON e.workspace_id=o.workspace_id AND e.id=o.event_id AND e.owner_user_id=o.recipient_id JOIN event_publications p ON p.workspace_id=o.workspace_id AND p.event_id=o.event_id JOIN users u ON u.id=o.recipient_id JOIN memberships m ON m.workspace_id=e.workspace_id AND m.user_id=u.id JOIN organizer_remember_consent c ON c.workspace_id=o.workspace_id AND c.event_id=o.event_id AND c.recipient_id=u.id AND c.version=o.consent_version JOIN organizer_remember_rule_revisions r ON r.workspace_id=o.workspace_id AND r.event_id=o.event_id AND r.rule_id=o.rule_id AND r.version=o.rule_version WHERE o.workspace_id=? AND o.event_id=? AND d.merchant=? AND d.environment=? AND d.dedupe_key=? AND d.lease_generation=? AND d.attempts=? AND o.occurrence_id=? AND o.recipient_id=? AND d.locale=? AND d.state='LEASED' AND d.lease_until>UTC_TIMESTAMP(6)+INTERVAL 50 SECOND AND e.lifecycle='PUBLISHED' AND u.state='ACTIVE' AND u.email_verified_at IS NOT NULL AND m.role='OWNER' AND m.state='ACTIVE' AND TIMESTAMPDIFF(SECOND,'1970-01-01 00:00:00',o.planned_at)>p.published_at AND c.enabled=1 AND c.email_digest=UNHEX(SHA2(u.email_key,256)) AND c.verified_at=u.email_verified_at AND r.rule_json IS NOT NULL AND NOT EXISTS (SELECT 1 FROM organizer_remember_rule_revisions newer WHERE newer.workspace_id=r.workspace_id AND newer.event_id=r.event_id AND newer.rule_id=r.rule_id AND newer.version>r.version)$suppression FOR UPDATE",[...$params,OwnerEvents::id($intent['occurrenceId']),OwnerEvents::id($intent['recipientId']),$intent['locale']])->fetch(\PDO::FETCH_ASSOC);
            if ($row===false) return $this->finish(null);
            try {$fields=RememberRule::decode($row['rule_json']);}
            catch (RememberUtcRangeException) {
                // Only a fully valid canonical legacy rule may be suppressed without a storage error.
                RememberRule::decodeForRepair($row['rule_json']);
                return $this->finish(null);
            }
            $anchor=$this->anchor($fields);
            $occ=$intent+['ruleId'=>$row['ruleId'],'ordinal'=>self::integer($row['ordinal'],365),'ruleVersion'=>self::integer($row['ruleVersion'],999),'plannedAt'=>$row['plannedAt'],'createdAt'=>$row['createdAt'],'anchorAt'=>$row['anchorAt']];
            $now=$this->pdo->query("SELECT DATE_FORMAT(UTC_TIMESTAMP(6),'%Y-%m-%d %H:%i:%s.%f')")->fetchColumn();
            if (!is_string($now)||!RememberDeliveryPolicy::permits($occ,$fields,$anchor,$row['ruleCreated'],$row['consentEnabled'],$now)) return $this->finish(null);
            $address=$row['address'];
            if (!is_string($address)||strlen($address)>254||preg_match('/\A[\x21-\x7e]+\z/D',$address)!==1||filter_var($address,FILTER_VALIDATE_EMAIL)===false) throw new \RuntimeException('Invalid verified destination');
            // Final elapsed-time checks after calculation; no SMTP inside a DB transaction.
            if (!$this->live()||!$this->fenceLive($params)) return $this->finish(null);
            return $this->finish($address);
        } catch (\Throwable) {$this->fail('Remember destination unavailable');}
    }

    public function complete(string $key,int $generation,int $attempt,string $result):bool
    {
        $params=$this->fence($key,$generation,$attempt);$this->independent();
        $out=$result==='suppressed'?['state'=>'SUPPRESSED','availableAt'=>null]:OutboxPolicy::outcome($attempt,0,$result);
        return $this->stmt("UPDATE organizer_remember_delivery d JOIN organizer_remember_occurrences o ON o.occurrence_id=d.occurrence_id SET d.state=?,d.available_at=TIMESTAMPADD(SECOND,?,UTC_TIMESTAMP(6)),d.lease_until=NULL WHERE o.workspace_id=? AND o.event_id=? AND d.merchant=? AND d.environment=? AND d.dedupe_key=? AND d.lease_generation=? AND d.attempts=? AND d.state='LEASED' AND d.lease_until>UTC_TIMESTAMP(6)",[$out['state'],$out['availableAt'],...$params])->rowCount()===1;
    }

    public function quarantineExpired():int
    {
        $this->independent();
        // Single-table UPDATE with bounded subquery avoids MariaDB multi-table UPDATE LIMIT differences.
        $expired=$this->stmt("UPDATE organizer_remember_delivery SET state='AMBIGUOUS',available_at=NULL,lease_until=NULL WHERE merchant=? AND environment=? AND state='LEASED' AND lease_until<=UTC_TIMESTAMP(6) AND occurrence_id IN (SELECT occurrence_id FROM organizer_remember_occurrences WHERE workspace_id=? AND event_id=?) ORDER BY lease_until,dedupe_key LIMIT 100",[$this->merchant,$this->environment,...$this->scope])->rowCount();
        $this->expiredPending=$this->stmt("UPDATE organizer_remember_delivery SET state='SUPPRESSED',available_at=NULL,lease_until=NULL WHERE merchant=? AND environment=? AND state='PENDING' AND occurrence_id IN (SELECT occurrence_id FROM organizer_remember_occurrences WHERE workspace_id=? AND event_id=? AND planned_at<=UTC_TIMESTAMP(6)-INTERVAL 850 SECOND) ORDER BY available_at,dedupe_key LIMIT 100",[$this->merchant,$this->environment,...$this->scope])->rowCount();
        // Only pending work is cancelled eagerly. A leased send may have crossed the SMTP boundary.
        $this->obsoletePending=$this->stmt("UPDATE organizer_remember_delivery SET state='SUPPRESSED',available_at=NULL,lease_until=NULL WHERE merchant=? AND environment=? AND state='PENDING' AND occurrence_id IN (SELECT o.occurrence_id FROM organizer_remember_occurrences o WHERE o.workspace_id=? AND o.event_id=? AND (NOT EXISTS (SELECT 1 FROM events e JOIN users u ON u.id=e.owner_user_id JOIN memberships m ON m.workspace_id=e.workspace_id AND m.user_id=u.id JOIN event_publications p ON p.workspace_id=e.workspace_id AND p.event_id=e.id JOIN organizer_remember_consent c ON c.workspace_id=e.workspace_id AND c.event_id=e.id AND c.recipient_id=u.id WHERE e.workspace_id=o.workspace_id AND e.id=o.event_id AND e.owner_user_id=o.recipient_id AND e.lifecycle='PUBLISHED' AND u.state='ACTIVE' AND u.email_verified_at IS NOT NULL AND m.state='ACTIVE' AND m.role='OWNER' AND c.enabled=1 AND c.version=o.consent_version AND c.email_digest=UNHEX(SHA2(u.email_key,256)) AND c.verified_at=u.email_verified_at AND TIMESTAMPDIFF(SECOND,'1970-01-01 00:00:00',o.planned_at)>p.published_at) OR EXISTS (SELECT 1 FROM organizer_remember_rule_revisions r WHERE r.workspace_id=o.workspace_id AND r.event_id=o.event_id AND r.rule_id=o.rule_id AND r.version>o.rule_version))) ORDER BY available_at,dedupe_key LIMIT 100",[$this->merchant,$this->environment,...$this->scope])->rowCount();
        return $expired;
    }
    public function obsoletePending():int {return $this->obsoletePending;}
    public function expiredPending():int {return $this->expiredPending;}

    private function anchor(array $f):?array
    {
        if ($f['mode']!=='relative') return null;
        if ($f['anchorId']==='event') {
            if (!$this->eventTiming) return null;
            $r=$this->stmt("SELECT DATE_FORMAT(starts_at,'%Y-%m-%dT%H:%i:%sZ') AS utc,DATE_FORMAT(created_at,'%Y-%m-%d %H:%i:%s.%f') AS changedAt,time_zone AS zone FROM organizer_event_timing_revisions WHERE workspace_id=? AND event_id=? ORDER BY version DESC LIMIT 1 FOR UPDATE",$this->scope)->fetch(\PDO::FETCH_ASSOC);
            if ($r===false||$r['zone']!==$f['zone']||$r['utc']===null) return null;
        } else {
            $r=$this->stmt("SELECT DATE_FORMAT(starts_at,'%Y-%m-%dT%H:%i:%sZ') AS utc,DATE_FORMAT(remember_changed_at,'%Y-%m-%d %H:%i:%s.%f') AS changedAt FROM organizer_schedule WHERE workspace_id=? AND event_id=? AND id=? FOR UPDATE",[...$this->scope,OwnerEvents::id($f['anchorId'])])->fetch(\PDO::FETCH_ASSOC);
            if ($r===false) return null;
        }
        return ['utc'=>$r['utc'],'changedAt'=>$r['changedAt']];
    }
    private function lockEvent():bool
    {
        $v=$this->stmt("SELECT 1 FROM events WHERE workspace_id=? AND id=? AND lifecycle='PUBLISHED' FOR UPDATE",$this->scope)->fetchColumn();
        return $v===1||$v==='1';
    }
    private function live():bool
    {
        $s=$this->publication->withinTransaction($this->workspace,$this->event);
        if ($s===null||!Policy::isLive($s['event'])) return false;
        $now=$this->publication->clock();
        if ($now<$s['asOf']) throw new \RuntimeException('Publication clock regressed');
        return $s['activeUntil']>$now+RememberDeliveryPolicy::MARGIN_SECONDS;
    }
    private function fenceLive(array $params):bool
    {
        $v=$this->stmt("SELECT 1 FROM organizer_remember_delivery d JOIN organizer_remember_occurrences o ON o.occurrence_id=d.occurrence_id WHERE o.workspace_id=? AND o.event_id=? AND d.merchant=? AND d.environment=? AND d.dedupe_key=? AND d.lease_generation=? AND d.attempts=? AND d.state='LEASED' AND d.lease_until>UTC_TIMESTAMP(6)+INTERVAL 50 SECOND AND o.planned_at>UTC_TIMESTAMP(6)-INTERVAL 850 SECOND AND o.planned_at<=UTC_TIMESTAMP(6) FOR UPDATE",$params)->fetchColumn();
        return $v===1||$v==='1';
    }
    private function intent(array $row):array
    {
        OwnerEvents::id($row['occurrenceId']??'');OwnerEvents::id($row['recipientId']??'');
        return NotificationIntent::build($this->workspace,$this->event,$row['occurrenceId'],$row['recipientId'],'remember.due',$row['locale']);
    }
    private function fence(string $key,int $generation,int $attempt):array
    {
        if (!preg_match('/\A[0-9a-f]{64}\z/D',$key)||$generation<1||$generation>OwnerEvents::MAX_VERSION||$attempt<1||$attempt>6) throw new \InvalidArgumentException('Invalid Remember fence');
        return [...$this->scope,$this->merchant,$this->environment,hex2bin($key),$generation,$attempt];
    }
    private static function integer(mixed $v,int $max):int
    {
        if ((!is_int($v)&&!is_string($v))||!preg_match('/\A(?:0|[1-9][0-9]{0,17})\z/D',(string)$v)||(int)$v>$max) throw new \RuntimeException('Invalid queue integer');
        return (int)$v;
    }
    private function independent():void
    {if ($this->pdo->inTransaction()||(int)$this->pdo->query('SELECT @@autocommit')->fetchColumn()!==1) throw new \LogicException('Independent queue operation required');}
    private function stmt(string $sql,#[\SensitiveParameter] array $params):\PDOStatement
    {$s=$this->pdo->prepare($sql);if (!$s->execute($params)) throw new \RuntimeException('Statement failed');return $s;}
    private function commit():void {if (!$this->pdo->commit()) throw new \RuntimeException('Commit not confirmed');}
    private function finish(?string $value):?string {$this->commit();return $value;}
    private function fail(string $message):never
    {try {if ($this->pdo->inTransaction()) $this->pdo->rollBack();}catch(\Throwable){}throw new \RuntimeException($message);}
}
