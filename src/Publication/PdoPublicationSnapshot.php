<?php
declare(strict_types=1);
namespace Celebritte\Publication;

use Celebritte\Billing\{PriceQuote,PdoPublicationEntitlements};

/** Read-only snapshot for policy evaluation; this class does not expose content or authorize an HTTP request. */
final class PdoPublicationSnapshot
{
    private readonly PdoPublicationEntitlements $rights;
    public function __construct(private readonly \PDO $pdo,string $merchant,string $environment,private readonly bool $indexPolicyAllows=false)
    { $this->rights=new PdoPublicationEntitlements($pdo,$merchant,$environment); }

    /** No payload or metadata is read here. Renderers must authorize and read content in the same transaction. */
    public function read(string $workspace,string $event): ?array
    {
        PriceQuote::identifier($workspace);PriceQuote::identifier($event);
        if ($this->pdo->inTransaction()) throw new \LogicException('Independent publication snapshot required');
        try {
            if ((int)$this->pdo->query('SELECT @@autocommit')->fetchColumn()!==1 || $this->pdo->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ, READ ONLY')===false || !$this->pdo->beginTransaction()) throw new \RuntimeException('Publication snapshot unavailable');
            $snapshot=$this->withinTransaction($workspace,$event);
            if (!$this->pdo->commit()) throw new \RuntimeException('Commit unconfirmed');
            return $snapshot;
        } catch (\Throwable) {
            try {if ($this->pdo->inTransaction()) $this->pdo->rollBack();} catch (\Throwable) {}
            throw new \RuntimeException('Publication snapshot unavailable');
        }
    }

    /** Real DB clock per statement, not the transaction's initial authorization instant. */
    public function clock():int
    {
        if (!$this->pdo->inTransaction()) throw new \LogicException('Publication clock requires caller transaction');
        $now=$this->pdo->query('SELECT UNIX_TIMESTAMP()')->fetchColumn();
        if ((!is_int($now)&&!is_string($now))||!preg_match('/\A[1-9][0-9]{0,11}\z/D',(string)$now)||(int)$now>253402300799) throw new \RuntimeException('Invalid database clock');
        return (int)$now;
    }

    /** Recheck elapsed-time expiry after constructing a response, still in the original coherent snapshot. */
    public function stillReadable(array $snapshot,?GuestGrant $grant=null):bool
    {
        $now=$this->clock();
        if ($now<$snapshot['asOf']) throw new \RuntimeException('Publication clock moved backwards');
        return $snapshot['activeUntil']!==null&&$snapshot['activeUntil']>$now
            &&Policy::guestMayRead($snapshot['event'],new \DateTimeImmutable('@'.$now),$grant);
    }

    /** Use only inside a caller-owned coherent snapshot or after an event lock with no older read view. */
    public function withinTransaction(string $workspace,string $event): ?array
    {
        PriceQuote::identifier($workspace);PriceQuote::identifier($event);
        if (!$this->pdo->inTransaction()) throw new \LogicException('Publication read requires caller transaction');
        $s=$this->pdo->prepare("SELECT e.lifecycle,e.visibility,e.index_opt_in,e.policy_version,LOWER(HEX(r.id)) AS revision_id FROM events e JOIN memberships m ON m.workspace_id=e.workspace_id AND m.user_id=e.owner_user_id JOIN users u ON u.id=m.user_id LEFT JOIN event_publications p ON p.workspace_id=e.workspace_id AND p.event_id=e.id LEFT JOIN event_revisions r ON r.workspace_id=p.workspace_id AND r.event_id=p.event_id AND r.id=p.revision_id WHERE e.workspace_id=? AND e.id=? AND m.role='OWNER' AND m.state='ACTIVE' AND u.state='ACTIVE' AND u.email_verified_at IS NOT NULL");
        if (!$s->execute([hex2bin($workspace),hex2bin($event)])) throw new \RuntimeException('Publication query unavailable');
        $row=$s->fetch(\PDO::FETCH_ASSOC);if ($row===false) return null;
        $now=$this->clock();$version=$row['policy_version'];
        if ((!is_int($version)&&!is_string($version)) || !preg_match('/\A[1-9][0-9]{0,17}\z/D',(string)$version) || !in_array($row['index_opt_in'],[0,1,'0','1'],true)) throw new \RuntimeException('Invalid event policy snapshot');
        $revision=$row['revision_id'];if ($revision!==null) PriceQuote::identifier($revision);
        $lifecycle=Lifecycle::from($row['lifecycle']);$visibility=Visibility::from($row['visibility']);
        $until=$this->rights->activeUntil($workspace,$event,$now);
        $state=new EventState($event,$lifecycle,$visibility,$until!==null,$revision!==null,(int)$row['index_opt_in']===1,$this->indexPolicyAllows,(int)$version);
        return ['event'=>$state,'revisionId'=>$revision,'activeUntil'=>$until,'asOf'=>$now];
    }
}
