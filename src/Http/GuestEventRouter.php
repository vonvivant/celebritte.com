<?php
declare(strict_types=1);
namespace Celebritte\Http;

use Celebritte\Publication\{PdoGuestAccess,PdoPublishedEventReader};
use Celebritte\Identity\Credentials;
use Celebritte\Security\{GuestThrottle,SessionTransport};
use Celebritte\Sharing\{PublishedArtworkCard,PrivateArtworkExporter,PublishedEventCalendar};
use Celebritte\Event\{GuestRsvpBackend,GuestInboxBackend,GuestInbox,GuestDetailsBackend,GuestAgendaBackend,InvitationRecipientConsentBackend};

interface GuestEventBackend
{
    public function redeem(string $workspace,string $event,#[\SensitiveParameter] string $token): ?array;
    public function read(string $workspace,string $event,#[\SensitiveParameter] ?string $session): ?array;
    public function leave(string $workspace,string $event,#[\SensitiveParameter] string $session): void;
}
/** Separate capability: private artwork must never fall back to an ordinary public read. */
interface GuestArtworkBackend
{
    public function readArtwork(string $workspace,string $event,#[\SensitiveParameter] string $session): ?array;
}
final readonly class PdoGuestEventBackend implements GuestEventBackend,GuestArtworkBackend
{
    public function __construct(private PdoGuestAccess $access,private PdoPublishedEventReader $reader) {}
    public function redeem(string $workspace,string $event,#[\SensitiveParameter] string $token): ?array {return $this->access->redeem($workspace,$event,$token);}
    public function read(string $workspace,string $event,#[\SensitiveParameter] ?string $session): ?array {return $this->reader->read($workspace,$event,$session);}
    public function leave(string $workspace,string $event,#[\SensitiveParameter] string $session): void {$this->access->leave($workspace,$event,$session);}
    public function readArtwork(string $workspace,string $event,#[\SensitiveParameter] string $session): ?array {return $this->reader->read($workspace,$event,$session,true);}
}

/** Lab response for JSON, trusted HTML, local QR or authorized ICS. Never log body or Set-Cookie. */
final readonly class GuestEventResponse
{
    private function __construct(public int $status,#[\SensitiveParameter] private string $payload='',#[\SensitiveParameter] private ?string $cookie=null,private ?string $allow=null,private bool $html=false,private bool $studio=false,private bool $static=false,private ?string $download=null,private bool $artwork=false) {}
    public static function error(int $status,?string $allow=null): self {return new self($status,'',null,$allow);}
    public static function redeemed(#[\SensitiveParameter] string $cookie): self {return new self(204,'',$cookie);}
    public static function project(#[\SensitiveParameter] array $data): self
    {
        $json=json_encode($data,JSON_THROW_ON_ERROR|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT);
        if (strlen($json)>4194304) throw new \RuntimeException('Published response exceeds budget');
        return new self(200,$json);
    }
    public static function page(string $html,bool $studio=false): self
    {
        if ($html===''||strlen($html)>524288) throw new \RuntimeException('Page exceeds budget');
        return new self(200,$html,null,null,true,$studio);
    }
    public static function publicPage(string $html): self
    {
        if ($html===''||strlen($html)>4194304) throw new \RuntimeException('Public page exceeds budget');
        return new self(200,$html,null,null,true,true,true);
    }
    /** Trusted generated artwork shell; no network or form submission. */
    public static function publicArtwork(string $html):self {return self::artworkPage($html);}
    public static function guestArtwork(#[\SensitiveParameter] string $html):self {return self::artworkPage($html);}
    private static function artworkPage(#[\SensitiveParameter] string $html):self
    {
        if ($html===''||strlen($html)>4194304) throw new \RuntimeException('Artwork page exceeds budget');
        return new self(200,$html,null,null,true,false,false,null,true);
    }
    /** Trusted exporter output only, after a second fresh public authorization. */
    public static function artworkDownload(#[\SensitiveParameter] string $bytes,string $kind):self
    {
        if (!in_array($kind,['pdf','png','jpg'],true)||strlen($bytes)<32||strlen($bytes)>16777216) throw new \InvalidArgumentException('Invalid artwork output');
        if ($kind==='pdf') {
            if (!str_starts_with($bytes,'%PDF-')||!str_ends_with(rtrim($bytes),"%%EOF")) throw new \InvalidArgumentException('Invalid artwork PDF');
        } else {
            $image=@getimagesizefromstring($bytes);
            if ($image===false||$image[2]!==($kind==='png'?IMAGETYPE_PNG:IMAGETYPE_JPEG)||$image[0]<1||$image[1]<1||$image[0]>2000||$image[1]>2000) throw new \InvalidArgumentException('Invalid artwork raster');
        }
        return new self(200,$bytes,null,null,false,false,false,'artwork-'.$kind);
    }
    /** Only call with the locally generated PNG after a fresh public authorization. */
    public static function publicQr(string $png): self
    {
        if (strlen($png)<33||strlen($png)>1048576||!str_starts_with($png,"\x89PNG\r\n\x1a\n")) throw new \InvalidArgumentException('Invalid local QR');
        try {$info=@getimagesizefromstring($png);} catch (\Throwable) {throw new \InvalidArgumentException('Invalid local QR');}
        if ($info===false||$info[2]!==IMAGETYPE_PNG||$info[0]!==$info[1]||$info[0]<444||$info[0]>684) throw new \InvalidArgumentException('Invalid local QR');
        return new self(200,$png,null,null,false,false,false,'qr');
    }
    /** Trusted guest agenda renderer only, after fresh authorization. */
    public static function guestCalendar(#[\SensitiveParameter] string $ics,bool $main=false):self
    {
        if (strlen($ics)>524288||!str_starts_with($ics,"BEGIN:VCALENDAR\r\n")||!str_ends_with($ics,"END:VCALENDAR\r\n")||preg_match('//u',$ics)!==1||str_contains($ics,"\0")) throw new \InvalidArgumentException('Invalid guest calendar');
        return new self(200,$ics,null,null,false,false,false,$main?'event-calendar':'agenda');
    }
    public function body(): string {return $this->payload;}
    public function headers(): array
    {
        $h=[['Cache-Control','no-store'],['X-Robots-Tag','noindex, nofollow'],['Referrer-Policy','no-referrer'],['X-Content-Type-Options','nosniff'],['Content-Security-Policy',$this->artwork?"default-src 'none'; script-src 'unsafe-inline'; style-src 'unsafe-inline'; img-src data:; connect-src 'none'; form-action 'none'; frame-ancestors 'none'; base-uri 'none'; object-src 'none'; frame-src 'none'":($this->static?"default-src 'none'; style-src 'unsafe-inline'; img-src data:; form-action 'none'; frame-ancestors 'none'; base-uri 'none'; object-src 'none'":($this->html?"default-src 'none'; script-src 'unsafe-inline'; style-src 'unsafe-inline'; ".($this->studio?"img-src data:; ":"")."connect-src 'self'; form-action 'none'; frame-ancestors 'none'; base-uri 'none'; object-src 'none'":"default-src 'none'; frame-ancestors 'none'; base-uri 'none'"))],['Content-Type',match($this->download){'qr'=>'image/png','agenda','event-calendar'=>'text/calendar; charset=UTF-8','artwork-pdf'=>'application/pdf','artwork-png'=>'image/png','artwork-jpg'=>'image/jpeg',default=>$this->html?'text/html; charset=UTF-8':'application/json; charset=UTF-8'}],['Content-Length',(string)strlen($this->payload)]];
        // 204 has no message body and must not advertise Content-Length or a representation type.
        if ($this->status===204) $h=array_values(array_filter($h,static fn(array $header):bool=>!in_array($header[0],['Content-Length','Content-Type'],true)));
        if ($this->download!==null) $h[]=['Content-Disposition',match($this->download){'qr'=>'attachment; filename="celebritte-qr.png"','agenda'=>'attachment; filename="celebritte-agenda.ics"','event-calendar'=>'attachment; filename="celebritte-event.ics"','artwork-pdf'=>'attachment; filename="celebritte-card.pdf"','artwork-png'=>'attachment; filename="celebritte-card.png"','artwork-jpg'=>'attachment; filename="celebritte-card.jpg"'}];
        if ($this->cookie!==null) $h[]=['Set-Cookie',$this->cookie];if ($this->allow!==null) $h[]=['Allow',$this->allow];return $h;
    }
    public function __debugInfo(): array {return ['status'=>$this->status,'response'=>'[redacted]'];}
    public function __serialize(): array {throw new \LogicException('Response cannot be serialized');}
}

/** Direct HTTPS laboratory transport; not mounted in public/index.php. No query token or automatic GET redemption. */
final class GuestEventRouter
{
    private const CONSENT_ACTION='guest_invitation_consent';
    public function __construct(private readonly GuestEventBackend $backend,private readonly GuestThrottle $quota,private readonly ?GuestRsvpBackend $rsvp=null,private readonly ?SessionTransport $transport=null,private readonly ?GuestInboxBackend $inbox=null,private readonly ?GuestDetailsBackend $details=null,private readonly ?PrivateArtworkExporter $privateExporter=null,private readonly ?InvitationRecipientConsentBackend $recipientConsent=null) {}
    public function route(#[\SensitiveParameter] array $server,#[\SensitiveParameter] mixed $input,int $now): GuestEventResponse
    {
        try {
            if (($server['HTTPS']??null)!=='on'||($server['HTTP_HOST']??null)!=='celebritte.com') return GuestEventResponse::error(403);
            foreach ($server as $key=>$value) if (is_string($key)&&(str_starts_with($key,'HTTP_X_FORWARDED_')||in_array($key,['HTTP_FORWARDED','HTTP_X_REAL_IP','HTTP_X_HTTP_METHOD_OVERRIDE','HTTP_X_METHOD_OVERRIDE','HTTP_TRANSFER_ENCODING','HTTP_CONTENT_ENCODING','CONTENT_ENCODING'],true))) return GuestEventResponse::error(400);
            $uri=$server['REQUEST_URI']??null;
            if (!is_string($uri)||!preg_match('~\A/guest-event-lab/([0-9a-f]{32})/([0-9a-f]{32})(/redeem|/leave|/rsvp|/mail-consent|/details|/agenda\.ics|/calendar\.ics|/card/artwork(?:-(?:portrait|square)(?:/download\.(?:pdf|png|jpg))?)?|/inbox(?:/page/([1-9]))?)?\z~D',$uri,$p)) return GuestEventResponse::error(404);
            $rsvpRoute=($p[3]??null)==='/rsvp';$inboxRoute=str_starts_with($p[3]??'','/inbox');$method=$server['REQUEST_METHOD']??null;
            $artworkRoute=str_starts_with($p[3]??'','/card/artwork');
            $allowed=($rsvpRoute||($p[3]??null)==='/mail-consent'||($inboxRoute&&!isset($p[4])))?['GET','POST']:($inboxRoute||$artworkRoute||in_array($p[3]??null,['/details','/agenda.ics','/calendar.ics'],true)?['GET']:(isset($p[3])?['POST']:['GET']));
            if (!in_array($method,$allowed,true)) return GuestEventResponse::error(405,implode(', ',$allowed));
            $origin=$server['HTTP_ORIGIN']??null;$site=$server['HTTP_SEC_FETCH_SITE']??null;
            if (($origin!==null&&$origin!=='https://celebritte.com')||($site!==null&&!in_array($site,$method==='POST'?['same-origin']:['same-origin','none'],true))||($method==='POST'&&$origin!=='https://celebritte.com')) return GuestEventResponse::error(403);
            $peer=$server['REMOTE_ADDR']??null;if (!is_string($peer)||@inet_pton($peer)===false) return GuestEventResponse::error(400);
            if (!is_resource($input)||get_resource_type($input)!=='stream'||$now<1||$now>253402300799) return GuestEventResponse::error(503);
            if (($p[3]??null)==='/mail-consent') return $this->mailConsent($server,$input,$now,$p[1],$p[2],$method,$origin,$site,$peer);
            $name='__Host-celebritte_guest_'.$p[2];
            if ($inboxRoute) return $this->inbox($server,$input,$now,$p[1],$p[2],$name,$method,$origin,$site,$peer,(int)($p[4]??0));
            if ($rsvpRoute) return $this->rsvp($server,$input,$now,$p[1],$p[2],$name,$method,$origin,$site,$peer);
            if (($p[3]??null)==='/leave') {
                $byte=@fread($input,1);if ($byte===false||($byte===''&&!feof($input))) return GuestEventResponse::error(503);
                if ($byte!==''||!in_array($server['CONTENT_LENGTH']??'0',['','0'],true)) return GuestEventResponse::error(400);
                $cookie=$server['HTTP_COOKIE']??'';if (!is_string($cookie)) return GuestEventResponse::error(400);
                try {$session=self::session($cookie,$name);}catch (\InvalidArgumentException){return GuestEventResponse::error(400);}
                if (!$this->quota->allow('POST',$peer,$p[2])) return GuestEventResponse::error(429);
                if ($session!==null) $this->backend->leave($p[1],$p[2],$session);
                return GuestEventResponse::redeemed($name.'=; Max-Age=0; Expires=Thu, 01 Jan 1970 00:00:00 GMT; Path=/; Secure; HttpOnly; SameSite=Strict');
            }
            if ($method==='POST') {
                if (($server['CONTENT_TYPE']??null)!=='application/x-www-form-urlencoded') return GuestEventResponse::error(415);
                if (!array_key_exists('CONTENT_LENGTH',$server)) return GuestEventResponse::error(411);
                if (!is_string($server['CONTENT_LENGTH'])||!preg_match('/\A(?:0|[1-9][0-9]{0,9})\z/D',$server['CONTENT_LENGTH'])) return GuestEventResponse::error(400);
                if ((int)$server['CONTENT_LENGTH']>70) return GuestEventResponse::error(413);
                $body=@stream_get_contents($input,71);if ($body===false) return GuestEventResponse::error(503);
                if (strlen($body)>70) return GuestEventResponse::error(413);
                if ($server['CONTENT_LENGTH']!=='70'||!preg_match('/\Atoken=([0-9a-f]{64})\z/D',$body,$m)) return GuestEventResponse::error(400);
                if (!$this->quota->allow('POST',$peer,$p[2])) return GuestEventResponse::error(429);
                $out=$this->backend->redeem($p[1],$p[2],$m[1]);if ($out===null) return GuestEventResponse::error(404);
                if (!is_string($out['session']??null)||!preg_match('/\A[0-9a-f]{64}\z/D',$out['session'])||!is_int($out['expiresAt']??null)||$out['expiresAt']<=$now) return GuestEventResponse::error(503);
                $age=min(43200,$out['expiresAt']-$now);
                return GuestEventResponse::redeemed($name.'='.$out['session'].'; Max-Age='.$age.'; Path=/; Secure; HttpOnly; SameSite=Strict');
            }
            $byte=@fread($input,1);if ($byte===false||($byte===''&&!feof($input))) return GuestEventResponse::error(503);
            if ($byte!==''||!in_array($server['CONTENT_LENGTH']??'0',['','0'],true)) return GuestEventResponse::error(400);
            $cookie=$server['HTTP_COOKIE']??'';if (!is_string($cookie)) return GuestEventResponse::error(400);
            try {$session=self::session($cookie,$name);}catch (\InvalidArgumentException){return GuestEventResponse::error(400);}
            if (!$this->quota->allow('GET',$peer,$p[2])) return GuestEventResponse::error(429);
            if (($p[3]??null)==='/agenda.ics') {
                if (!$this->details instanceof GuestAgendaBackend) return GuestEventResponse::error(404);
                $ics=$this->details->calendar($p[1],$p[2],$session);
                return $ics===null?GuestEventResponse::error(404):GuestEventResponse::guestCalendar($ics);
            }
            if (($p[3]??null)==='/details') {
                if ($this->details===null) return GuestEventResponse::error(404);
                $details=$this->details->read($p[1],$p[2],$session);
                if ($details===null) return GuestEventResponse::error(404);
                return GuestEventResponse::project(['schedule'=>$details['schedule'],'wishlist'=>$details['wishlist']]);
            }
            if ($artworkRoute) {
                $route=$p[3];$preset=null;$kind=null;
                if (preg_match('~\A/card/artwork-(portrait|square)(?:/download\.(pdf|png|jpg))?\z~D',$route,$match)) {$preset=$match[1];$kind=$match[2]??null;}
                if ($kind!==null&&$this->privateExporter===null) return GuestEventResponse::error(404);
                if ($session===null||!$this->backend instanceof GuestArtworkBackend) return GuestEventResponse::error(404);
                $art=$this->backend->readArtwork($p[1],$p[2],$session);
                if ($art===null) return GuestEventResponse::error(404);
                if (($art['privateArtwork']??null)!==true||($art['indexable']??null)!==false||!is_array($art['project']??null)) return GuestEventResponse::error(503);
                $locale=self::artworkLocale($server['HTTP_ACCEPT_LANGUAGE']??null);
                $path='/guest-view-lab/'.$p[1].'/'.$p[2];
                $document=PublishedArtworkCard::renderGuest($art['project'],$path,$locale,$preset);
                if ($kind===null) return GuestEventResponse::guestArtwork($document);
                $identity=self::privateExportIdentity($art,$p[1],$p[2]);
                $bytes=$this->privateExporter->renderPrivate($document,$preset,$kind);
                // A private grant must still be valid after rendering; no public fallback.
                $fresh=$this->backend->readArtwork($p[1],$p[2],$session);
                if ($fresh===null) return GuestEventResponse::error(404);
                if (($fresh['privateArtwork']??null)!==true||($fresh['indexable']??null)!==false||!is_array($fresh['project']??null)) return GuestEventResponse::error(503);
                if ($identity!==self::privateExportIdentity($fresh,$p[1],$p[2])
                    ||!hash_equals(hash('sha256',$document),hash('sha256',PublishedArtworkCard::renderGuest($fresh['project'],$path,$locale,$preset)))) return GuestEventResponse::error(409);
                return GuestEventResponse::artworkDownload($bytes,$kind);
            }
            $out=$this->backend->read($p[1],$p[2],$session);if ($out===null) return GuestEventResponse::error(404);
            if (!is_array($out['project']??null)||!is_bool($out['indexable']??null)) return GuestEventResponse::error(503);
            $result=['project'=>$out['project'],'indexable'=>$out['indexable']];
            if (($out['privateArtwork']??false)===true) {
                if ($session===null||$out['indexable']) return GuestEventResponse::error(503);
                $result['privateArtwork']=true;
                if ($this->privateExporter!==null&&$this->backend instanceof GuestArtworkBackend) $result['privateArtworkDownloads']=true;
            }
            if (($p[3]??null)==='/calendar.ics') {
                if (!isset($out['mainTiming'])) return GuestEventResponse::error(404);
                return GuestEventResponse::guestCalendar(PublishedEventCalendar::render($p[1],$p[2],$out['project']['title'],$out['mainTiming'],($out['privateArtwork']??false)===true),true);
            }
            if (isset($out['mainTiming'])) $result['mainTiming']=PublishedEventCalendar::projection($out['project']['title'],$out['mainTiming']);
            return GuestEventResponse::project($result);
        } catch (\Throwable) {return GuestEventResponse::error(503);}
    }
    /** A verified account controls only its own preference. This route cannot redeem a grant or send mail. */
    private function mailConsent(#[\SensitiveParameter] array $server,#[\SensitiveParameter] mixed $input,int $now,string $workspace,string $event,string $method,?string $origin,?string $site,string $peer):GuestEventResponse
    {
        if ($this->recipientConsent===null||$this->transport===null) return GuestEventResponse::error(404);
        $cookie=$server['HTTP_COOKIE']??'';
        if (!is_string($cookie)) return GuestEventResponse::error(400);
        $binding=SessionTransport::readCookie($cookie,SessionTransport::SESSION);
        if ($binding===null) return GuestEventResponse::error(403);
        $digest=Credentials::tokenDigest($binding);
        if ($method==='GET') {
            $byte=@fread($input,1);if ($byte===false||($byte===''&&!feof($input))) return GuestEventResponse::error(503);
            if ($byte!==''||!in_array($server['CONTENT_LENGTH']??'0',['','0'],true)) return GuestEventResponse::error(400);
            if (!$this->quota->allow('GET',$peer,$event)) return GuestEventResponse::error(429);
            $out=$this->recipientConsent->view($digest,$workspace,$event);
            if ($out===null) return GuestEventResponse::error(404);
            $version=$out['version']??null;$enabled=$out['enabled']??null;$expires=$out['expiresAt']??null;
            if (!is_string($version)||!preg_match('/\A(?:0|[1-9][0-9]{0,9})\z/D',$version)||(int)$version>2147483647||!is_bool($enabled)
                ||($enabled&&($version==='0'||!is_int($expires)||$expires<1||$expires>253402300799))||(!$enabled&&$expires!==null)) return GuestEventResponse::error(503);
            return GuestEventResponse::project(['version'=>$version,'enabled'=>$enabled,'expiresAt'=>$expires,'csrf'=>$this->transport->csrf(SessionTransport::SESSION,$binding,self::CONSENT_ACTION,$now)]);
        }
        $csrf=$server['HTTP_X_CELEBRITTE_CSRF']??null;
        if (!is_string($csrf)||!$this->transport->permits('POST',$origin,$site,SessionTransport::SESSION,$binding,self::CONSENT_ACTION,$csrf,$now)) return GuestEventResponse::error(403);
        if (($server['CONTENT_TYPE']??null)!=='application/json') return GuestEventResponse::error(415);
        $length=$server['CONTENT_LENGTH']??null;if ($length===null) return GuestEventResponse::error(411);
        if (!is_string($length)||!preg_match('/\A(?:0|[1-9][0-9]{0,9})\z/D',$length)) return GuestEventResponse::error(400);
        if ((int)$length>256) return GuestEventResponse::error(413);
        if (!$this->quota->allow('POST',$peer,$event)) return GuestEventResponse::error(429);
        $body=@stream_get_contents($input,257);if ($body===false) return GuestEventResponse::error(503);
        if (strlen($body)>256) return GuestEventResponse::error(413);
        if (strlen($body)!==(int)$length) return GuestEventResponse::error(400);
        try {$data=json_decode($body,true,4,JSON_THROW_ON_ERROR);}catch (\JsonException){return GuestEventResponse::error(400);}
        if (!is_array($data)||array_keys($data)!==['version','enabled','token']||$body!==json_encode($data,JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES)
            ||!is_string($data['version'])||!preg_match('/\A(?:0|[1-9][0-9]{0,9})\z/D',$data['version'])||(int)$data['version']>2147483647||!is_bool($data['enabled'])
            ||($data['enabled']?(!is_string($data['token'])||!preg_match('/\A[0-9a-f]{64}\z/D',$data['token'])):$data['token']!==null)) return GuestEventResponse::error(400);
        $result=$this->recipientConsent->set($digest,$workspace,$event,(int)$data['version'],$data['enabled'],$data['token']);
        return match($result){'ENABLED','WITHDRAWN','UNCHANGED'=>GuestEventResponse::project(['result'=>$result]),'DENIED'=>GuestEventResponse::error(404),'CONFLICT','LIMIT'=>GuestEventResponse::error(409),default=>GuestEventResponse::error(503)};
    }
    /** Choose only a supported UI language; never interpolate a request header. */
    private static function artworkLocale(mixed $header):string
    {
        if (!is_string($header)||strlen($header)>512) return 'es';
        $best='es';$weight=0.0;
        foreach (explode(',',$header) as $part) {
            if (!preg_match('/\A\s*(es|en|pt)(?:-[a-z0-9]{1,8})*(?:\s*;\s*q=(0(?:\.[0-9]{0,3})?|1(?:\.0{0,3})?))?\s*\z/iD',$part,$m)) continue;
            $q=isset($m[2])?(float)$m[2]:1.0;
            if ($q>$weight) {$weight=$q;$best=strtolower($m[1]);}
        }
        return $best;
    }
    /** Internal snapshot identity; not part of the guest projection. */
    private static function privateExportIdentity(array $snapshot,string $workspace,string $event):array
    {
        $revision=$snapshot['revisionId']??null;$version=$snapshot['policyVersion']??null;
        if (($snapshot['workspace']??null)!==$workspace||($snapshot['event']??null)!==$event||!is_string($revision)||preg_match('/\A[0-9a-f]{32}\z/D',$revision)!==1||!is_int($version)||$version<1) throw new \RuntimeException('Private export snapshot invalid');
        return [$revision,$version];
    }

    /** Family RSVP is a separate authorized operation, not a side effect of a published read. */
    private function rsvp(#[\SensitiveParameter] array $server,#[\SensitiveParameter] mixed $input,int $now,string $workspace,string $event,string $name,string $method,?string $origin,?string $site,string $peer): GuestEventResponse
    {
        if ($this->rsvp===null || $this->transport===null) return GuestEventResponse::error(404);
        $cookie=$server['HTTP_COOKIE']??'';if (!is_string($cookie)) return GuestEventResponse::error(400);
        try {$session=self::session($cookie,$name);}catch (\InvalidArgumentException){return GuestEventResponse::error(400);}
        if ($session===null) return GuestEventResponse::error(404);
        if ($method==='GET') {
            $byte=@fread($input,1);if ($byte===false||($byte===''&&!feof($input))) return GuestEventResponse::error(503);
            if ($byte!==''||!in_array($server['CONTENT_LENGTH']??'0',['','0'],true)) return GuestEventResponse::error(400);
            if (!$this->quota->allow('GET',$peer,$event)) return GuestEventResponse::error(429);
            $out=$this->rsvp->read($workspace,$event,$session);if ($out===null) return GuestEventResponse::error(404);
            return GuestEventResponse::project(['capacity'=>$out['capacity'],'confirmed'=>$out['confirmed'],'status'=>$out['status'],'version'=>$out['version'],'csrf'=>$this->transport->csrf($name,$session,'guest_rsvp_update',$now)]);
        }
        $csrf=$server['HTTP_X_CELEBRITTE_CSRF']??null;
        if (!is_string($csrf)||!$this->transport->permits('POST',$origin,$site,$name,$session,'guest_rsvp_update',$csrf,$now)) return GuestEventResponse::error(403);
        if (($server['CONTENT_TYPE']??null)!=='application/json') return GuestEventResponse::error(415);
        $length=$server['CONTENT_LENGTH']??null;if ($length===null) return GuestEventResponse::error(411);
        if (!is_string($length)||!preg_match('/\A(?:0|[1-9][0-9]{0,9})\z/D',$length)) return GuestEventResponse::error(400);
        if ((int)$length>128) return GuestEventResponse::error(413);
        $body=@stream_get_contents($input,129);if ($body===false) return GuestEventResponse::error(503);
        if (strlen($body)>128) return GuestEventResponse::error(413);
        if (strlen($body)!==(int)$length || !preg_match('/\A\{"version":"([1-9][0-9]{0,17})","status":"(pending|confirmed|declined)","confirmed":(0|[1-9][0-9]{0,6})\}\z/D',$body,$m)) return GuestEventResponse::error(400);
        $version=(int)$m[1];$confirmed=(int)$m[3];
        if ($version>=999999999999999999||$confirmed>1000000||($m[2]==='confirmed'?$confirmed<1:$confirmed!==0)) return GuestEventResponse::error(400);
        if (!$this->quota->allow('POST',$peer,$event)) return GuestEventResponse::error(429);
        $out=$this->rsvp->update($workspace,$event,$session,$version,$m[2],$confirmed);
        return match($out['result']??null){'UPDATED','UNCHANGED'=>GuestEventResponse::project(['result'=>$out['result']]),'CONFLICT'=>GuestEventResponse::error(409),'INVALID_CAPACITY'=>GuestEventResponse::error(400),null=>$out===null?GuestEventResponse::error(404):GuestEventResponse::error(503),default=>GuestEventResponse::error(503)};
    }
    /** Authorize inbox reads and writes independently; only approved wishes can enter a guest response. */
    private function inbox(#[\SensitiveParameter] array $server,#[\SensitiveParameter] mixed $input,int $now,string $workspace,string $event,string $name,string $method,?string $origin,?string $site,string $peer,int $page): GuestEventResponse
    {
        if ($this->inbox===null || $this->transport===null) return GuestEventResponse::error(404);
        $cookie=$server['HTTP_COOKIE']??'';if (!is_string($cookie)) return GuestEventResponse::error(400);
        try {$session=self::session($cookie,$name);}catch (\InvalidArgumentException){return GuestEventResponse::error(400);}
        if ($method==='GET') {
            $byte=@fread($input,1);if ($byte===false||($byte===''&&!feof($input))) return GuestEventResponse::error(503);
            if ($byte!==''||!in_array($server['CONTENT_LENGTH']??'0',['','0'],true)) return GuestEventResponse::error(400);
            if (!$this->quota->allow('GET',$peer,$event)) return GuestEventResponse::error(429);
            $out=$this->inbox->read($workspace,$event,$session,$page);if ($out===null) return GuestEventResponse::error(404);
            if (!is_bool($out['canSend']??null)||!is_array($out['wishes']??null)||count($out['wishes'])>100||($out['page']??null)!==$page||!is_bool($out['hasMore']??null)||($out['canSend']&&$session===null)) return GuestEventResponse::error(503);
            $wishes=[];foreach ($out['wishes'] as $row) $wishes[]=['body'=>GuestInbox::body($row['body']),'createdAt'=>$row['createdAt']];
            return GuestEventResponse::project(['canSend'=>$out['canSend'],'wishes'=>$wishes,'page'=>$page,'hasMore'=>$out['hasMore'],'csrf'=>$out['canSend']?$this->transport->csrf($name,$session,'guest_inbox_submit',$now):null]);
        }
        if ($session===null) return GuestEventResponse::error(404);
        $csrf=$server['HTTP_X_CELEBRITTE_CSRF']??null;
        if (!is_string($csrf)||!$this->transport->permits('POST',$origin,$site,$name,$session,'guest_inbox_submit',$csrf,$now)) return GuestEventResponse::error(403);
        if (($server['CONTENT_TYPE']??null)!=='application/json') return GuestEventResponse::error(415);
        $length=$server['CONTENT_LENGTH']??null;if ($length===null) return GuestEventResponse::error(411);
        if (!is_string($length)||!preg_match('/\A(?:0|[1-9][0-9]{0,9})\z/D',$length)) return GuestEventResponse::error(400);
        if ((int)$length>25000) return GuestEventResponse::error(413);
        $body=@stream_get_contents($input,25001);if ($body===false) return GuestEventResponse::error(503);
        if (strlen($body)>25000) return GuestEventResponse::error(413);
        if (strlen($body)!==(int)$length) return GuestEventResponse::error(400);
        try {$f=json_decode($body,true,4,JSON_THROW_ON_ERROR);}catch (\JsonException){return GuestEventResponse::error(400);}
        if (!is_array($f)||array_keys($f)!==['requestId','kind','body']||$body!==json_encode($f,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_LINE_TERMINATORS)||!is_string($f['requestId'])||!preg_match('/\A[0-9a-f]{32}\z/D',$f['requestId'])||!in_array($f['kind'],['message','wish'],true)) return GuestEventResponse::error(400);
        try {GuestInbox::body($f['body']);}catch (\InvalidArgumentException){return GuestEventResponse::error(400);}
        if (!$this->quota->allow('POST',$peer,$event)) return GuestEventResponse::error(429);
        $out=$this->inbox->submit($workspace,$event,$session,$f['requestId'],$f['kind'],$f['body']);
        return match($out['result']??null){'SUBMITTED','ALREADY_SUBMITTED'=>GuestEventResponse::project(['result'=>$out['result']]),'CONFLICT','LIMIT'=>GuestEventResponse::error(409),null=>$out===null?GuestEventResponse::error(404):GuestEventResponse::error(503),default=>GuestEventResponse::error(503)};
    }
    private static function session(#[\SensitiveParameter] string $header,string $name): ?string
    {
        if (strlen($header)>8192||preg_match('/[\x00-\x1f\x7f]/',$header)) throw new \InvalidArgumentException('Invalid cookie header');
        $found=null;foreach (explode(';',$header) as $part) {
            $pair=explode('=',trim($part,' '),2);if (trim($pair[0],' ')!==$name) continue;
            if ($found!==null||count($pair)!==2||$pair[0]!==$name||!preg_match('/\A[0-9a-f]{64}\z/D',$pair[1])) throw new \InvalidArgumentException('Invalid guest cookie');
            $found=$pair[1];
        }return $found;
    }
}
