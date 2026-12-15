<?php
declare(strict_types=1);
namespace Celebritte\Event;

/** Draft 019, append-only private planning rules. NULL payload is an irreversible tombstone for that ID. */
final class PdoRememberRules
{
    public function __construct(private readonly \PDO $pdo,private readonly bool $eventTiming=false)
    {
        if ($pdo->getAttribute(\PDO::ATTR_DRIVER_NAME)!=='mysql'||$pdo->getAttribute(\PDO::ATTR_ERRMODE)!==\PDO::ERRMODE_EXCEPTION||$pdo->getAttribute(\PDO::ATTR_EMULATE_PREPARES)||$pdo->getAttribute(\PDO::ATTR_PERSISTENT)) throw new \RuntimeException('Dedicated native MySQL PDO required');
    }
    /** Only within the already authorized owner snapshot; never a public reader. */
    public function snapshot(string $workspace,string $event):array
    {
        $scope=self::scope($workspace,$event);
        if (!$this->pdo->inTransaction()) throw new \LogicException('Owner snapshot required');
        $rows=$this->stmt('SELECT LOWER(HEX(r.rule_id)) AS id,r.version,r.rule_json FROM organizer_remember_rule_revisions r JOIN (SELECT rule_id,MAX(version) AS version FROM organizer_remember_rule_revisions WHERE workspace_id=? AND event_id=? GROUP BY rule_id) latest ON latest.rule_id=r.rule_id AND latest.version=r.version WHERE r.workspace_id=? AND r.event_id=? ORDER BY r.rule_id LIMIT 101',[...$scope,...$scope])->fetchAll(\PDO::FETCH_ASSOC);
        if (count($rows)>RememberRule::LIMIT) throw new \RuntimeException('Rule limit exceeded');
        $out=[];$seen=[];
        foreach ($rows as $row) {
            $id=$row['id']??null;$v=self::version($row['version']??null);
            if (!is_string($id)||!preg_match('/\A[0-9a-f]{32}\z/D',$id)||isset($seen[$id])||!array_key_exists('rule_json',$row)) throw new \RuntimeException('Invalid stored rule');
            $seen[$id]=true;
            if ($row['rule_json']===null) continue;
            if (!is_string($row['rule_json'])) throw new \RuntimeException('Invalid rule payload');
            $out[]=['id'=>$id,'version'=>(string)$v,'fields'=>RememberRule::decodeForRepair($row['rule_json'])];
        }
        return RememberRule::projection($out);
    }

    public function edit(#[\SensitiveParameter] string $digest,string $workspace,string $event,string $id,string $op,int $version,array $fields):string
    {
        $scope=self::scope($workspace,$event);$key=[...$scope,OwnerEvents::id($id)];
        if (strlen($digest)!==32||!in_array($op,['create','update','delete'],true)||$version<0||$version>RememberRule::MAX_VERSION||($op==='create'?$version!==0:$version===0)||($op==='delete'&&$fields!==[])) throw new \InvalidArgumentException('Invalid rule mutation');
        $payload=$op==='delete'?null:RememberRule::encode($fields);
        if ($this->pdo->inTransaction()) throw new \LogicException('Independent rule mutation required');
        try {
            if ((int)$this->pdo->query('SELECT @@autocommit')->fetchColumn()!==1||!$this->pdo->beginTransaction()) throw new \RuntimeException('Transaction unavailable');
            $owner=$this->stmt("SELECT e.owner_user_id FROM events e JOIN users u ON u.id=e.owner_user_id JOIN memberships m ON m.workspace_id=e.workspace_id AND m.user_id=u.id JOIN sessions s ON s.user_id=u.id WHERE e.workspace_id=? AND e.id=? AND s.token_digest=? AND s.revoked_at IS NULL AND s.expires_at>UTC_TIMESTAMP(6) AND u.state='ACTIVE' AND u.email_verified_at IS NOT NULL AND m.state='ACTIVE' AND m.role='OWNER' AND e.lifecycle IN ('DRAFT','PUBLISHED','UNPUBLISHED') FOR UPDATE",[...$scope,$digest])->fetchColumn();
            if ($owner===false) return $this->finish('DENIED');
            if (!is_string($owner)||strlen($owner)!==16) throw new \RuntimeException('Invalid owner');
            $old=$this->stmt('SELECT version,rule_json FROM organizer_remember_rule_revisions WHERE workspace_id=? AND event_id=? AND rule_id=? ORDER BY version DESC LIMIT 1 FOR UPDATE',$key)->fetch(\PDO::FETCH_ASSOC);
            $current=$old===false?0:self::version($old['version']??null);
            if ($op==='create') {
                if ($old!==false) return $this->finish('CONFLICT');
                $count=$this->stmt('SELECT COUNT(DISTINCT rule_id) FROM organizer_remember_rule_revisions WHERE workspace_id=? AND event_id=?',$scope)->fetchColumn();
                if ((!is_int($count)&&!is_string($count))||!preg_match('/\A(?:0|[1-9][0-9]{0,9})\z/D',(string)$count)) throw new \RuntimeException('Invalid rule count');
                if ((int)$count>=RememberRule::LIMIT) return $this->finish('LIMIT');
            } else {
                if ($old===false||!array_key_exists('rule_json',$old)||$old['rule_json']===null) return $this->finish('DENIED');
                if ($current!==$version) return $this->finish('CONFLICT');
                if ($current>=RememberRule::MAX_VERSION||($op==='update'&&$current===RememberRule::MAX_VERSION-1)) return $this->finish('LIMIT');
                if (!is_string($old['rule_json'])) throw new \RuntimeException('Invalid prior rule');
                RememberRule::decodeForRepair($old['rule_json']);
            }
            if ($payload!==null&&$fields['mode']==='relative') {
                $anchor=$this->anchor($scope,$fields);
                if ($anchor===null) return $this->finish('CONFLICT');
                try {RememberRule::occurrences($fields,$anchor);}
                catch (\InvalidArgumentException) {return $this->finish('CONFLICT');}
            }
            $stmt=$this->stmt('INSERT INTO organizer_remember_rule_revisions (workspace_id,event_id,rule_id,version,actor_id,rule_json,created_at) VALUES (?,?,?,?,?,?,UTC_TIMESTAMP(6))',[...$key,$current+1,$owner,$payload]);
            if ($stmt->rowCount()!==1) throw new \RuntimeException('Rule revision not confirmed');
            return $this->finish(match($op){'create'=>'CREATED','update'=>'UPDATED','delete'=>'DELETED'});
        } catch (\Throwable) {
            try {if ($this->pdo->inTransaction()) $this->pdo->rollBack();}catch(\Throwable){}
            throw new \RuntimeException('Rule mutation not confirmed; reload before retry');
        }
    }

    /** Trusted materializer only; the caller owns an event-locked transaction. */
    public function resolveCurrentAnchor(string $workspace,string $event,array $fields):?string
    {
        if (!$this->pdo->inTransaction()) throw new \LogicException('Event lock required');
        $f=RememberRule::values($fields);
        return $f['mode']==='relative'?$this->anchor(self::scope($workspace,$event),$f):null;
    }

    private function anchor(array $scope,array $f):?string
    {
        if ($f['anchorId']==='event') {
            if (!$this->eventTiming) return null;
            $r=$this->stmt("SELECT DATE_FORMAT(starts_at,'%Y-%m-%dT%H:%i:%sZ') AS \x60start\x60,time_zone AS zone FROM organizer_event_timing_revisions WHERE workspace_id=? AND event_id=? ORDER BY version DESC LIMIT 1 FOR UPDATE",$scope)->fetch(\PDO::FETCH_ASSOC);
            return $r!==false&&($r['zone']??null)===$f['zone']&&is_string($r['start']??null)?$r['start']:null;
        }
        $v=$this->stmt("SELECT DATE_FORMAT(starts_at,'%Y-%m-%dT%H:%i:%sZ') FROM organizer_schedule WHERE workspace_id=? AND event_id=? AND id=? FOR UPDATE",[...$scope,OwnerEvents::id($f['anchorId'])])->fetchColumn();
        return is_string($v)?$v:null;
    }
    private static function scope(string $w,string $e):array {return [OwnerEvents::id($w),OwnerEvents::id($e)];}
    private static function version(mixed $v):int
    {
        if ((!is_int($v)&&!is_string($v))||!preg_match('/\A[1-9][0-9]{0,3}\z/D',(string)$v)||(int)$v>RememberRule::MAX_VERSION) throw new \RuntimeException('Invalid rule version');
        return (int)$v;
    }
    private function stmt(string $sql,#[\SensitiveParameter] array $params):\PDOStatement
    {
        $s=$this->pdo->prepare($sql);if (!$s->execute($params)) throw new \RuntimeException('Statement failed');return $s;
    }
    private function finish(string $v):string {if (!$this->pdo->commit()) throw new \RuntimeException('Commit not confirmed');return $v;}
}
