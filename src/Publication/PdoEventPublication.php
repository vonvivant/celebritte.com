<?php
declare(strict_types=1);
namespace Celebritte\Publication;

use Celebritte\Billing\{PriceQuote,PdoPublicationEntitlements};
use Celebritte\Studio\StudioProjectValidator;

/** Explicit owner-controlled publication transitions. No HTTP exposure or production activation. */
final class PdoEventPublication
{
    private readonly PdoPublicationEntitlements $rights;
    public function __construct(private readonly \PDO $pdo,private readonly StudioProjectValidator $validator,string $merchant,string $environment)
    { $this->rights=new PdoPublicationEntitlements($pdo,$merchant,$environment); }

    public function publish(#[\SensitiveParameter] string $digest,string $workspace,string $event,string $revision,int $draftVersion,int $policyVersion,Visibility $visibility,bool $indexOptIn=false): array
    {
        [$w,$e]=$this->scope($digest,$workspace,$event,$policyVersion);PriceQuote::identifier($revision);Policy::validateVersion($draftVersion);
        if ($indexOptIn && $visibility!==Visibility::Public) throw new \InvalidArgumentException('Indexing requires public visibility');
        try {
            $this->begin();$owner=$this->owner($digest,$w,$e);
            if ($owner===false) return $this->finish(['result'=>'DENIED']);
            if ($this->version($owner['policy_version'])!==$policyVersion) return $this->finish(['result'=>'CONFLICT']);
            if ($policyVersion===Policy::MAX_POLICY_VERSION) return $this->finish(['result'=>'LIMIT']);
            $draft=$this->q('SELECT LOWER(HEX(d.revision_id)) AS revision_id,d.version,r.payload_hash,CASE WHEN OCTET_LENGTH(r.payload_json)<=2097152 THEN r.payload_json ELSE NULL END AS payload_json FROM event_drafts d JOIN event_revisions r ON r.workspace_id=d.workspace_id AND r.event_id=d.event_id AND r.id=d.revision_id WHERE d.workspace_id=? AND d.event_id=? FOR UPDATE',[$w,$e])->fetch(\PDO::FETCH_ASSOC);
            if ($draft===false || $draft['revision_id']!==$revision || $this->version($draft['version'])!==$draftVersion) return $this->finish(['result'=>'CONFLICT']);
            $json=$draft['payload_json'];if (!is_string($json) || !is_string($draft['payload_hash']) || !hash_equals($draft['payload_hash'],hash('sha256',$json,true)) || $this->validator->validate($json)!==$json) throw new \RuntimeException('Invalid publication revision');
            $now=$this->clock();$until=$this->rights->activeUntil($workspace,$event,$now);
            if ($until===null) return $this->finish(['result'=>'RIGHT_REQUIRED']);
            $prior=$this->pointer($w,$e);$r=hex2bin($revision);
            if ($prior===$r && $owner['lifecycle']==='PUBLISHED' && $owner['visibility']===$visibility->value && $this->index($owner['index_opt_in'])===$indexOptIn) return $this->finishLive($digest,$w,$e,$now,$until,['result'=>'UNCHANGED','policyVersion'=>(string)$policyVersion,'revisionId'=>$revision,'activeUntil'=>$until]);
            if ($prior===false) $this->one('INSERT INTO event_publications (workspace_id,event_id,revision_id,published_at) VALUES (?,?,?,?)',[$w,$e,$r,$now]);
            elseif ($prior!==$r) $this->one('UPDATE event_publications SET revision_id=?,published_at=? WHERE workspace_id=? AND event_id=? AND revision_id=?',[$r,$now,$w,$e,$prior]);
            $this->one("UPDATE events SET lifecycle='PUBLISHED',visibility=?,index_opt_in=?,policy_version=policy_version+1 WHERE workspace_id=? AND id=? AND policy_version=?",[$visibility->value,(int)$indexOptIn,$w,$e,$policyVersion]);
            return $this->finishLive($digest,$w,$e,$now,$until,['result'=>'PUBLISHED','policyVersion'=>(string)($policyVersion+1),'revisionId'=>$revision,'activeUntil'=>$until]);
        } catch (\Throwable) { $this->fail(); }
    }

    /** Withdrawal remains available even when the right expired or the version ceiling was reached. */
    public function unpublish(#[\SensitiveParameter] string $digest,string $workspace,string $event,int $policyVersion): array
    {
        [$w,$e]=$this->scope($digest,$workspace,$event,$policyVersion);
        try {
            $this->begin();$owner=$this->owner($digest,$w,$e);
            if ($owner===false) return $this->finish(['result'=>'DENIED']);
            if ($this->version($owner['policy_version'])!==$policyVersion) return $this->finish(['result'=>'CONFLICT']);
            $prior=$this->pointer($w,$e);
            if ($prior===false && $owner['lifecycle']!=='PUBLISHED' && !$this->index($owner['index_opt_in'])) return $this->finish(['result'=>'UNCHANGED','policyVersion'=>(string)$policyVersion]);
            if ($prior!==false) $this->one('DELETE FROM event_publications WHERE workspace_id=? AND event_id=? AND revision_id=?',[$w,$e,$prior]);
            $next=min(Policy::MAX_POLICY_VERSION,$policyVersion+1);
            $s=$this->q("UPDATE events SET lifecycle='UNPUBLISHED',index_opt_in=0,policy_version=? WHERE workspace_id=? AND id=? AND policy_version=?",[$next,$w,$e,$policyVersion]);
            // A ceiling-version row already withdrawn can have no changed fields after pointer removal.
            if ($s->rowCount()!==1 && !($s->rowCount()===0 && $next===$policyVersion && $owner['lifecycle']==='UNPUBLISHED' && !$this->index($owner['index_opt_in']))) throw new \RuntimeException('Withdrawal write unconfirmed');
            return $this->finish(['result'=>'UNPUBLISHED','policyVersion'=>(string)$next]);
        } catch (\Throwable) { $this->fail(); }
    }
    private function scope(#[\SensitiveParameter] string $digest,string $workspace,string $event,int $version): array
    { PriceQuote::identifier($workspace);PriceQuote::identifier($event);Policy::validateVersion($version);if(strlen($digest)!==32)throw new \InvalidArgumentException('Invalid session digest');if($this->pdo->inTransaction())throw new \LogicException('Independent publication transaction required');return [hex2bin($workspace),hex2bin($event)]; }
    private function begin(): void
    { if((int)$this->pdo->query('SELECT @@autocommit')->fetchColumn()!==1 || !$this->pdo->beginTransaction())throw new \RuntimeException('Publication unavailable'); }
    private function owner(#[\SensitiveParameter] string $digest,string $w,string $e): array|false
    { return $this->q("SELECT e.lifecycle,e.visibility,e.index_opt_in,e.policy_version FROM events e JOIN memberships m ON m.workspace_id=e.workspace_id AND m.user_id=e.owner_user_id JOIN users u ON u.id=m.user_id JOIN sessions s ON s.user_id=u.id WHERE e.workspace_id=? AND e.id=? AND s.token_digest=? AND e.lifecycle IN ('DRAFT','PUBLISHED','UNPUBLISHED') AND m.role='OWNER' AND m.state='ACTIVE' AND u.state='ACTIVE' AND u.email_verified_at IS NOT NULL AND s.revoked_at IS NULL AND s.expires_at>UTC_TIMESTAMP(6) FOR UPDATE",[$w,$e,$digest])->fetch(\PDO::FETCH_ASSOC); }
    private function pointer(string $w,string $e): string|false
    { $r=$this->q('SELECT revision_id FROM event_publications WHERE workspace_id=? AND event_id=? FOR UPDATE',[$w,$e])->fetchColumn();if($r!==false && (!is_string($r)||strlen($r)!==16))throw new \RuntimeException('Invalid publication pointer');return $r; }
    private function version(mixed $v): int
    { if((!is_int($v)&&!is_string($v))||!preg_match('/\A[1-9][0-9]{0,17}\z/D',(string)$v))throw new \RuntimeException('Invalid stored version');return (int)$v; }
    private function index(mixed $v): bool
    { if(!in_array($v,[0,1,'0','1'],true))throw new \RuntimeException('Invalid index flag');return (int)$v===1; }
    private function clock(): int
    { $v=$this->pdo->query('SELECT UNIX_TIMESTAMP()')->fetchColumn();if((!is_int($v)&&!is_string($v))||!preg_match('/\A[1-9][0-9]{0,11}\z/D',(string)$v)||(int)$v>253402300799)throw new \RuntimeException('Invalid publication clock');return (int)$v; }
    private function q(string $sql,#[\SensitiveParameter] array $params): \PDOStatement
    { $s=$this->pdo->prepare($sql);if(!$s->execute($params))throw new \RuntimeException('Publication query unconfirmed');return $s; }
    private function one(string $sql,#[\SensitiveParameter] array $params): void
    { if($this->q($sql,$params)->rowCount()!==1)throw new \RuntimeException('Publication write unconfirmed'); }
    /** Event/account locks prevent concurrent policy changes, not elapsed session/right expiry.
     * Recheck authorization after all publication writes; undo pointer and policy together on expiry.
     */
    private function finishLive(#[\SensitiveParameter] string $digest,string $w,string $e,int $initial,int $until,array $value):array
    {
        $owner=$this->owner($digest,$w,$e);
        $now=$this->clock();
        if($now<$initial)throw new \RuntimeException('Publication clock moved backwards');
        if($owner===false||$now>=$until){
            if(!$this->pdo->rollBack())throw new \RuntimeException('Publication rollback unconfirmed');
            return ['result'=>$owner===false?'DENIED':'RIGHT_REQUIRED'];
        }
        return $this->finish($value);
    }
    private function finish(array $value): array
    { if(!$this->pdo->commit())throw new \RuntimeException('Commit unconfirmed');return $value; }
    private function fail(): never
    { try{if($this->pdo->inTransaction())$this->pdo->rollBack();}catch(\Throwable){}throw new \RuntimeException('Publication operation not confirmed; reload before retry'); }
}
