<?php
declare(strict_types=1);
namespace Celebritte\Publication;

use Celebritte\Billing\PriceQuote;
use Celebritte\Sharing\{PublicSitemap,SitemapIndex,SitemapSource};
use Celebritte\Studio\StudioProjectValidator;

require_once __DIR__.'/PdoPublishedRevision.php';
require_once __DIR__.'/../Sharing/SitemapIndex.php';

/** Read-only event sitemap. Explicit production index policy; sandbox never emits URLs. */
final class PdoPublicSitemap implements SitemapSource
{
    public const MAX_REVISION_BYTES=33554432;
    private readonly PdoPublicationSnapshot $publication;
    private readonly bool $indexEnabled;

    public function __construct(private readonly \PDO $pdo,string $merchant,string $environment,bool $indexPolicyAllows=false,private readonly ?StudioProjectValidator $validator=null)
    {
        $this->indexEnabled=$environment==='production'&&$indexPolicyAllows;
        $this->publication=new PdoPublicationSnapshot($pdo,$merchant,$environment,$this->indexEnabled);
    }

    public function renderIndex():string {return SitemapIndex::render($this->indexEnabled);}

    public function renderShard(string $shard):string
    {
        $bounds=SitemapIndex::bounds($shard);
        return $this->renderPartition($shard,$bounds);
    }

    /** Legacy bounded single document, retained for internal callers and regression. */
    public function render():string {return $this->renderPartition(null,[]);}

    private function renderPartition(?string $shard,array $bounds):string
    {
        if (!$this->indexEnabled) return PublicSitemap::render([]);
        if ($this->pdo->inTransaction()) throw new \LogicException('Independent sitemap snapshot required');
        try {
            if ((int)$this->pdo->query('SELECT @@autocommit')->fetchColumn()!==1 || $this->pdo->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ, READ ONLY')===false || !$this->pdo->beginTransaction()) throw new \RuntimeException('Sitemap snapshot unavailable');
            // Same profile/event ownership relation as the public slug reader. Candidate query exposes no payload.
            $sql="SELECT LOWER(HEX(e.workspace_id)) AS workspace_id,LOWER(HEX(e.id)) AS event_id,p.slug AS profile_slug,e.slug AS event_slug FROM profiles p JOIN events e ON e.workspace_id=p.workspace_id AND e.owner_user_id=p.user_id JOIN memberships m ON m.workspace_id=e.workspace_id AND m.user_id=e.owner_user_id JOIN users u ON u.id=m.user_id JOIN event_publications ep ON ep.workspace_id=e.workspace_id AND ep.event_id=e.id WHERE e.lifecycle='PUBLISHED' AND e.visibility='PUBLIC' AND e.index_opt_in=1 AND m.role='OWNER' AND m.state='ACTIVE' AND u.state='ACTIVE' AND u.email_verified_at IS NOT NULL".($shard===null?"":" AND e.id>=? AND e.id<=?")." ORDER BY p.slug,e.slug LIMIT ".(PublicSitemap::MAX_CANDIDATES+1);
            if ($shard===null) $stmt=$this->pdo->query($sql);
            else {
                $stmt=$this->pdo->prepare($sql);
                if (!$stmt->execute($bounds)) throw new \RuntimeException('Sitemap partition unavailable');
            }
            $candidates=$stmt->fetchAll(\PDO::FETCH_ASSOC);
            if (count($candidates)>PublicSitemap::MAX_CANDIDATES) throw new \RuntimeException('Sitemap candidate limit exceeded');
            $rows=[];$remaining=self::MAX_REVISION_BYTES;$validator=$this->validator;
            foreach ($candidates as $candidate) {
                $workspace=$candidate['workspace_id'];$event=$candidate['event_id'];PriceQuote::identifier($workspace);PriceQuote::identifier($event);
                if ($shard!==null&&!SitemapIndex::contains($shard,$event)) throw new \RuntimeException('Sitemap partition mismatch');
                $snapshot=$this->publication->withinTransaction($workspace,$event);
                if ($snapshot===null||!Policy::mayIndex($snapshot['event'])) continue;
                // Check the exact same immutable data contract as the public microsite, with bounded aggregate work.
                if ($remaining<1) throw new \RuntimeException('Sitemap revision budget exceeded');
                $validator??=StudioProjectValidator::fromCatalog();
                $revision=PdoPublishedRevision::read($this->pdo,$validator,$workspace,$event,$snapshot['revisionId'],min($remaining,StudioProjectValidator::MAX_BYTES));
                $remaining-=$revision['bytes'];unset($revision);
                $rows[]=['state'=>$snapshot['event'],'profile'=>$candidate['profile_slug'],'slug'=>$candidate['event_slug'],'until'=>$snapshot['activeUntil']];
            }
            // A right may expire while the bounded snapshot is being assembled. Check the final DB clock too.
            $now=$this->pdo->query('SELECT UNIX_TIMESTAMP()')->fetchColumn();
            if ((!is_int($now)&&!is_string($now))||!preg_match('/\A[1-9][0-9]{0,11}\z/D',(string)$now)||(int)$now>253402300799) throw new \RuntimeException('Invalid sitemap clock');
            $eligible=array_values(array_filter($rows,static fn(array $row):bool=>$row['until']>(int)$now));
            $xml=PublicSitemap::render($eligible);
            if (!$this->pdo->commit()) throw new \RuntimeException('Sitemap snapshot unconfirmed');
            return $xml;
        } catch (\Throwable) {
            try {if ($this->pdo->inTransaction()) $this->pdo->rollBack();} catch (\Throwable) {}
            throw new \RuntimeException('Sitemap unavailable');
        }
    }
}
