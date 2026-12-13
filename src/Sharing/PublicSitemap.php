<?php
declare(strict_types=1);
namespace Celebritte\Sharing;

use Celebritte\Publication\{EventState,Policy};

require_once __DIR__.'/PublicEventUrl.php';

/** Bounded event-only sitemap; input must be a fresh, authorized server snapshot, never HTTP data. */
final class PublicSitemap
{
    public const MAX_CANDIDATES=500;

    /** @param list<array{state:EventState,profile:string,slug:string}> $rows */
    public static function render(array $rows):string
    {
        if (!array_is_list($rows)||count($rows)>self::MAX_CANDIDATES) throw new \InvalidArgumentException('Invalid sitemap snapshot');
        $urls=[];$ids=[];
        foreach ($rows as $row) {
            if (!is_array($row)||!($row['state']??null) instanceof EventState) throw new \InvalidArgumentException('Invalid sitemap event');
            $state=$row['state'];
            // Do not even process slug data for a non-indexable event.
            if (!Policy::mayIndex($state)) continue;
            if (!is_string($row['profile']??null)||!is_string($row['slug']??null)||preg_match('/\A[0-9a-f]{32}\z/D',$state->id)!==1) throw new \InvalidArgumentException('Invalid indexable event');
            $url=PublicEventUrl::fromSlugs($row['profile'],$row['slug']);
            if (isset($urls[$url])||isset($ids[$state->id])) throw new \InvalidArgumentException('Duplicate sitemap event');
            $urls[$url]=true;$ids[$state->id]=true;
        }
        ksort($urls,SORT_STRING);
        $xml="<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n";
        foreach (array_keys($urls) as $url) $xml.='  <url><loc>'.htmlspecialchars($url,ENT_XML1|ENT_QUOTES,'UTF-8')."</loc></url>\n";
        // No fabricated lastmod, content, internal IDs, tokens or alternate-language URLs.
        return $xml."</urlset>\n";
    }
}
