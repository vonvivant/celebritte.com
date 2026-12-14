<?php
declare(strict_types=1);
namespace Celebritte\Event;

/** Draft 018: private append-only event timing. Never changes a published revision. */
final class PdoEventTiming
{
    public function __construct(private readonly \PDO $pdo)
    {
        if ($pdo->getAttribute(\PDO::ATTR_DRIVER_NAME)!=='mysql' || $pdo->getAttribute(\PDO::ATTR_ERRMODE)!==\PDO::ERRMODE_EXCEPTION
            || $pdo->getAttribute(\PDO::ATTR_EMULATE_PREPARES) || $pdo->getAttribute(\PDO::ATTR_PERSISTENT)) throw new \RuntimeException('Dedicated native MySQL PDO connection required');
    }
    /** Called only after owner authorization in the same read-only snapshot. */
    public function snapshot(string $workspace,string $event): array
    {
        $scope=self::scope($workspace,$event);
        if (!$this->pdo->inTransaction()) throw new \LogicException('Owner snapshot required');
        $row=$this->statement("SELECT version,DATE_FORMAT(starts_at,'%Y-%m-%dT%H:%i:%sZ') AS `start`,DATE_FORMAT(ends_at,'%Y-%m-%dT%H:%i:%sZ') AS `end`,time_zone AS zone FROM organizer_event_timing_revisions WHERE workspace_id=? AND event_id=? ORDER BY version DESC LIMIT 1",$scope)->fetch(\PDO::FETCH_ASSOC);
        if ($row===false) return EventTiming::projection(null,0);
        $version=self::number($row['version']); unset($row['version']);
        if (count($row)!==3||!array_key_exists('start',$row)||!array_key_exists('end',$row)||!array_key_exists('zone',$row)) throw new \RuntimeException('Incomplete timing row');
        if ($row['start']===null&&$row['end']===null&&$row['zone']===null) $row=['start'=>'','end'=>'','zone'=>''];
        return EventTiming::projection($row,$version);
    }
    /** Event lock serializes creators; append both state and audit in a single insert. */
    public function edit(#[\SensitiveParameter] string $digest,string $workspace,string $event,string $id,string $op,int $version,array $fields): string
    {
        $scope=self::scope($workspace,$event); $values=EventTiming::values($fields);
        if (strlen($digest)!==32 || $id!==$event || !in_array($op,['create','update'],true) || $version<0 || $version>EventTiming::MAX_VERSION || ($op==='create'?$version!==0:$version===0)) throw new \InvalidArgumentException('Invalid timing mutation');
        if ($this->pdo->inTransaction()) throw new \LogicException('Independent mutation required');
        try {
            if ((int)$this->pdo->query('SELECT @@autocommit')->fetchColumn()!==1 || !$this->pdo->beginTransaction()) throw new \RuntimeException('Transaction unavailable');
            $owner=$this->statement("SELECT e.owner_user_id FROM events e JOIN users u ON u.id=e.owner_user_id JOIN memberships m ON m.workspace_id=e.workspace_id AND m.user_id=u.id JOIN sessions s ON s.user_id=u.id WHERE e.workspace_id=? AND e.id=? AND s.token_digest=? AND s.revoked_at IS NULL AND s.expires_at>UTC_TIMESTAMP(6) AND u.state='ACTIVE' AND u.email_verified_at IS NOT NULL AND m.state='ACTIVE' AND m.role='OWNER' AND e.lifecycle IN ('DRAFT','PUBLISHED','UNPUBLISHED') FOR UPDATE",[...$scope,$digest])->fetchColumn();
            if ($owner===false) return $this->finish('DENIED');
            if (!is_string($owner) || strlen($owner)!==16) throw new \RuntimeException('Invalid owner');
            $old=$this->statement('SELECT version FROM organizer_event_timing_revisions WHERE workspace_id=? AND event_id=? ORDER BY version DESC LIMIT 1 FOR UPDATE',$scope)->fetch(\PDO::FETCH_ASSOC);
            $current=$old===false?0:self::number($old['version']);
            if ($old!==false && ($current<1 || $current>EventTiming::MAX_VERSION)) throw new \RuntimeException('Invalid stored revision');
            if ($current!==$version) return $this->finish('CONFLICT');
            if ($current===EventTiming::MAX_VERSION||($current===EventTiming::MAX_VERSION-1&&$values[0]!==null)) return $this->finish('LIMIT');
            // A clear is a tombstone revision, so stale clients cannot resurrect an older date.
            [$start,$end,$zone]=$values;
            $sqlDate=static fn(?string $v):?string=>$v===null?null:str_replace(['T','Z'],[' ',''],$v);
            $changed=$this->statement('INSERT INTO organizer_event_timing_revisions (workspace_id,event_id,version,actor_id,starts_at,ends_at,time_zone,created_at) VALUES (?,?,?,?,?,?,?,UTC_TIMESTAMP(6))',[...$scope,$current+1,$owner,$sqlDate($start),$sqlDate($end),$zone]);
            if ($changed->rowCount()!==1) throw new \RuntimeException('Timing revision not confirmed');
            return $this->finish($current===0?'CREATED':'UPDATED');
        } catch (\Throwable) {
            try { if ($this->pdo->inTransaction()) $this->pdo->rollBack(); } catch (\Throwable) {}
            throw new \RuntimeException('Timing revision not confirmed; reload before retry');
        }
    }
    private static function scope(string $workspace,string $event): array
    {
        foreach ([$workspace,$event] as $id) if (!preg_match('/\A[0-9a-f]{32}\z/D',$id)) throw new \InvalidArgumentException('Invalid timing scope');
        return [hex2bin($workspace),hex2bin($event)];
    }
    private static function number(mixed $value): int
    {
        if ((!is_int($value) && !is_string($value)) || !preg_match('/\A(?:0|[1-9][0-9]{0,12})\z/D',(string)$value)) throw new \RuntimeException('Invalid stored timing integer');
        return (int)$value;
    }
    private function statement(string $sql,#[\SensitiveParameter] array $params): \PDOStatement
    {
        $stmt=$this->pdo->prepare($sql);
        if (!$stmt->execute($params)) throw new \RuntimeException('Statement failed');
        return $stmt;
    }
    private function finish(string $result): string
    {
        if (!$this->pdo->commit()) throw new \RuntimeException('Commit not confirmed');
        return $result;
    }
}
