<?php
declare(strict_types=1);
namespace Celebritte\Http;

use Celebritte\Identity\ProfileSlug;
use Celebritte\Publication\{PublicEventBackend,PublicEventHtml};
use Celebritte\Security\GuestThrottle;

/** Anonymous public-only SSR laboratory route; ignores cookies and never resolves a private grant. */
final class PublicEventRouter
{
    public function __construct(private readonly PublicEventBackend $backend,private readonly GuestThrottle $quota) {}
    public function route(#[\SensitiveParameter] array $server,#[\SensitiveParameter] mixed $input): GuestEventResponse
    {
        try {
            if (($server['HTTPS']??null)!=='on'||($server['HTTP_HOST']??null)!=='celebritte.com') return GuestEventResponse::error(403);
            foreach ($server as $key=>$value) if (is_string($key)&&(str_starts_with($key,'HTTP_X_FORWARDED_')||in_array($key,['HTTP_FORWARDED','HTTP_X_REAL_IP','HTTP_X_HTTP_METHOD_OVERRIDE','HTTP_X_METHOD_OVERRIDE','HTTP_TRANSFER_ENCODING','HTTP_CONTENT_ENCODING','CONTENT_ENCODING'],true))) return GuestEventResponse::error(400);
            $uri=$server['REQUEST_URI']??null;
            if (!is_string($uri)||!preg_match('~\A/public-event-lab/([a-z0-9-]{3,30})/([a-z0-9-]{1,80})\z~D',$uri,$p)) return GuestEventResponse::error(404);
            try {ProfileSlug::validate($p[1]);}catch (\InvalidArgumentException){return GuestEventResponse::error(404);}
            if (!preg_match('/\A[a-z0-9](?:[a-z0-9-]{0,78}[a-z0-9])?\z/D',$p[2])||str_contains($p[2],'--')) return GuestEventResponse::error(404);
            if (($server['REQUEST_METHOD']??null)!=='GET') return GuestEventResponse::error(405,'GET');
            $peer=$server['REMOTE_ADDR']??null;if (!is_string($peer)||@inet_pton($peer)===false) return GuestEventResponse::error(400);
            if (!is_resource($input)||get_resource_type($input)!=='stream') return GuestEventResponse::error(503);
            $byte=@fread($input,1);if ($byte===false||($byte===''&&!feof($input))) return GuestEventResponse::error(503);
            if ($byte!==''||!in_array($server['CONTENT_LENGTH']??'0',['','0'],true)) return GuestEventResponse::error(400);
            // Slug-derived scope avoids DB access before quota; global and IP budgets remain shared with guest reads.
            if (!$this->quota->allow('GET',$peer,substr(hash('sha256',$p[1].'/'.$p[2]),0,32))) return GuestEventResponse::error(429);
            $out=$this->backend->readPublicBySlug($p[1],$p[2]);if ($out===null) return GuestEventResponse::error(404);
            return GuestEventResponse::publicPage(PublicEventHtml::render($out['metadata'],$out['project'],$out['workspace'],$out['event']));
        } catch (\Throwable) {return GuestEventResponse::error(503);}
    }
}
