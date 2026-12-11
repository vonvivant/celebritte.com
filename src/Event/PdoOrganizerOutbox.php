<?php
declare(strict_types=1);
namespace Celebritte\Event;

/** Experimental dedicated worker adapter for schema draft 002. Does not send mail. */
final class PdoOrganizerOutbox implements OrganizerOutboxStore
{
    public function __construct(private readonly \PDO $pdo)
    {
        if ($pdo->getAttribute(\PDO::ATTR_DRIVER_NAME)!=='mysql'
            || $pdo->getAttribute(\PDO::ATTR_ERRMODE)!==\PDO::ERRMODE_EXCEPTION
            || $pdo->getAttribute(\PDO::ATTR_EMULATE_PREPARES)
            || $pdo->getAttribute(\PDO::ATTR_PERSISTENT)) {
            throw new \RuntimeException('Dedicated native MySQL PDO connection required');
        }
    }

    /** Reserve a single due intent; never send until the reservation commit is confirmed. */
    public function claim(): ?array
    {
        $this->independent();
        try {
            if (!$this->pdo->beginTransaction()) throw new \RuntimeException('Transaction unavailable');
            $row=$this->statement("SELECT LOWER(HEX(dedupe_key)) AS `key`,LOWER(HEX(workspace_id)) AS workspaceId,LOWER(HEX(event_id)) AS eventId,LOWER(HEX(occurrence_id)) AS occurrenceId,LOWER(HEX(recipient_id)) AS recipientId,kind,locale,attempts,lease_generation AS generation FROM organizer_outbox WHERE state='PENDING' AND attempts<6 AND available_at<=UTC_TIMESTAMP(6) ORDER BY available_at,dedupe_key LIMIT 1 FOR UPDATE",[])->fetch(\PDO::FETCH_ASSOC);
            if ($row===false) { $this->commit(); return null; }
            foreach (['workspaceId','eventId','occurrenceId','recipientId'] as $field) self::hex($row[$field],32);
            $key=self::hex($row['key'],64); $generation=self::number($row['generation']); $attempt=self::number($row['attempts']);
            if ($attempt>5 || $generation>=PHP_INT_MAX-1) throw new \RuntimeException('Invalid lease state');
            $intent=NotificationIntent::build($row['workspaceId'],$row['eventId'],$row['occurrenceId'],$row['recipientId'],$row['kind'],$row['locale']);
            if (!hash_equals($intent['key'],$key)) throw new \RuntimeException('Invalid stored intent');
            $changed=$this->statement("UPDATE organizer_outbox SET state='LEASED',attempts=attempts+1,lease_generation=lease_generation+1,available_at=NULL,lease_until=UTC_TIMESTAMP(6)+INTERVAL 120 SECOND WHERE dedupe_key=? AND state='PENDING' AND attempts=? AND lease_generation=?",[hex2bin($key),$attempt,$generation]);
            if ($changed->rowCount()!==1) throw new \RuntimeException('Lease not confirmed');
            $this->commit();
            return $intent+['attempt'=>$attempt+1,'generation'=>$generation+1];
        } catch (\Throwable) { $this->fail('Outbox claim not confirmed'); }
    }

    /** Revalidate the leased recipient immediately before delivery; caller must also check consent. */
    public function eligible(string $key,int $generation,int $attempt): bool
    {
        $params=$this->lease($key,$generation,$attempt); $this->independent();
        try {
            // Owner-only notifications; revoked/archived/suspended entities never qualify.
            $row=$this->statement("SELECT 1 FROM organizer_outbox o JOIN events e ON e.workspace_id=o.workspace_id AND e.id=o.event_id AND e.owner_user_id=o.recipient_id JOIN users u ON u.id=o.recipient_id JOIN memberships m ON m.workspace_id=o.workspace_id AND m.user_id=o.recipient_id WHERE o.dedupe_key=? AND o.lease_generation=? AND o.attempts=? AND o.state='LEASED' AND o.lease_until>UTC_TIMESTAMP(6) AND u.state='ACTIVE' AND u.email_verified_at IS NOT NULL AND m.state='ACTIVE' AND m.role='OWNER' AND e.lifecycle IN ('DRAFT','PUBLISHED','UNPUBLISHED') LIMIT 1",$params)->fetchColumn();
            return $row===1 || $row==='1';
        } catch (\Throwable) { throw new \RuntimeException('Outbox eligibility unavailable'); }
    }

    /** A stale worker cannot complete a newer or expired lease. An uncertain send is quarantined. */
    public function complete(string $key,int $generation,int $attempt,string $result): bool
    {
        $params=$this->lease($key,$generation,$attempt);
        // Policy computes relative delay; SQL uses the database clock to avoid host clock drift.
        $outcome=$result==='suppressed'?['state'=>'SUPPRESSED','availableAt'=>null]:OutboxPolicy::outcome($attempt,0,$result);
        $this->independent();
        try {
            return $this->statement("UPDATE organizer_outbox SET state=?,available_at=TIMESTAMPADD(SECOND,?,UTC_TIMESTAMP(6)),lease_until=NULL WHERE dedupe_key=? AND lease_generation=? AND attempts=? AND state='LEASED' AND lease_until>UTC_TIMESTAMP(6)",[$outcome['state'],$outcome['availableAt'],...$params])->rowCount()===1;
        } catch (\Throwable) { throw new \RuntimeException('Outbox completion not confirmed; do not resend'); }
    }

    /** Bounded recovery: an expired lease might have sent successfully. No automatic resend. */
    public function quarantineExpired(): int
    {
        $this->independent();
        try {
            return $this->statement("UPDATE organizer_outbox SET state='AMBIGUOUS',lease_until=NULL,available_at=NULL WHERE state='LEASED' AND lease_until<=UTC_TIMESTAMP(6) ORDER BY lease_until,dedupe_key LIMIT 100",[])->rowCount();
        } catch (\Throwable) { throw new \RuntimeException('Outbox quarantine not confirmed'); }
    }

    private function lease(string $key,int $generation,int $attempt): array
    {
        self::hex($key,64);
        if ($generation<1 || $attempt<1 || $attempt>6) throw new \InvalidArgumentException('Invalid lease token');
        return [hex2bin($key),$generation,$attempt];
    }
    private static function hex(mixed $value,int $length): string
    {
        if (!is_string($value) || strlen($value)!==$length || !preg_match('/\A[0-9a-f]+\z/D',$value)) throw new \InvalidArgumentException('Invalid outbox ID');
        return $value;
    }
    private static function number(mixed $value): int
    {
        if (is_int($value) && $value>=0) return $value;
        if (is_string($value) && preg_match('/\A(?:0|[1-9][0-9]{0,17})\z/D',$value)) return (int)$value;
        throw new \RuntimeException('Invalid outbox integer');
    }
    private function independent(): void
    {
        if ($this->pdo->inTransaction()) throw new \LogicException('Independent worker connection required');
        try { if ((int)$this->pdo->query('SELECT @@autocommit')->fetchColumn()!==1) throw new \RuntimeException('Autocommit required'); }
        catch (\Throwable) { throw new \RuntimeException('Outbox connection unavailable'); }
    }
    private function statement(string $sql,array $params): \PDOStatement
    {
        $stmt=$this->pdo->prepare($sql);
        if (!$stmt->execute($params)) throw new \RuntimeException('Statement failed');
        return $stmt;
    }
    private function commit(): void
    {
        if (!$this->pdo->commit()) throw new \RuntimeException('Commit not confirmed');
    }
    private function fail(string $message): never
    {
        try { if ($this->pdo->inTransaction()) $this->pdo->rollBack(); } catch (\Throwable) {}
        throw new \RuntimeException($message);
    }
}
