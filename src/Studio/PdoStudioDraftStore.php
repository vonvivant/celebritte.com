<?php
declare(strict_types=1);
namespace Celebritte\Studio;

use Celebritte\Billing\PriceQuote;

interface StudioRevisionBackend
{
    public function history(string $digest,string $workspace,string $event): ?array;
    public function restore(string $digest,string $workspace,string $event,int $version,string $revision): array;
}

/** Private owner revision store; draft CAS is independent of the published revision and policy version. */
final class PdoStudioDraftStore implements StudioRevisionBackend
{
    public const MAX_VERSION=999999999999999999;
    public const MAX_REVISIONS=100;
    public const MAX_EVENT_BYTES=67108864;
    public function __construct(private readonly \PDO $pdo,private readonly StudioProjectValidator $validator)
    {
        if ($pdo->getAttribute(\PDO::ATTR_DRIVER_NAME)!=='mysql' || $pdo->getAttribute(\PDO::ATTR_ERRMODE)!==\PDO::ERRMODE_EXCEPTION || $pdo->getAttribute(\PDO::ATTR_EMULATE_PREPARES) || $pdo->getAttribute(\PDO::ATTR_PERSISTENT)) throw new \RuntimeException('Dedicated native MySQL PDO required');
    }

    /** Caller must apply request limits/quota before validation. No raw input is ever stored. */
    public function save(#[\SensitiveParameter] string $digest,string $workspace,string $event,int $version,#[\SensitiveParameter] string $project): array
    {
        [$w,$e]=$this->scope($digest,$workspace,$event);
        if ($version<0 || $version>=self::MAX_VERSION) throw new \InvalidArgumentException('Invalid draft version');
        $canonical=$this->validator->validate($project,true);$hash=hash('sha256',$canonical,true);
        try {
            $this->begin(false);$owner=$this->owner($digest,$w,$e,true);
            if ($owner===null) return $this->finish(['result'=>'DENIED']);
            $prior=$this->q('SELECT LOWER(HEX(d.revision_id)) AS revision_id,d.version,r.payload_hash FROM event_drafts d JOIN event_revisions r ON r.workspace_id=d.workspace_id AND r.event_id=d.event_id AND r.id=d.revision_id WHERE d.workspace_id=? AND d.event_id=? FOR UPDATE',[$w,$e])->fetch(\PDO::FETCH_ASSOC);
            if ($prior===false) {if ($version!==0) return $this->finish(['result'=>'CONFLICT']);}
            else {
                if ($this->version($prior['version'])!==$version) return $this->finish(['result'=>'CONFLICT']);
                PriceQuote::identifier($prior['revision_id']);
                if (!is_string($prior['payload_hash']) || strlen($prior['payload_hash'])!==32) throw new \RuntimeException('Invalid draft hash');
                if (hash_equals($prior['payload_hash'],$hash)) return $this->finish(['result'=>'UNCHANGED','version'=>(string)$version,'revisionId'=>$prior['revision_id']]);
            }
            // All revision writers hold this event lock; quota is checked before any immutable insert.
            $usage=$this->q('SELECT COUNT(*) AS revisions,COALESCE(SUM(OCTET_LENGTH(payload_json)),0) AS bytes FROM event_revisions WHERE workspace_id=? AND event_id=?',[$w,$e])->fetch(\PDO::FETCH_ASSOC);
            if (!is_array($usage)) throw new \RuntimeException('Revision usage unavailable');
            if (self::number($usage['revisions'])>=self::MAX_REVISIONS || self::number($usage['bytes'])>self::MAX_EVENT_BYTES-strlen($canonical)) return $this->finish(['result'=>'LIMIT']);
            $now=self::number($this->pdo->query('SELECT UNIX_TIMESTAMP()')->fetchColumn());if ($now<1 || $now>253402300799) throw new \RuntimeException('Invalid draft clock');
            $id=random_bytes(16);$this->one('INSERT INTO event_revisions (id,workspace_id,event_id,author_user_id,schema_version,payload_json,payload_hash,created_at) VALUES (?,?,?,?,1,?,?,?)',[$id,$w,$e,$owner,$canonical,$hash,$now]);
            if ($prior===false) $this->one('INSERT INTO event_drafts (workspace_id,event_id,revision_id,version,updated_at) VALUES (?,?,?,1,?)',[$w,$e,$id,$now]);
            else $this->one('UPDATE event_drafts SET revision_id=?,version=version+1,updated_at=? WHERE workspace_id=? AND event_id=? AND version=?',[$id,$now,$w,$e,$version]);
            return $this->finish(['result'=>'SAVED','version'=>(string)($version+1),'revisionId'=>bin2hex($id)]);
        } catch (\Throwable) { $this->fail(); }
    }

    public function load(#[\SensitiveParameter] string $digest,string $workspace,string $event): ?array
    {
        [$w,$e]=$this->scope($digest,$workspace,$event);
        try {
            $this->begin(true);if ($this->owner($digest,$w,$e,false)===null) return $this->finish(null);
            $row=$this->q('SELECT LOWER(HEX(d.revision_id)) AS revision_id,d.version,r.payload_hash,CASE WHEN OCTET_LENGTH(r.payload_json)<=2097152 THEN r.payload_json ELSE NULL END AS payload_json FROM event_drafts d JOIN event_revisions r ON r.workspace_id=d.workspace_id AND r.event_id=d.event_id AND r.id=d.revision_id WHERE d.workspace_id=? AND d.event_id=?',[$w,$e])->fetch(\PDO::FETCH_ASSOC);
            if ($row===false) return $this->finish(['version'=>'0','revisionId'=>null,'project'=>null]);
            PriceQuote::identifier($row['revision_id']);$version=$this->version($row['version']);$json=$row['payload_json'];
            if (!is_string($json) || !is_string($row['payload_hash']) || !hash_equals($row['payload_hash'],hash('sha256',$json,true)) || $this->validator->validate($json)!==$json) throw new \RuntimeException('Invalid stored draft');
            return $this->finish(['version'=>(string)$version,'revisionId'=>$row['revision_id'],'project'=>$json]);
        } catch (\Throwable) { $this->fail(); }
    }
    /** Bounded metadata only. Read both pointers and revisions under the same authorized snapshot. */
    public function history(#[\SensitiveParameter] string $digest,string $workspace,string $event): ?array
    {
        [$w,$e]=$this->scope($digest,$workspace,$event);
        try {
            $this->begin(true);
            if ($this->owner($digest,$w,$e,false)===null) return $this->finish(null);
            $draft=$this->q('SELECT LOWER(HEX(revision_id)) AS revision_id,version FROM event_drafts WHERE workspace_id=? AND event_id=?',[$w,$e])->fetch(\PDO::FETCH_ASSOC);
            $version=$draft===false?'0':(string)$this->version($draft['version']);
            $current=$draft===false?null:$draft['revision_id'];if ($current!==null) PriceQuote::identifier($current);
            $published=$this->q('SELECT LOWER(HEX(revision_id)) FROM event_publications WHERE workspace_id=? AND event_id=?',[$w,$e])->fetchColumn();
            if ($published!==false) PriceQuote::identifier($published);
            $rows=$this->q('SELECT LOWER(HEX(id)) AS id,created_at,OCTET_LENGTH(payload_json) AS bytes FROM event_revisions WHERE workspace_id=? AND event_id=? ORDER BY created_at DESC,id DESC LIMIT 101',[$w,$e])->fetchAll(\PDO::FETCH_ASSOC);
            if (count($rows)>self::MAX_REVISIONS) throw new \RuntimeException('Revision history limit exceeded');
            $items=[];$seen=[];
            foreach ($rows as $row) {
                PriceQuote::identifier($row['id']);$time=self::number($row['created_at']);$bytes=self::number($row['bytes']);
                if (isset($seen[$row['id']])||$time<1||$time>253402300799||$bytes<2||$bytes>StudioProjectValidator::MAX_BYTES) throw new \RuntimeException('Invalid revision metadata');
                $seen[$row['id']]=true;
                $items[]=['id'=>$row['id'],'createdAt'=>$time,'bytes'=>$bytes,'current'=>$row['id']===$current,'published'=>$row['id']===$published];
            }
            if (($current!==null&&!isset($seen[$current]))||($published!==false&&!isset($seen[$published]))) throw new \RuntimeException('Invalid revision pointer');
            return $this->finish(['version'=>$version,'revisionId'=>$current,'revisions'=>$items]);
        } catch (\Throwable) { $this->fail(); }
    }

    /** Restore an immutable existing revision to the private draft pointer; never alter publication or rights. */
    public function restore(#[\SensitiveParameter] string $digest,string $workspace,string $event,int $version,string $revision): array
    {
        [$w,$e]=$this->scope($digest,$workspace,$event);PriceQuote::identifier($revision);
        if ($version<1||$version>=self::MAX_VERSION) throw new \InvalidArgumentException('Invalid draft version');
        try {
            $this->begin(false);
            if ($this->owner($digest,$w,$e,true)===null) return $this->finish(['result'=>'DENIED']);
            $draft=$this->q('SELECT LOWER(HEX(revision_id)) AS revision_id,version FROM event_drafts WHERE workspace_id=? AND event_id=? FOR UPDATE',[$w,$e])->fetch(\PDO::FETCH_ASSOC);
            if ($draft===false||$this->version($draft['version'])!==$version) return $this->finish(['result'=>'CONFLICT']);
            PriceQuote::identifier($draft['revision_id']);
            $row=$this->q('SELECT payload_hash,CASE WHEN OCTET_LENGTH(payload_json)<=2097152 THEN payload_json ELSE NULL END AS payload_json FROM event_revisions WHERE workspace_id=? AND event_id=? AND id=?',[$w,$e,hex2bin($revision)])->fetch(\PDO::FETCH_ASSOC);
            if ($row===false) return $this->finish(['result'=>'DENIED']);
            $json=$row['payload_json'];
            if (!is_string($json)||!is_string($row['payload_hash'])||!hash_equals($row['payload_hash'],hash('sha256',$json,true))||$this->validator->validate($json)!==$json) throw new \RuntimeException('Invalid restore revision');
            if ($draft['revision_id']===$revision) return $this->finish(['result'=>'UNCHANGED','version'=>(string)$version,'revisionId'=>$revision]);
            $now=self::number($this->pdo->query('SELECT UNIX_TIMESTAMP()')->fetchColumn());if ($now<1||$now>253402300799) throw new \RuntimeException('Invalid draft clock');
            $this->one('UPDATE event_drafts SET revision_id=?,version=version+1,updated_at=? WHERE workspace_id=? AND event_id=? AND version=?',[hex2bin($revision),$now,$w,$e,$version]);
            return $this->finish(['result'=>'SAVED','version'=>(string)($version+1),'revisionId'=>$revision]);
        } catch (\Throwable) { $this->fail(); }
    }

    private function scope(#[\SensitiveParameter] string $digest,string $workspace,string $event): array
    {
        PriceQuote::identifier($workspace);PriceQuote::identifier($event);
        if (strlen($digest)!==32) throw new \InvalidArgumentException('Invalid session digest');
        if ($this->pdo->inTransaction()) throw new \LogicException('Independent Studio transaction required');
        return [hex2bin($workspace),hex2bin($event)];
    }
    private function begin(bool $readOnly): void
    {
        if ((int)$this->pdo->query('SELECT @@autocommit')->fetchColumn()!==1 || ($readOnly && $this->pdo->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ, READ ONLY')===false) || !$this->pdo->beginTransaction()) throw new \RuntimeException('Studio transaction unavailable');
    }
    private function owner(#[\SensitiveParameter] string $digest,string $w,string $e,bool $lock): ?string
    {
        $id=$this->q("SELECT u.id FROM events e JOIN memberships m ON m.workspace_id=e.workspace_id AND m.user_id=e.owner_user_id JOIN users u ON u.id=m.user_id JOIN sessions s ON s.user_id=u.id WHERE e.workspace_id=? AND e.id=? AND s.token_digest=? AND e.lifecycle IN ('DRAFT','PUBLISHED','UNPUBLISHED') AND m.role='OWNER' AND m.state='ACTIVE' AND u.state='ACTIVE' AND u.email_verified_at IS NOT NULL AND s.revoked_at IS NULL AND s.expires_at>UTC_TIMESTAMP(6)".($lock?' FOR UPDATE':''),[$w,$e,$digest])->fetchColumn();
        if ($id===false) return null;if (!is_string($id) || strlen($id)!==16) throw new \RuntimeException('Invalid Studio owner');return $id;
    }
    private function version(mixed $v): int
    { if ((!is_int($v)&&!is_string($v)) || !preg_match('/\A[1-9][0-9]{0,17}\z/D',(string)$v)) throw new \RuntimeException('Invalid stored draft version');return (int)$v; }
    private static function number(mixed $v): int
    { if ((!is_int($v)&&!is_string($v)) || !preg_match('/\A(?:0|[1-9][0-9]{0,12})\z/D',(string)$v)) throw new \RuntimeException('Invalid draft number');return (int)$v; }
    private function q(string $sql,#[\SensitiveParameter] array $params): \PDOStatement
    { $s=$this->pdo->prepare($sql);if (!$s->execute($params)) throw new \RuntimeException('Studio query unconfirmed');return $s; }
    private function one(string $sql,#[\SensitiveParameter] array $params): void
    { if ($this->q($sql,$params)->rowCount()!==1) throw new \RuntimeException('Studio write unconfirmed'); }
    private function finish(?array $result): ?array
    { if (!$this->pdo->commit()) throw new \RuntimeException('Commit unconfirmed');return $result; }
    private function fail(): never
    {
        try {if ($this->pdo->inTransaction()) $this->pdo->rollBack();} catch (\Throwable) {}
        throw new \RuntimeException('Studio operation not confirmed; reload before retry');
    }
}
