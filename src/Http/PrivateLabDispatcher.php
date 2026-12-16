<?php
declare(strict_types=1);
namespace Celebritte\Http;

use Celebritte\Billing\MercadoPagoWebhook;
use Celebritte\Security\{SessionTransport,SitemapThrottle,UnsubscribeThrottle};

/** Trusted request-local configuration. Keys are explicit capabilities, never class names or request values. */
final class PrivateLabDispatcher
{
    private const KEYS=['identity','identity_mail','oidc','organizer','admin','billing_owner','billing_webhook','publication_public','publication_guest','publication_owner','sitemap','unsubscribe'];
    private array $factories=[];
    public function __construct(#[\SensitiveParameter] array $factories,private readonly ?MercadoPagoWebhook $webhookVerifier=null,private readonly ?SitemapThrottle $sitemapQuota=null,private readonly ?UnsubscribeThrottle $unsubscribeQuota=null)
    {
        foreach($factories as $key=>$factory){
            if(!is_string($key)||!in_array($key,self::KEYS,true)||!is_callable($factory))throw new \InvalidArgumentException('Unknown private capability');
            $this->factories[$key]=\Closure::fromCallable($factory);
        }
    }

    /** Only a trusted operator can enable the dispatcher. No fallback, no environment or request flag. */
    public function dispatch(bool $enabled,#[\SensitiveParameter] array $server,#[\SensitiveParameter] mixed $input,string $locale,int $now):IdentityWire|IdentityMailWire|OidcWire|OrganizerResponse|GuestEventResponse|SitemapResponse
    {
        if(!$enabled)return GuestEventResponse::error(503);
        try{
            if(($server['HTTPS']??null)!=='on'||($server['HTTP_HOST']??null)!=='celebritte.com')return GuestEventResponse::error(403);
            foreach($server as $key=>$value)if(is_string($key)&&(str_starts_with($key,'HTTP_X_FORWARDED_')||in_array($key,['HTTP_FORWARDED','HTTP_X_REAL_IP','HTTP_X_HTTP_METHOD_OVERRIDE','HTTP_X_METHOD_OVERRIDE','HTTP_TRANSFER_ENCODING','HTTP_CONTENT_ENCODING','CONTENT_ENCODING','TRANSFER_ENCODING'],true)))return GuestEventResponse::error(400);
            $uri=$server['REQUEST_URI']??null;
            if(!is_string($uri)||strlen($uri)>8192||!str_starts_with($uri,'/')||preg_match('/[\x00-\x20\x7f]/',$uri)||str_contains($uri,'#'))return GuestEventResponse::error(400);
            $peer=$server['REMOTE_ADDR']??null;
            if(!is_string($peer)||@inet_pton($peer)===false)return GuestEventResponse::error(400);
            if(!is_resource($input)||get_resource_type($input)!=='stream'||!in_array($locale,['es','en','pt'],true)||$now<1||$now>253402300799)return GuestEventResponse::error(503);
            $path=explode('?',$uri,2)[0];$root=explode('/',substr($path,1),2)[0];
            $factory=fn(string $key)=>$this->factories[$key]??null;
            $missing=static fn()=>GuestEventResponse::error(503);
            switch($root){
                case 'auth':
                    $f=$factory('identity');return $f===null?$missing():IdentityEntry::dispatch(true,$server,$input,$locale,$now,$f);
                case 'identity-mail-lab':
                    $f=$factory('identity_mail');return $f===null?$missing():IdentityMailLabEntry::dispatch(true,$server,$input,$locale,$now,$f);
                case 'oidc-lab':
                    $f=$factory('oidc');return $f===null?$missing():OidcLabEntry::dispatch(true,$server,$input,$locale,$now,$f);
                case 'organizer':
                case 'owner-events':
                    $f=$factory('organizer');return $f===null?$missing():OrganizerLabEntry::dispatch($server,$input,$now,$f);
                case 'admin-lab':
                case 'admin-panel-lab':
                    $f=$factory('admin');return $f===null?$missing():AdminLabEntry::dispatch(true,$server,$input,$now,$f);
                case 'owner-billing-lab':
                case 'owner-billing-panel-lab':
                    $f=$factory('billing_owner');return $f===null?$missing():BillingLabEntry::dispatchRestricted(true,$server,$input,$now,$f);
                case 'mercadopago-webhook-lab':
                    $f=$factory('billing_webhook');return $f===null||$this->webhookVerifier===null?$missing():BillingLabEntry::dispatchRestricted(true,$server,$input,$now,null,$f,$this->webhookVerifier);
                case 'public-event-lab':
                    $f=$factory('publication_public');return $f===null?$missing():PublicationLabEntry::dispatchRestricted(true,$server,$input,$now,$f);
                case 'guest-event-lab':
                case 'guest-view-lab':
                    $f=$factory('publication_guest');return $f===null?$missing():PublicationLabEntry::dispatchRestricted(true,$server,$input,$now,null,$f);
                case 'owner-publication-lab':
                case 'owner-publication-panel-lab':
                case 'owner-studio-lab':
                    $f=$factory('publication_owner');return $f===null?$missing():PublicationLabEntry::dispatchRestricted(true,$server,$input,$now,null,null,$f);
                case 'mail-preferences-lab':
                    $f=$factory('unsubscribe');return $f===null||$this->unsubscribeQuota===null?$missing():PublicationLabEntry::dispatchRestricted(true,$server,$input,$now,null,null,null,null,$this->unsubscribeQuota,$f);
                default:
                    if(preg_match('~\A/sitemap(?:-events-[0-9a-f]{2})?\.xml\z~D',$path)){
                        $f=$factory('sitemap');return $f===null||$this->sitemapQuota===null?$missing():SitemapRouter::dispatch(true,$server,$input,$this->sitemapQuota,$f);
                    }
                    return GuestEventResponse::error(404);
            }
        }catch(\Throwable){return GuestEventResponse::error(503);}
    }
    public function __debugInfo():array{return ['dispatcher'=>'[redacted]'];}
    public function __serialize():array{throw new \LogicException('Private capabilities cannot be serialized');}
}

/** Preflight before opening the organizer's independent database connections. */
final class OrganizerLabEntry
{
    public static function dispatch(#[\SensitiveParameter] array $server,#[\SensitiveParameter] mixed $input,int $now,callable $factory):OrganizerResponse
    {
        try{
            if(($server['HTTPS']??null)!=='on'||($server['HTTP_HOST']??null)!=='celebritte.com')return OrganizerResponse::error(403);
            foreach($server as $key=>$value)if(is_string($key)&&(str_starts_with($key,'HTTP_X_FORWARDED_')||in_array($key,['HTTP_FORWARDED','HTTP_X_REAL_IP','HTTP_X_HTTP_METHOD_OVERRIDE','HTTP_X_METHOD_OVERRIDE','HTTP_TRANSFER_ENCODING','HTTP_CONTENT_ENCODING','CONTENT_ENCODING','TRANSFER_ENCODING'],true)))return OrganizerResponse::error(400);
            $peer=$server['REMOTE_ADDR']??null;
            if(!is_string($peer)||@inet_pton($peer)===false)return OrganizerResponse::error(400);
            if(!is_resource($input)||get_resource_type($input)!=='stream'||$now<1||$now>253402300799)return OrganizerResponse::error(503);
            $uri=$server['REQUEST_URI']??null;
            if(!is_string($uri))return OrganizerResponse::error(404);
            if(preg_match('~\A/owner-events/[0-9a-f]{32}(?:/([0-9a-f]{32}))?\z~D',$uri,$p))$allowed=isset($p[1])?['POST']:['GET','POST'];
            elseif(preg_match('~\A/organizer/[0-9a-f]{32}/[0-9a-f]{32}(?:/(event-calendar\.ics|calendar\.ics|rsvp\.csv|wishlist\.csv|remember-preview)|(\/(?:rsvp|schedule|wishlist|inbox|invitation|settings|notifications|money-goals|event-timing|remember-rule|remember-email)/[0-9a-f]{32}))?\z~D',$uri,$p))$allowed=(($p[1]??'')==='remember-preview'||($p[2]??'')!=='')?['POST']:['GET'];
            else return OrganizerResponse::error(404);
            $method=$server['REQUEST_METHOD']??null;
            if(!in_array($method,$allowed,true))return OrganizerResponse::error(405,implode(', ',$allowed));
            $cookie=$server['HTTP_COOKIE']??'';
            if(!is_string($cookie)||SessionTransport::readCookie($cookie,SessionTransport::SESSION)===null)return OrganizerResponse::error(403);
            $origin=$server['HTTP_ORIGIN']??null;$site=$server['HTTP_SEC_FETCH_SITE']??null;
            if(($origin!==null&&$origin!=='https://celebritte.com')||($method==='POST'&&$origin!=='https://celebritte.com')||($site!==null&&!in_array($site,['same-origin','none'],true)))return OrganizerResponse::error(403);
            $router=$factory();
            return $router instanceof OrganizerRouter?$router->route($server,$input,$now):OrganizerResponse::error(503);
        }catch(\Throwable){return OrganizerResponse::error(503);}
    }
}

/** One terminal emitter; specific response types keep their existing stricter contracts. */
final class PrivateLabEmitter
{
    public static function emit(IdentityWire|IdentityMailWire|OidcWire|OrganizerResponse|GuestEventResponse|SitemapResponse $response):void
    {
        if($response instanceof IdentityWire){IdentityEmitter::emit($response);return;}
        if($response instanceof IdentityMailWire){IdentityMailEmitter::emit($response);return;}
        if($response instanceof OidcWire){OidcEmitter::emit($response);return;}
        if($response instanceof OrganizerResponse){OrganizerEmitter::emit($response);return;}
        if(headers_sent()||headers_list()!==[]||ob_get_level()!==0)throw new \RuntimeException('Clean private response required');
        $headers=$response->headers();$body=$response->body();$seen=[];
        if($response->status<200||$response->status>599||($response->status>=300&&$response->status<400))throw new \RuntimeException('Unexpected private status');
        foreach($headers as [$name,$value]){
            if(!in_array($name,['Cache-Control','X-Robots-Tag','Referrer-Policy','X-Content-Type-Options','Content-Security-Policy','Content-Type','Content-Length','Content-Disposition','Allow','Retry-After','Set-Cookie'],true)||!is_string($value)||preg_match('/[\x00-\x1f\x7f]/',$value)||isset($seen[$name]))throw new \RuntimeException('Invalid private header');
            $seen[$name]=$value;
        }
        if($response->status===204?($body!==''||isset($seen['Content-Length'])||isset($seen['Content-Type'])):(!isset($seen['Content-Type'])||($seen['Content-Length']??null)!==(string)strlen($body)))throw new \RuntimeException('Invalid private response framing');
        if(isset($seen['Content-Disposition'])&&$response->status!==200)throw new \RuntimeException('Invalid attachment status');
        http_response_code($response->status);
        foreach($headers as [$name,$value])header($name.': '.$value,$name!=='Set-Cookie');
        if($response->status!==204)echo $body;
    }
}
