<?php
declare(strict_types=1);
namespace Celebritte\Publication;

use Celebritte\Billing\PriceQuote;
use Celebritte\Identity\ProfileSlug;
use Celebritte\Sharing\ShareMetadata;
use Celebritte\Studio\StudioProjectValidator;

interface PublicEventBackend
{
    public function readPublicBySlug(string $profile,string $slug): ?array;
}

/** Read a published render model only after current rights and guest policy in the same snapshot. */
final class PdoPublishedEventReader implements PublicEventBackend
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
            return $this->finish(['project'=>$this->projectWithin($workspace,$event,$s),'indexable'=>Policy::mayIndex($s['event'])]);
        } catch (\Throwable) {
            try {if ($this->pdo->inTransaction()) $this->pdo->rollBack();} catch (\Throwable) {}
            throw new \RuntimeException('Published read unavailable');
        }
    }
    /** Public slug resolution, live rights, revision and metadata share one read-only snapshot. */
    public function readPublicBySlug(string $profile,string $slug): ?array
    {
        ProfileSlug::validate($profile);
        if (!preg_match('/\A[a-z0-9](?:[a-z0-9-]{0,78}[a-z0-9])?\z/D',$slug)||str_contains($slug,'--')) throw new \InvalidArgumentException('Invalid event slug');
        if ($this->pdo->inTransaction()) throw new \LogicException('Independent public read required');
        try {
            if ((int)$this->pdo->query('SELECT @@autocommit')->fetchColumn()!==1 || $this->pdo->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ, READ ONLY')===false || !$this->pdo->beginTransaction()) throw new \RuntimeException('Public read unavailable');
            $q=$this->pdo->prepare("SELECT LOWER(HEX(e.workspace_id)) AS workspace_id,LOWER(HEX(e.id)) AS event_id,u.locale FROM profiles p JOIN events e ON e.workspace_id=p.workspace_id AND e.owner_user_id=p.user_id JOIN users u ON u.id=p.user_id WHERE p.slug=? AND e.slug=? AND e.visibility='PUBLIC' AND e.lifecycle='PUBLISHED' AND u.state='ACTIVE' AND u.email_verified_at IS NOT NULL");
            if (!$q->execute([$profile,$slug])) throw new \RuntimeException('Public slug unavailable');
            $row=$q->fetch(\PDO::FETCH_ASSOC);if ($row===false) return $this->finish(null);
            $workspace=$row['workspace_id'];$event=$row['event_id'];PriceQuote::identifier($workspace);PriceQuote::identifier($event);
            $s=$this->publication->withinTransaction($workspace,$event);
            if ($s===null||!Policy::isLive($s['event'])||$s['event']->visibility!==Visibility::Public) return $this->finish(null);
            $project=$this->projectWithin($workspace,$event,$s);
            $title=self::metadataText($project['title'],120);$intro=self::metadataText($project['intro'],300);
            $meta=ShareMetadata::event($s['event'],$profile,$slug,$title,$intro,null,'',$row['locale']);
            return $this->finish(['project'=>$project,'metadata'=>$meta,'workspace'=>$workspace,'event'=>$event]);
        } catch (\Throwable) {
            try {if ($this->pdo->inTransaction()) $this->pdo->rollBack();} catch (\Throwable) {}
            throw new \RuntimeException('Public read unavailable');
        }
    }
    private static function metadataText(string $value,int $max): string
    {
        $value=preg_replace('/[\x00-\x1f\x7f]/u',' ',$value);
        if (!is_string($value)||preg_match('/\A.{0,'.$max.'}/us',$value,$m)!==1) throw new \RuntimeException('Invalid metadata text');
        return trim($m[0]);
    }
    private function projectWithin(string $workspace,string $event,array $s): array
    {
        // Only the authorized immutable published pointer, never the current private draft.
        $stmt=$this->pdo->prepare('SELECT r.payload_hash,CASE WHEN OCTET_LENGTH(r.payload_json)<=2097152 THEN r.payload_json ELSE NULL END AS payload_json FROM event_publications p JOIN event_revisions r ON r.workspace_id=p.workspace_id AND r.event_id=p.event_id AND r.id=p.revision_id WHERE p.workspace_id=? AND p.event_id=? AND p.revision_id=?');
        if (!$stmt->execute([hex2bin($workspace),hex2bin($event),hex2bin($s['revisionId'])])) throw new \RuntimeException('Published revision unavailable');
        $row=$stmt->fetch(\PDO::FETCH_ASSOC);
        if ($row===false || !is_string($row['payload_json']) || !is_string($row['payload_hash']) || !hash_equals($row['payload_hash'],hash('sha256',$row['payload_json'],true))) throw new \RuntimeException('Invalid published revision');
        return $this->validator->publishedProjection($row['payload_json']);
    }
    private function finish(?array $value): ?array
    { if (!$this->pdo->commit()) throw new \RuntimeException('Commit unconfirmed');return $value; }
}
