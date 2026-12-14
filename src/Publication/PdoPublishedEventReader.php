<?php
declare(strict_types=1);
namespace Celebritte\Publication;

use Celebritte\Billing\PriceQuote;
use Celebritte\Sharing\{ShareMetadata,PublicEventUrl};
use Celebritte\Studio\StudioProjectValidator;

require_once __DIR__.'/PdoPublishedRevision.php';

interface PublicEventBackend
{
    public function readPublicBySlug(string $profile,string $slug): ?array;
}

/** Read a published render model only after current rights and guest policy in the same snapshot. */
final class PdoPublishedEventReader implements PublicEventBackend
{
    private readonly PdoPublicationSnapshot $publication;
    private readonly PdoGuestAccess $guests;
    public function __construct(private readonly \PDO $pdo,private readonly StudioProjectValidator $validator,string $merchant,string $environment,bool $indexPolicyAllows=false,private readonly ?PdoPublishedTiming $timing=null)
    {
        $this->publication=new PdoPublicationSnapshot($pdo,$merchant,$environment,$indexPolicyAllows);
        $this->guests=new PdoGuestAccess($pdo,$merchant,$environment);
    }
    /** Null is deliberately indistinguishable for missing/denied resources. No raw editor document is returned. */
    public function read(string $workspace,string $event,#[\SensitiveParameter] ?string $session=null,bool $privateArtworkOnly=false): ?array
    {
        PriceQuote::identifier($workspace);PriceQuote::identifier($event);
        if ($this->pdo->inTransaction()) throw new \LogicException('Independent published read required');
        try {
            if ((int)$this->pdo->query('SELECT @@autocommit')->fetchColumn()!==1 || $this->pdo->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ, READ ONLY')===false || !$this->pdo->beginTransaction()) throw new \RuntimeException('Published read unavailable');
            $s=$this->publication->withinTransaction($workspace,$event);
            if ($s===null || !Policy::isLive($s['event'])) return $this->finish(null);
            if ($privateArtworkOnly&&($session===null||$s['event']->visibility===Visibility::Public)) return $this->finish(null);
            $grant=$session!==null && $s['event']->visibility!==Visibility::Public?$this->guests->resolve($workspace,$event,$session,$s):null;
            if (!Policy::guestMayRead($s['event'],new \DateTimeImmutable('@'.$s['asOf']),$grant)) return $this->finish(null);
            $project=$this->projectWithin($workspace,$event,$s);
            $mainTiming=$privateArtworkOnly?null:$this->timing?->readWithin($workspace,$event,$s);
            if (!$this->publication->stillReadable($s,$grant)) return $this->finish(null);
            $out=['project'=>$project,'indexable'=>Policy::mayIndex($s['event'])];
            if ($grant!==null) $out['privateArtwork']=true;
            if ($mainTiming!==null) $out['mainTiming']=$mainTiming;
            if ($privateArtworkOnly) {
                $out['workspace']=$workspace;$out['event']=$event;$out['revisionId']=$s['revisionId'];$out['policyVersion']=$s['event']->policyVersion;
            }
            return $this->finish($out);
        } catch (\Throwable) {
            try {if ($this->pdo->inTransaction()) $this->pdo->rollBack();} catch (\Throwable) {}
            throw new \RuntimeException('Published read unavailable');
        }
    }
    /** Public slug resolution, live rights, revision and metadata share one read-only snapshot. */
    public function readPublicBySlug(string $profile,string $slug): ?array
    {
        PublicEventUrl::fromSlugs($profile,$slug);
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
            $mainTiming=$this->timing?->readWithin($workspace,$event,$s);
            if (!$this->publication->stillReadable($s)) return $this->finish(null);
            $out=['project'=>$project,'metadata'=>$meta,'workspace'=>$workspace,'event'=>$event,'revisionId'=>$s['revisionId'],'policyVersion'=>$s['event']->policyVersion];
            if ($mainTiming!==null) $out['mainTiming']=$mainTiming;
            return $this->finish($out);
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
        return PdoPublishedRevision::read($this->pdo,$this->validator,$workspace,$event,$s['revisionId'])['project'];
    }
    private function finish(?array $value): ?array
    { if (!$this->pdo->commit()) throw new \RuntimeException('Commit unconfirmed');return $value; }
}
