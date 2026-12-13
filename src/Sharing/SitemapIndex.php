<?php
declare(strict_types=1);
namespace Celebritte\Sharing;

require_once __DIR__.'/PublicEventUrl.php';

interface SitemapSource
{
    public function renderIndex():string;
    public function renderShard(string $shard):string;
}

/** Fixed, data-independent directory of 256 disjoint event-ID partitions. */
final class SitemapIndex
{
    public const MAX_BYTES=131072;

    public static function bounds(string $shard):array
    {
        if (preg_match('/\A[0-9a-f]{2}\z/D',$shard)!==1) throw new \InvalidArgumentException('Invalid sitemap shard');
        return [hex2bin($shard.str_repeat('0',30)),hex2bin($shard.str_repeat('f',30))];
    }

    public static function contains(string $shard,string $eventId):bool
    {
        self::bounds($shard);
        return preg_match('/\A[0-9a-f]{32}\z/D',$eventId)===1&&str_starts_with($eventId,$shard);
    }

    public static function path(string $shard):string
    {
        self::bounds($shard);
        return '/sitemap-events-'.$shard.'.xml';
    }

    public static function render(bool $enabled):string
    {
        $xml="<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<sitemapindex xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n";
        // Empty shards are listed too: the index never discloses occupancy or event identifiers.
        if ($enabled) for ($i=0;$i<256;++$i) {
            $url=PublicEventUrl::ORIGIN.self::path(sprintf('%02x',$i));
            $xml.='  <sitemap><loc>'.htmlspecialchars($url,ENT_XML1|ENT_QUOTES,'UTF-8')."</loc></sitemap>\n";
        }
        return $xml."</sitemapindex>\n";
    }
}
