<?php
declare(strict_types=1);
namespace Celebritte\Http;

use Celebritte\Sharing\{SitemapIndex,SitemapSource};
use Celebritte\Security\SitemapThrottle;

/** XML response descriptor; no emission, caching, credentials or arbitrary redirects. */
final readonly class SitemapResponse
{
    private function __construct(public int $status,private string $payload='') {}
    public static function error(int $status):self {return new self($status);}
    public static function xml(string $xml):self
    {
        if (strlen($xml)>SitemapIndex::MAX_BYTES||!str_starts_with($xml,"<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n")||preg_match('//u',$xml)!==1||str_contains($xml,"\0")) throw new \InvalidArgumentException('Invalid generated sitemap');
        return new self(200,$xml);
    }
    public function body():string {return $this->payload;}
    public function headers():array
    {
        $h=[['Cache-Control','no-store'],['Referrer-Policy','no-referrer'],['X-Content-Type-Options','nosniff'],['Content-Security-Policy',"default-src 'none'; frame-ancestors 'none'; base-uri 'none'"],['Content-Type','application/xml; charset=UTF-8'],['Content-Length',(string)strlen($this->payload)]];
        if ($this->status===405) $h[]=['Allow','GET'];
        if ($this->status===429) $h[]=['Retry-After','60'];
        return $h;
    }
}

/** Explicit mounting boundary. Not called by public/index.php; factory invoked only after quota. */
final class SitemapRouter
{
    public static function dispatch(bool $enabled,#[\SensitiveParameter] array $server,#[\SensitiveParameter] mixed $input,SitemapThrottle $quota,callable $factory):SitemapResponse
    {
        if (!$enabled) return SitemapResponse::error(503);
        try {
            if (($server['HTTPS']??null)!=='on'||($server['HTTP_HOST']??null)!=='celebritte.com') return SitemapResponse::error(403);
            foreach ($server as $key=>$value) if (is_string($key)&&(str_starts_with($key,'HTTP_X_FORWARDED_')||in_array($key,['HTTP_FORWARDED','HTTP_X_REAL_IP','HTTP_X_HTTP_METHOD_OVERRIDE','HTTP_X_METHOD_OVERRIDE','HTTP_TRANSFER_ENCODING','HTTP_CONTENT_ENCODING','CONTENT_ENCODING'],true))) return SitemapResponse::error(400);
            $uri=$server['REQUEST_URI']??null;
            if (!is_string($uri)||!preg_match('~\A/(?:sitemap\.xml|sitemap-events-([0-9a-f]{2})\.xml)\z~D',$uri,$p)) return SitemapResponse::error(404);
            if (($server['REQUEST_METHOD']??null)!=='GET') return SitemapResponse::error(405);
            $peer=$server['REMOTE_ADDR']??null;if (!is_string($peer)||@inet_pton($peer)===false) return SitemapResponse::error(400);
            if (!is_resource($input)||get_resource_type($input)!=='stream') return SitemapResponse::error(503);
            $byte=@fread($input,1);if ($byte===false||($byte===''&&!feof($input))) return SitemapResponse::error(503);
            if ($byte!==''||!in_array($server['CONTENT_LENGTH']??'0',['','0'],true)) return SitemapResponse::error(400);
            if (!$quota->allow($peer)) return SitemapResponse::error(429);
            $source=$factory();if (!$source instanceof SitemapSource) return SitemapResponse::error(503);
            return SitemapResponse::xml(isset($p[1])?$source->renderShard($p[1]):$source->renderIndex());
        } catch (\Throwable) {return SitemapResponse::error(503);}
    }
}
