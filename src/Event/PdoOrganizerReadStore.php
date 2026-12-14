<?php
declare(strict_types=1);
namespace Celebritte\Event;

/** Experimental read-only adapter for the organizer schema draft; never dispatch HTTP here. */
final class PdoOrganizerReadStore
{
    public function __construct(private readonly \PDO $pdo,private readonly bool $notifications=false,private readonly bool $moneyGoals=false,private readonly bool $eventTiming=false,private readonly bool $rememberRules=false,private readonly bool $rememberConsent=false,private readonly bool $rememberHistory=false,private readonly bool $mailSuppression=false)
    {
        if ($pdo->getAttribute(\PDO::ATTR_DRIVER_NAME)!=='mysql'
            || $pdo->getAttribute(\PDO::ATTR_ERRMODE)!==\PDO::ERRMODE_EXCEPTION
            || $pdo->getAttribute(\PDO::ATTR_EMULATE_PREPARES)
            || $pdo->getAttribute(\PDO::ATTR_PERSISTENT)) {
            throw new \RuntimeException('Dedicated native MySQL PDO connection required');
        }
    }

    /** Binary session digest comes from trusted cookie transport; revalidate session and event in one snapshot. */
    public function load(#[\SensitiveParameter] string $sessionDigest,string $workspaceId,string $eventId): ?array
    {
        if (strlen($sessionDigest)!==32) return null;
        foreach ([$workspaceId,$eventId] as $id) {
            if (preg_match('/\A[0-9a-f]{32}\z/D',$id)!==1) return null;
        }
        if ($this->pdo->inTransaction()) throw new \LogicException('Independent read transaction required');
        $scope=[hex2bin($workspaceId),hex2bin($eventId)];
        try {
            if ((int)$this->pdo->query('SELECT @@autocommit')->fetchColumn()!==1) throw new \RuntimeException('Autocommit required');
            if ($this->pdo->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ, READ ONLY')===false
                || !$this->pdo->beginTransaction()) throw new \RuntimeException('Read transaction unavailable');
            // No event data is loaded unless the owner/account/membership predicate matches.
            $owner=$this->rows("SELECT LOWER(HEX(e.owner_user_id)) AS ownerId,e.lifecycle,e.title FROM events e JOIN users u ON u.id=e.owner_user_id JOIN memberships m ON m.workspace_id=e.workspace_id AND m.user_id=u.id JOIN sessions s ON s.user_id=u.id WHERE e.workspace_id=? AND e.id=? AND s.token_digest=? AND s.revoked_at IS NULL AND s.expires_at>UTC_TIMESTAMP(6) AND u.state='ACTIVE' AND u.email_verified_at IS NOT NULL AND m.state='ACTIVE' AND m.role='OWNER' AND e.lifecycle IN ('DRAFT','PUBLISHED','UNPUBLISHED') LIMIT 1",[...$scope,$sessionDigest]);
            if (!$owner) {
                if (!$this->pdo->commit()) throw new \RuntimeException('Read completion unconfirmed');
                return null;
            }
            $access=new OrganizerAccess($owner[0]['ownerId'],$workspaceId,$owner[0]['ownerId'],$workspaceId,$eventId,true,true,true,true,$owner[0]['lifecycle']);
            if (!$access->allows($workspaceId,$eventId)) throw new \RuntimeException('Inconsistent owner snapshot');
            $settings=$this->rows('SELECT guest_target AS guestTarget,share_wishes AS shareWishes,version FROM organizer_settings WHERE workspace_id=? AND event_id=? LIMIT 1',$scope);
            // An absent settings row is not a persisted row at version zero.
            $settingsState=['guestTarget'=>null,'shareWishes'=>false,'version'=>0];
            if ($settings!==[]) {
                $row=$settings[0];
                if (!array_key_exists('guestTarget',$row) || !isset($row['shareWishes'],$row['version'])) throw new \RuntimeException('Incomplete settings row');
                $share=self::number($row['shareWishes']); $version=self::number($row['version']);
                if ($share>1 || $version<1) throw new \RuntimeException('Invalid stored settings');
                $target=$row['guestTarget']===null?null:self::number($row['guestTarget']);
                OrganizerSettings::projection(['guestTarget'=>$target,'shareWishes'=>$share===1],$version);
                $settingsState=['guestTarget'=>$target,'shareWishes'=>$share===1,'version'=>$version];
            }
            $prefix='SELECT LOWER(HEX(workspace_id)) AS workspaceId,LOWER(HEX(event_id)) AS eventId,LOWER(HEX(id)) AS id,';
            $suffix=' WHERE workspace_id=? AND event_id=? ORDER BY id LIMIT ';
            $invitations=$this->bounded($prefix.'capacity,confirmed,status,version FROM organizer_invitations'.$suffix.'5001',$scope,5000);
            $schedule=$this->bounded($prefix."title,DATE_FORMAT(starts_at,'%Y-%m-%dT%H:%i:%sZ') AS `start`,DATE_FORMAT(ends_at,'%Y-%m-%dT%H:%i:%sZ') AS `end`,visibility,version FROM organizer_schedule".$suffix.'501',$scope,500);
            $wishlist=$this->bounded($prefix.'title,description,quantity,priority,status,visibility,link,version FROM organizer_wishlist'.$suffix.'501',$scope,500);
            $inbox=$this->bounded($prefix.'kind,body,moderation,is_read AS `read`,archived,created_at AS createdAt,version FROM organizer_inbox'.$suffix.'1001',$scope,1000);
            foreach ($invitations as &$row) { $row['capacity']=self::number($row['capacity']); $row['confirmed']=self::number($row['confirmed']); $row['version']=self::number($row['version']); } unset($row);
            foreach ($schedule as &$row) { $row['version']=self::number($row['version']); } unset($row);
            foreach ($wishlist as &$row) { $row['quantity']=self::number($row['quantity']); $row['priority']=self::number($row['priority']); $row['version']=self::number($row['version']); } unset($row);
            foreach ($inbox as &$row) {
                $row['createdAt']=self::number($row['createdAt']); $row['version']=self::number($row['version']);
                foreach (['read','archived'] as $key) {
                    $value=self::number($row[$key]);
                    if ($value>1) throw new \RuntimeException('Invalid boolean from database');
                    $row[$key]=$value===1;
                }
            } unset($row);
            foreach ([$invitations,$schedule,$wishlist,$inbox] as $rows) {
                foreach ($rows as $row) {
                    if (($row['workspaceId']??null)!==$workspaceId || ($row['eventId']??null)!==$eventId) {
                        throw new \RuntimeException('Inconsistent row scope');
                    }
                }
            }
            $snapshot=['workspaceId'=>$workspaceId,'eventId'=>$eventId,'guestTarget'=>$settingsState['guestTarget'],'settings'=>$settingsState,
                'invitations'=>$invitations,'schedule'=>$schedule,'wishlist'=>$wishlist,'inbox'=>$inbox];
            if ($this->mailSuppression) {
                $mail=$this->rows("SELECT COALESCE(b.blocked,0) AS blocked FROM users u LEFT JOIN organizer_mail_suppression b ON b.email_digest=UNHEX(SHA2(LOWER(CONVERT(u.email_key USING ascii)),256)) WHERE u.id=? AND u.state='ACTIVE' AND u.email_verified_at IS NOT NULL LIMIT 1",[hex2bin($owner[0]['ownerId'])]);
                if (count($mail)!==1||!in_array($mail[0]['blocked']??null,[0,1,'0','1'],true)) throw new \RuntimeException('Invalid mail suppression snapshot');
                $snapshot['mailSuppressed']=(int)$mail[0]['blocked']===1;
            }
            if ($this->rememberHistory) {
                // Fetch only the current owner's records. The dashboard validates scope and minimizes projection.
                $snapshot['rememberHistory']=$this->rows("SELECT LOWER(HEX(o.workspace_id)) AS workspaceId,LOWER(HEX(o.event_id)) AS eventId,LOWER(HEX(o.recipient_id)) AS recipientId,LOWER(HEX(o.occurrence_id)) AS occurrenceId,LOWER(HEX(o.rule_id)) AS ruleId,o.ordinal,o.rule_version AS ruleVersion,DATE_FORMAT(o.planned_at,'%Y-%m-%d %H:%i:%s.%f') AS plannedAt,r.rule_json AS ruleJson,d.state AS deliveryState,d.attempts FROM organizer_remember_occurrences o JOIN organizer_remember_rule_revisions r ON r.workspace_id=o.workspace_id AND r.event_id=o.event_id AND r.rule_id=o.rule_id AND r.version=o.rule_version LEFT JOIN organizer_remember_delivery d ON d.occurrence_id=o.occurrence_id WHERE o.workspace_id=? AND o.event_id=? AND o.recipient_id=? ORDER BY o.planned_at DESC,o.occurrence_id DESC LIMIT 101",[...$scope,OwnerEvents::id($owner[0]['ownerId'])]);
            }
            if ($this->rememberConsent) $snapshot['rememberConsent']=(new PdoRememberConsent($this->pdo))->snapshot($workspaceId,$eventId,$owner[0]['ownerId']);
            if ($this->rememberRules) $snapshot['rememberRules']=(new PdoRememberRules($this->pdo,$this->eventTiming))->snapshot($workspaceId,$eventId);
            if ($this->eventTiming) {
                $snapshot['eventTiming']=(new PdoEventTiming($this->pdo))->snapshot($workspaceId,$eventId);
                $snapshot['eventTitle']=$owner[0]['title'];
            }
            if ($this->moneyGoals) $snapshot['moneyGoals']=(new PdoOrganizerMoneyGoals($this->pdo))->snapshot($workspaceId,$eventId);
            if ($this->notifications) $snapshot['notifications']=(new PdoOrganizerNotificationConsent($this->pdo))->snapshot($workspaceId,$eventId,$owner[0]['ownerId']);
            if (!$this->pdo->commit()) throw new \RuntimeException('Read completion unconfirmed');
            return ['access'=>$access,'snapshot'=>$snapshot];
        } catch (\Throwable) {
            try { if ($this->pdo->inTransaction()) $this->pdo->rollBack(); } catch (\Throwable) {}
            // Never leak SQL, private rows or connection metadata. Discard the connection on failure.
            throw new \RuntimeException('Organizer snapshot unavailable');
        }
    }

    private function rows(string $sql,#[\SensitiveParameter] array $params): array
    {
        $stmt=$this->pdo->prepare($sql);
        if (!$stmt->execute($params)) throw new \RuntimeException('Read failed');
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    /** Explicitly fail instead of returning silently truncated counts. */
    private function bounded(string $sql,#[\SensitiveParameter] array $params,int $max): array
    {
        $rows=$this->rows($sql,$params);
        if (count($rows)>$max) throw new \RuntimeException('Snapshot exceeds read limit');
        return $rows;
    }

    private static function number(mixed $value): int
    {
        if (is_int($value) && $value>=0) return $value;
        if (is_string($value) && preg_match('/\A(?:0|[1-9][0-9]{0,17})\z/D',$value)) return (int)$value;
        throw new \RuntimeException('Invalid integer from database');
    }
}
