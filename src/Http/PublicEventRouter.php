<?php
declare(strict_types=1);
namespace Celebritte\Http;

use Celebritte\Sharing\{PublicEventUrl,ShareMetadata,LocalQrEncoder,PublicCardDocument,PublishedArtworkCard,ArtworkExporter,PublishedEventCalendar};
use Celebritte\Publication\{PublicEventBackend,PublicEventHtml};
use Celebritte\Security\GuestThrottle;

/** Anonymous public-only SSR laboratory route; ignores cookies and never resolves a private grant. */
final class PublicEventRouter
{
    public function __construct(private readonly PublicEventBackend $backend,private readonly GuestThrottle $quota,private readonly ?ArtworkExporter $exporter=null) {}
    public function route(#[\SensitiveParameter] array $server,#[\SensitiveParameter] mixed $input): GuestEventResponse
    {
        try {
            if (($server['HTTPS']??null)!=='on'||($server['HTTP_HOST']??null)!=='celebritte.com') return GuestEventResponse::error(403);
            foreach ($server as $key=>$value) if (is_string($key)&&(str_starts_with($key,'HTTP_X_FORWARDED_')||in_array($key,['HTTP_FORWARDED','HTTP_X_REAL_IP','HTTP_X_HTTP_METHOD_OVERRIDE','HTTP_X_METHOD_OVERRIDE','HTTP_TRANSFER_ENCODING','HTTP_CONTENT_ENCODING','CONTENT_ENCODING'],true))) return GuestEventResponse::error(400);
            $uri=$server['REQUEST_URI']??null;
            if (!is_string($uri)||!preg_match('~\A/public-event-lab/([a-z0-9-]{3,30})/([a-z0-9-]{1,80})(?:/(qr\.png|calendar\.ics|card/(artwork|artwork-print|artwork-portrait|artwork-square|artwork-print-landscape|artwork-print-portrait|digital-portrait|digital-square|print-landscape|print-portrait|print-postcard)(?:/download\.(pdf|png|jpg))?))?\z~D',$uri,$p)) return GuestEventResponse::error(404);
            $download=$p[5]??null;
            $preset=match($p[4]??null){'artwork-portrait'=>'portrait','artwork-square'=>'square','artwork-print'=>'postcard','artwork-print-landscape'=>'print-landscape','artwork-print-portrait'=>'print-portrait',default=>null};
            if ($download!==null&&($this->exporter===null||$preset===null)) return GuestEventResponse::error(404);
            try {$canonical=PublicEventUrl::fromSlugs($p[1],$p[2]);}catch (\InvalidArgumentException){return GuestEventResponse::error(404);}
            if (($server['REQUEST_METHOD']??null)!=='GET') return GuestEventResponse::error(405,'GET');
            $peer=$server['REMOTE_ADDR']??null;if (!is_string($peer)||@inet_pton($peer)===false) return GuestEventResponse::error(400);
            if (!is_resource($input)||get_resource_type($input)!=='stream') return GuestEventResponse::error(503);
            $byte=@fread($input,1);if ($byte===false||($byte===''&&!feof($input))) return GuestEventResponse::error(503);
            if ($byte!==''||!in_array($server['CONTENT_LENGTH']??'0',['','0'],true)) return GuestEventResponse::error(400);
            // Slug-derived scope avoids DB access before quota; global and IP budgets remain shared with guest reads.
            if (!$this->quota->allow('GET',$peer,substr(hash('sha256',$p[1].'/'.$p[2]),0,32))) return GuestEventResponse::error(429);
            $out=$this->backend->readPublicBySlug($p[1],$p[2]);if ($out===null) return GuestEventResponse::error(404);
            $meta=$out['metadata']??null;
            // All representations share the same fresh public snapshot, never the draft or a guest grant.
            if (!$meta instanceof ShareMetadata||!$meta->publicEvent||$meta->indexable||$meta->url!==$canonical) return GuestEventResponse::error(503);
            if (($p[3]??null)==='qr.png') return GuestEventResponse::publicQr((new LocalQrEncoder())->encode($canonical));
            if (($p[3]??null)==='calendar.ics') {
                if (!isset($out['mainTiming'])) return GuestEventResponse::error(404);
                return GuestEventResponse::guestCalendar(PublishedEventCalendar::render($out['workspace'],$out['event'],$out['project']['title'],$out['mainTiming'],false),true);
            }
            $artwork=$p[4]??null;
            if (in_array($artwork,['artwork','artwork-print','artwork-portrait','artwork-square','artwork-print-landscape','artwork-print-portrait'],true)) {
                $digital=match($artwork){'artwork-portrait'=>'portrait','artwork-square'=>'square',default=>null};
                $physical=match($artwork){'artwork-print-landscape'=>'landscape','artwork-print-portrait'=>'portrait',default=>'postcard'};
                $print=str_starts_with($artwork,'artwork-print');
                $document=PublishedArtworkCard::render($meta,$out['project'],$print,$digital,$physical);
                if ($download===null) return GuestEventResponse::publicArtwork($document);
                $identity=self::downloadIdentity($out);
                $bytes=$this->exporter->render($document,$preset,$download);
                // Rendering can take seconds. Reauthorize independently; discard if the event or art changed.
                $current=$this->backend->readPublicBySlug($p[1],$p[2]);if ($current===null) return GuestEventResponse::error(404);
                $fresh=$current['metadata']??null;
                if (!$fresh instanceof ShareMetadata||!$fresh->publicEvent||$fresh->indexable||$fresh->url!==$canonical) return GuestEventResponse::error(503);
                if ($identity!==self::downloadIdentity($current)
                    ||!hash_equals(hash('sha256',$document),hash('sha256',PublishedArtworkCard::render($fresh,$current['project'],$print,$digital,$physical)))) return GuestEventResponse::error(409);
                return GuestEventResponse::artworkDownload($bytes,$download);
            }
            if (isset($p[4])) return GuestEventResponse::publicPage(PublicCardDocument::render($meta,$p[4],$out['project']));
            return GuestEventResponse::publicPage(PublicEventHtml::render($meta,$out['project'],$out['workspace'],$out['event'],$this->exporter!==null,($out['mainTiming']??null)));
        } catch (\Throwable) {return GuestEventResponse::error(503);}
    }

    /** Internal snapshot identity only; never serialize these values into the artifact or response. */
    private static function downloadIdentity(array $snapshot):array
    {
        $ids=[];foreach (['workspace','event','revisionId'] as $key) {
            $id=$snapshot[$key]??null;
            if (!is_string($id)||preg_match('/\A[0-9a-f]{32}\z/D',$id)!==1) throw new \RuntimeException('Export snapshot invalid');
            $ids[]=$id;
        }
        $version=$snapshot['policyVersion']??null;
        if (!is_int($version)||$version<1) throw new \RuntimeException('Export policy invalid');
        $ids[]=$version;return $ids;
    }
}
