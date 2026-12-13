<?php
declare(strict_types=1);
namespace Celebritte\Publication;

use Celebritte\Billing\PriceQuote;
use Celebritte\Studio\StudioProjectValidator;

/** Read a published render model only after current rights and guest policy in the same snapshot. */
final class PdoPublishedEventReader
{
    private readonly PdoPublicationSnapshot $publication;
    private readonly PdoGuestAccess $guests;
    public function __construct(private readonly \PDO $pdo,private readonly StudioProjectValidator $validator,string $merchant,string $environment,bool $indexPolicyAllows=false)
    {
        $this->publication=new PdoPublicationSnapshot($pdo,$merchant,$environment,$indexPolicyAllows);
        $this->guests=new PdoGuestAccess($pdo,$merchant,$environment);
    }
    /** Null is deliberately indistinguishable for missing/denied resources. No raw editor document is returned. */
    public function read(string $workspace,string $event,#[\SensitiveParameter] ?string $session=null): ?array
    {
        PriceQuote::identifier($workspace);PriceQuote::identifier($event);
        if ($this->pdo->inTransaction()) throw new \LogicException('Independent published read required');
        try {
            if ((int)$this->pdo->query('SELECT @@autocommit')->fetchColumn()!==1 || $this->pdo->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ, READ ONLY')===false || !$this->pdo->beginTransaction()) throw new \RuntimeException('Published read unavailable');
            $s=$this->publication->withinTransaction($workspace,$event);
            if ($s===null || !Policy::isLive($s['event'])) return $this->finish(null);
            $grant=$session!==null && $s['event']->visibility!==Visibility::Public?$this->guests->resolve($workspace,$event,$session,$s):null;
            if (!Policy::guestMayRead($s['event'],new \DateTimeImmutable('@'.$s['asOf']),$grant)) return $this->finish(null);
            // Only the authorized immutable published pointer, never the current private draft.
            $stmt=$this->pdo->prepare('SELECT r.payload_hash,CASE WHEN OCTET_LENGTH(r.payload_json)<=2097152 THEN r.payload_json ELSE NULL END AS payload_json FROM event_publications p JOIN event_revisions r ON r.workspace_id=p.workspace_id AND r.event_id=p.event_id AND r.id=p.revision_id WHERE p.workspace_id=? AND p.event_id=? AND p.revision_id=?');
            if (!$stmt->execute([hex2bin($workspace),hex2bin($event),hex2bin($s['revisionId'])])) throw new \RuntimeException('Published revision unavailable');
            $row=$stmt->fetch(\PDO::FETCH_ASSOC);
            if ($row===false || !is_string($row['payload_json']) || !is_string($row['payload_hash']) || !hash_equals($row['payload_hash'],hash('sha256',$row['payload_json'],true))) throw new \RuntimeException('Invalid published revision');
            return $this->finish(['project'=>$this->validator->publishedProjection($row['payload_json']),'indexable'=>Policy::mayIndex($s['event'])]);
        } catch (\Throwable) {
            try {if ($this->pdo->inTransaction()) $this->pdo->rollBack();} catch (\Throwable) {}
            throw new \RuntimeException('Published read unavailable');
        }
    }
    private function finish(?array $value): ?array
    { if (!$this->pdo->commit()) throw new \RuntimeException('Commit unconfirmed');return $value; }
}
