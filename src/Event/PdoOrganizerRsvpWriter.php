<?php
declare(strict_types=1);
namespace Celebritte\Event;

/** Owner-only RSVP mutation for draft schema 002; integrated with the private lab API, no guest token. */
final class PdoOrganizerRsvpWriter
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

    /** Revalidate and lock the session in the mutation; digest comes from trusted cookie transport. Version is a CAS token. */
    public function update(#[\SensitiveParameter] string $sessionDigest,string $workspaceId,string $eventId,string $invitationId,int $expectedVersion,string $status,int $confirmed): string
    {
        if (strlen($sessionDigest)!==32) throw new \InvalidArgumentException('Invalid session digest');
        foreach ([$workspaceId,$eventId,$invitationId] as $id) {
            if (preg_match('/\A[0-9a-f]{32}\z/D',$id)!==1) throw new \InvalidArgumentException('Invalid RSVP scope');
        }
        if ($expectedVersion<1 || $expectedVersion>=999999999999999999 || !self::validResponse(1000000,$status,$confirmed)) {
            throw new \InvalidArgumentException('Invalid RSVP update');
        }
        if ($this->pdo->inTransaction()) throw new \LogicException('Independent write transaction required');
        $scope=[hex2bin($workspaceId),hex2bin($eventId)];
        try {
            if ((int)$this->pdo->query('SELECT @@autocommit')->fetchColumn()!==1 || !$this->pdo->beginTransaction()) {
                throw new \RuntimeException('Write transaction unavailable');
            }
            // Lock the current owner, account, membership, event and session rows before any mutation.
            $owner=$this->statement("SELECT u.locale,LOWER(HEX(u.id)) AS actorId FROM events e JOIN users u ON u.id=e.owner_user_id JOIN memberships m ON m.workspace_id=e.workspace_id AND m.user_id=u.id JOIN sessions s ON s.user_id=u.id WHERE e.workspace_id=? AND e.id=? AND s.token_digest=? AND s.revoked_at IS NULL AND s.expires_at>UTC_TIMESTAMP(6) AND u.state='ACTIVE' AND u.email_verified_at IS NOT NULL AND m.state='ACTIVE' AND m.role='OWNER' AND e.lifecycle IN ('DRAFT','PUBLISHED','UNPUBLISHED') FOR UPDATE",[...$scope,$sessionDigest])->fetch(\PDO::FETCH_ASSOC);
            if ($owner===false) return $this->complete('DENIED');
            $actorId=$owner['actorId']??null;
            if (!is_string($actorId) || preg_match('/\A[0-9a-f]{32}\z/D',$actorId)!==1) throw new \RuntimeException('Invalid owner snapshot');
            $keys=[...$scope,hex2bin($invitationId)];
            $old=$this->statement('SELECT capacity,confirmed,status,version FROM organizer_invitations WHERE workspace_id=? AND event_id=? AND id=? FOR UPDATE',$keys)->fetch(\PDO::FETCH_ASSOC);
            if ($old===false) return $this->complete('DENIED');
            $capacity=self::number($old['capacity']); $previous=self::number($old['confirmed']); $version=self::number($old['version']);
            if (!self::validResponse($capacity,$old['status'],$previous) || $version<1) throw new \RuntimeException('Invalid invitation snapshot');
            if ($version!==$expectedVersion) return $this->complete('CONFLICT');
            if (!self::validResponse($capacity,$status,$confirmed)) return $this->complete('INVALID_CAPACITY');
            if ($old['status']===$status && $previous===$confirmed) return $this->complete('UNCHANGED');
            $kind=$status==='confirmed' && $old['status']!=='confirmed'?'rsvp.confirmed':'rsvp.changed';
            $intent=NotificationIntent::build($workspaceId,$eventId,bin2hex(random_bytes(16)),$actorId,$kind,$owner['locale']);
            $update=$this->statement('UPDATE organizer_invitations SET status=?,confirmed=?,version=version+1 WHERE workspace_id=? AND event_id=? AND id=? AND version=?',[$status,$confirmed,...$keys,$expectedVersion]);
            if ($update->rowCount()!==1) throw new \RuntimeException('RSVP update unconfirmed');
            // One durable intent per committed change, never an SMTP send inside the transaction.
            $insert=$this->statement("INSERT INTO organizer_outbox (dedupe_key,workspace_id,event_id,occurrence_id,recipient_id,kind,locale,state,available_at,created_at) VALUES (?,?,?,?,?,?,?,'PENDING',UTC_TIMESTAMP(6),UTC_TIMESTAMP(6))",[hex2bin($intent['key']),...$scope,hex2bin($intent['occurrenceId']),hex2bin($actorId),$kind,$owner['locale']]);
            if ($insert->rowCount()!==1) throw new \RuntimeException('Notification insert unconfirmed');
            return $this->complete('UPDATED');
        } catch (\Throwable) {
            try { if ($this->pdo->inTransaction()) $this->pdo->rollBack(); } catch (\Throwable) {}
            // A lost commit response is ambiguous; do not blindly retry or disclose SQL details.
            throw new \RuntimeException('RSVP mutation not confirmed; reload before retry');
        }
    }

    private static function validResponse(int $capacity,string $status,int $confirmed): bool
    {
        return $capacity>=1 && $capacity<=1000000 && $confirmed>=0 && $confirmed<=$capacity
            && in_array($status,['pending','confirmed','declined'],true)
            && ($status==='confirmed'?$confirmed>0:$confirmed===0);
    }

    private static function number(mixed $value): int
    {
        if (is_int($value) && $value>=0) return $value;
        if (is_string($value) && preg_match('/\A(?:0|[1-9][0-9]{0,17})\z/D',$value)) return (int)$value;
        throw new \RuntimeException('Invalid integer from database');
    }

    private function statement(string $sql,#[\SensitiveParameter] array $params): \PDOStatement
    {
        $stmt=$this->pdo->prepare($sql);
        if (!$stmt->execute($params)) throw new \RuntimeException('Statement failed');
        return $stmt;
    }

    private function complete(string $result): string
    {
        if (!$this->pdo->commit()) throw new \RuntimeException('Commit not confirmed');
        return $result;
    }
}
