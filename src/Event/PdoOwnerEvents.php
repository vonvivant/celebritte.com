<?php
declare(strict_types=1);
namespace Celebritte\Event;

/** Existing schema 001, owner-only. Archive preserves slugs and associated rows. */
final class PdoOwnerEvents implements OwnerEventBackend
{
    public function __construct(private readonly \PDO $pdo)
    {
        if ($pdo->getAttribute(\PDO::ATTR_DRIVER_NAME)!=='mysql' || $pdo->getAttribute(\PDO::ATTR_ERRMODE)!==\PDO::ERRMODE_EXCEPTION || $pdo->getAttribute(\PDO::ATTR_EMULATE_PREPARES) || $pdo->getAttribute(\PDO::ATTR_PERSISTENT)) throw new \RuntimeException('Dedicated native MySQL PDO connection required');
    }
    public function listEvents(#[\SensitiveParameter] string $digest,string $workspace): ?array
    {
        $w=OwnerEvents::id($workspace); $this->independent($digest);
        try {
            if ($this->pdo->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ, READ ONLY')===false || !$this->pdo->beginTransaction()) throw new \RuntimeException('Snapshot unavailable');
            $owner=$this->owner($digest,$w,false);
            if ($owner===null) return $this->finish(null);
            $rows=$this->statement('SELECT LOWER(HEX(id)) AS id,slug,title,lifecycle,visibility,policy_version AS version FROM events WHERE workspace_id=? AND owner_user_id=? ORDER BY created_at DESC,id DESC LIMIT 501',[$w,$owner])->fetchAll(\PDO::FETCH_ASSOC);
            if (count($rows)>OwnerEvents::LIMIT) throw new \RuntimeException('Event list exceeds limit');
            return $this->finish(array_map(OwnerEvents::project(...),$rows));
        } catch (\Throwable) { $this->fail(); }
    }
    public function createEvent(#[\SensitiveParameter] string $digest,string $workspace,string $slug,string $title): array
    {
        $w=OwnerEvents::id($workspace); OwnerEvents::values(['slug'=>$slug,'title'=>$title]); $this->independent($digest);
        try {
            if (!$this->pdo->beginTransaction()) throw new \RuntimeException('Transaction unavailable');
            // Lock workspace with membership/user/session; all supported creators obey this order.
            $owner=$this->owner($digest,$w,true);
            if ($owner===null) return $this->finish(['result'=>'DENIED']);
            $count=$this->statement('SELECT COUNT(*) FROM events WHERE workspace_id=?',[$w])->fetchColumn();
            if ((!is_int($count) && !is_string($count)) || !preg_match('/\A(?:0|[1-9][0-9]{0,9})\z/D',(string)$count)) throw new \RuntimeException('Invalid event count');
            if ((int)$count>=OwnerEvents::LIMIT) return $this->finish(['result'=>'LIMIT']);
            $taken=$this->statement('SELECT 1 FROM events WHERE workspace_id=? AND slug=? LIMIT 1',[$w,$slug])->fetchColumn();
            if ($taken!==false) return $this->finish(['result'=>'CONFLICT']);
            $id=random_bytes(16);
            $insert=$this->statement("INSERT INTO events (id,workspace_id,owner_user_id,slug,title,lifecycle,visibility,index_opt_in,policy_version,created_at) VALUES (?,?,?,?,?,'DRAFT','PRIVATE',0,1,UTC_TIMESTAMP(6))",[$id,$w,$owner,$slug,$title]);
            if ($insert->rowCount()!==1) throw new \RuntimeException('Creation unconfirmed');
            return $this->finish(['result'=>'CREATED','id'=>bin2hex($id),'version'=>'1']);
        } catch (\Throwable) { $this->fail(); }
    }
    public function editDraft(#[\SensitiveParameter] string $digest,string $workspace,string $event,string $op,int $version,array $fields): string
    {
        $w=OwnerEvents::id($workspace); $e=OwnerEvents::id($event);
        if (!in_array($op,['update','archive','restore'],true) || $version<1 || $version>=OwnerEvents::MAX_VERSION || ($op!=='update' && $fields!==[])) throw new \InvalidArgumentException('Invalid draft mutation');
        if ($op==='update') [$slug,$title]=OwnerEvents::values($fields);
        $this->independent($digest);
        try {
            if (!$this->pdo->beginTransaction()) throw new \RuntimeException('Transaction unavailable');
            $owner=$this->owner($digest,$w,true);
            if ($owner===null) return $this->finish('DENIED');
            // Only fixed, internal enum literals are interpolated. Restoring never publishes or grants rights.
            $expected=$op==='restore'?'ARCHIVED':'DRAFT';
            $row=$this->statement("SELECT policy_version AS version FROM events WHERE workspace_id=? AND id=? AND owner_user_id=? AND lifecycle='$expected' AND visibility='PRIVATE' AND index_opt_in=0 FOR UPDATE",[$w,$e,$owner])->fetchColumn();
            if ($row===false) return $this->finish('DENIED');
            if (OwnerEvents::version($row)!==$version) return $this->finish('CONFLICT');
            if ($op==='update') {
                $taken=$this->statement('SELECT 1 FROM events WHERE workspace_id=? AND slug=? AND id<>? LIMIT 1',[$w,$slug,$e])->fetchColumn();
                if ($taken!==false) return $this->finish('CONFLICT');
                $changed=$this->statement("UPDATE events SET slug=?,title=?,policy_version=policy_version+1 WHERE workspace_id=? AND id=? AND owner_user_id=? AND lifecycle='DRAFT' AND visibility='PRIVATE' AND index_opt_in=0 AND policy_version=?",[$slug,$title,$w,$e,$owner,$version]);
            } else {
                $next=$op==='restore'?'DRAFT':'ARCHIVED';
                $changed=$this->statement("UPDATE events SET lifecycle='$next',policy_version=policy_version+1 WHERE workspace_id=? AND id=? AND owner_user_id=? AND lifecycle='$expected' AND visibility='PRIVATE' AND index_opt_in=0 AND policy_version=?",[$w,$e,$owner,$version]);
            }
            if ($changed->rowCount()!==1) throw new \RuntimeException('Mutation unconfirmed');
            return $this->finish(match($op){'update'=>'UPDATED','archive'=>'ARCHIVED','restore'=>'RESTORED'});
        } catch (\Throwable) { $this->fail(); }
    }
    private function owner(#[\SensitiveParameter] string $digest,string $w,bool $lock): ?string
    {
        $row=$this->statement("SELECT u.id FROM workspaces w JOIN memberships m ON m.workspace_id=w.id JOIN users u ON u.id=m.user_id JOIN sessions s ON s.user_id=u.id WHERE w.id=? AND s.token_digest=? AND s.revoked_at IS NULL AND s.expires_at>UTC_TIMESTAMP(6) AND u.state='ACTIVE' AND u.email_verified_at IS NOT NULL AND m.state='ACTIVE' AND m.role='OWNER' LIMIT 1".($lock?' FOR UPDATE':''),[$w,$digest])->fetchColumn();
        if ($row===false) return null;
        if (!is_string($row) || strlen($row)!==16) throw new \RuntimeException('Invalid owner identifier');
        return $row;
    }
    private function independent(#[\SensitiveParameter] string $digest): void
    {
        if (strlen($digest)!==32) throw new \InvalidArgumentException('Invalid session digest');
        if ($this->pdo->inTransaction()) throw new \LogicException('Independent event transaction required');
        try { if ((int)$this->pdo->query('SELECT @@autocommit')->fetchColumn()!==1) throw new \RuntimeException('Autocommit required'); }
        catch (\Throwable) { throw new \RuntimeException('Event connection unavailable'); }
    }
    private function statement(string $sql,#[\SensitiveParameter] array $params): \PDOStatement
    {
        $stmt=$this->pdo->prepare($sql);
        if (!$stmt->execute($params)) throw new \RuntimeException('Statement failed');
        return $stmt;
    }
    private function finish(mixed $value): mixed
    {
        if (!$this->pdo->commit()) throw new \RuntimeException('Commit not confirmed');
        return $value;
    }
    private function fail(): never
    {
        try { if ($this->pdo->inTransaction()) $this->pdo->rollBack(); } catch (\Throwable) {}
        throw new \RuntimeException('Event operation not confirmed; reload before retry');
    }
}
