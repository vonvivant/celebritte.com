<?php
declare(strict_types=1);
namespace Celebritte\Http;

use Celebritte\Identity\Credentials;
use Celebritte\Event\GuestInvitationDelivery;
use Celebritte\Publication\{PdoGuestAccess,PdoEventPublication,Visibility,OwnerPublishedTimingBackend};
use Celebritte\Studio\{PdoStudioDraftStore,StudioRevisionBackend};
use Celebritte\Security\{SessionTransport,OrganizerThrottle};

interface OwnerPublicationBackend
{
    public function grants(string $digest,string $workspace,string $event): ?array;
    public function issue(string $digest,string $workspace,string $event,?string $invitation,int $ttl): ?array;
    public function revoke(string $digest,string $workspace,string $event,string $id): bool;
    public function load(string $digest,string $workspace,string $event): ?array;
    public function save(string $digest,string $workspace,string $event,int $version,string $project): array;
    public function publish(string $digest,string $workspace,string $event,string $revision,int $draftVersion,int $policyVersion,Visibility $visibility,bool $indexOptIn): array;
    public function unpublish(string $digest,string $workspace,string $event,int $policyVersion): array;
}
final readonly class PdoOwnerPublicationBackend implements OwnerPublicationBackend
{
    public function __construct(private PdoGuestAccess $guests,private PdoStudioDraftStore $drafts,private PdoEventPublication $publication) {}
    public function grants(string $digest,string $workspace,string $event): ?array {return $this->guests->listGrants($digest,$workspace,$event);}
    public function issue(string $digest,string $workspace,string $event,?string $invitation,int $ttl): ?array {return $this->guests->issue($digest,$workspace,$event,$invitation,$ttl);}
    public function revoke(string $digest,string $workspace,string $event,string $id): bool {return $this->guests->revoke($digest,$workspace,$event,$id);}
    public function load(string $digest,string $workspace,string $event): ?array {return $this->drafts->load($digest,$workspace,$event);}
    public function save(string $digest,string $workspace,string $event,int $version,string $project): array {return $this->drafts->save($digest,$workspace,$event,$version,$project);}
    public function publish(string $digest,string $workspace,string $event,string $revision,int $draftVersion,int $policyVersion,Visibility $visibility,bool $indexOptIn): array {return $this->publication->publish($digest,$workspace,$event,$revision,$draftVersion,$policyVersion,$visibility,$indexOptIn);}
    public function unpublish(string $digest,string $workspace,string $event,int $policyVersion): array {return $this->publication->unpublish($digest,$workspace,$event,$policyVersion);}
}

/** Owner-only lab API. Authentication and scope are rechecked inside each store transaction. */
final class OwnerPublicationRouter
{
    private const MAX_PROJECT=2097152;
    private const GRANT_ACTION='owner_guest_mutation';
    private const TIMING_ACTION='owner_published_timing';
    private const MAIL_ACTION='owner_invitation_delivery';
    private const MAIL_RECOVERY_ACTION='owner_invitation_recovery';
    private const DRAFT_ACTION='owner_studio_mutation';
    private const PUB_ACTION='owner_publication_mutation';
    public function __construct(private readonly OwnerPublicationBackend $backend,private readonly SessionTransport $transport,private readonly OrganizerThrottle $quota,private readonly ?StudioRevisionBackend $revisions=null,private readonly ?GuestInvitationDelivery $delivery=null,private readonly ?OwnerPublishedTimingBackend $timing=null) {}
    public function route(#[\SensitiveParameter] array $server,#[\SensitiveParameter] mixed $input,int $now): GuestEventResponse
    {
        try {
            if (($server['HTTPS']??null)!=='on'||($server['HTTP_HOST']??null)!=='celebritte.com') return GuestEventResponse::error(403);
            foreach ($server as $key=>$value) if (is_string($key)&&(str_starts_with($key,'HTTP_X_FORWARDED_')||in_array($key,['HTTP_FORWARDED','HTTP_X_REAL_IP','HTTP_X_HTTP_METHOD_OVERRIDE','HTTP_X_METHOD_OVERRIDE','HTTP_TRANSFER_ENCODING','HTTP_CONTENT_ENCODING','CONTENT_ENCODING'],true))) return GuestEventResponse::error(400);
            $uri=$server['REQUEST_URI']??null;
            if (!is_string($uri)||!preg_match('~\A/owner-publication-lab/([0-9a-f]{32})/([0-9a-f]{32})/(grants|issue|revoke|draft|history|restore|publish|unpublish|deliver|recover-mail|timing)\z~D',$uri,$p)) return GuestEventResponse::error(404);
            $op=$p[3];$method=$server['REQUEST_METHOD']??null;$allowed=match($op){'grants','history'=>['GET'],'draft','timing'=>['GET','POST'],default=>['POST']};
            if (!in_array($method,$allowed,true)) return GuestEventResponse::error(405,implode(', ',$allowed));
            $origin=$server['HTTP_ORIGIN']??null;$site=$server['HTTP_SEC_FETCH_SITE']??null;
            if (($origin!==null&&$origin!=='https://celebritte.com')||($site!==null&&!in_array($site,$method==='POST'?['same-origin']:['same-origin','none'],true))||($method==='POST'&&$origin!=='https://celebritte.com')) return GuestEventResponse::error(403);
            $cookie=$server['HTTP_COOKIE']??'';$peer=$server['REMOTE_ADDR']??null;
            if (!is_string($cookie)||!is_string($peer)||@inet_pton($peer)===false) return GuestEventResponse::error(400);
            $token=SessionTransport::readCookie($cookie,SessionTransport::SESSION);if ($token===null) return GuestEventResponse::error(403);
            $digest=Credentials::tokenDigest($token);[$w,$e]=[$p[1],$p[2]];
            if (!is_resource($input)||get_resource_type($input)!=='stream'||$now<1||$now>253402300799) return GuestEventResponse::error(503);
            if ($method==='GET') {
                $byte=@fread($input,1);if ($byte===false||($byte===''&&!feof($input))) return GuestEventResponse::error(503);
                if ($byte!==''||!in_array($server['CONTENT_LENGTH']??'0',['','0'],true)) return GuestEventResponse::error(400);
                if (!$this->quota->allow('GET',$peer,$digest)) return GuestEventResponse::error(429);
                $data=match($op){'grants'=>$this->backend->grants($digest,$w,$e),'history'=>$this->revisions?->history($digest,$w,$e),'timing'=>$this->timing?->view($digest,$w,$e),default=>$this->backend->load($digest,$w,$e)};
                if ($data===null) return GuestEventResponse::error(404);
                $data['csrf']=$this->transport->csrf(SessionTransport::SESSION,$token,match($op){'grants'=>self::GRANT_ACTION,'timing'=>self::TIMING_ACTION,default=>self::DRAFT_ACTION},$now);
                if ($op==='grants'&&$this->timing!==null) $data['timingAvailable']=true;
                if ($op==='grants'&&$this->delivery!==null) {
                    $attempts=$this->delivery->history($digest,$w,$e);if ($attempts===null) return GuestEventResponse::error(404);
                    $data['mailAttempts']=$attempts;$data['deliveryCsrf']=$this->transport->csrf(SessionTransport::SESSION,$token,self::MAIL_ACTION,$now);
                    if ($this->delivery->canRecover()) $data['mailRecoveryCsrf']=$this->transport->csrf(SessionTransport::SESSION,$token,self::MAIL_RECOVERY_ACTION,$now);
                }
                if ($op==='draft') {
                    // Avoid double-escaping the canonical project inside a JSON string. Preserve empty maps.
                    if ($data['project']!==null) $data['project']=json_decode($data['project'],false,32,JSON_THROW_ON_ERROR);
                    $data['publicationCsrf']=$this->transport->csrf(SessionTransport::SESSION,$token,self::PUB_ACTION,$now);
                }
                return GuestEventResponse::project($data);
            }
            $action=match($op){'issue','revoke'=>self::GRANT_ACTION,'deliver'=>self::MAIL_ACTION,'recover-mail'=>self::MAIL_RECOVERY_ACTION,'timing'=>self::TIMING_ACTION,'draft','restore'=>self::DRAFT_ACTION,default=>self::PUB_ACTION};
            $csrf=$server['HTTP_X_CELEBRITTE_CSRF']??null;
            if (!is_string($csrf)||!$this->transport->permits('POST',$origin,$site,SessionTransport::SESSION,$token,$action,$csrf,$now)) return GuestEventResponse::error(403);
            if (($server['CONTENT_TYPE']??null)!=='application/json') return GuestEventResponse::error(415);
            $length=$server['CONTENT_LENGTH']??null;if ($length===null) return GuestEventResponse::error(411);
            if (!is_string($length)||!preg_match('/\A(?:0|[1-9][0-9]{0,9})\z/D',$length)) return GuestEventResponse::error(400);
            $max=$op==='draft'?self::MAX_PROJECT:512;if ((int)$length>$max) return GuestEventResponse::error(413);
            if (!$this->quota->allow('POST',$peer,$digest)) return GuestEventResponse::error(429);
            if ($op==='deliver'&&$this->delivery!==null&&!$this->quota->allowInvitationMail($peer,$digest,$e)) return GuestEventResponse::error(429);
            $body=@stream_get_contents($input,$max+1);if ($body===false) return GuestEventResponse::error(503);
            if (strlen($body)>$max) return GuestEventResponse::error(413);
            if (strlen($body)!==(int)$length) return GuestEventResponse::error(400);
            if ($op==='draft') {
                $version=self::version($server['HTTP_X_CELEBRITTE_DRAFT_VERSION']??null,true);
                try {$result=$this->backend->save($digest,$w,$e,$version,$body);}catch (\InvalidArgumentException|\JsonException) {return GuestEventResponse::error(400);}
                return self::result($result,['SAVED','UNCHANGED']);
            }
            try {$f=json_decode($body,true,4,JSON_THROW_ON_ERROR);}catch (\JsonException) {return GuestEventResponse::error(400);}
            // Small mutation documents use exact canonical JSON, rejecting duplicate/unknown keys.
            if (!is_array($f)||$body!==json_encode($f,JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES)) return GuestEventResponse::error(400);
            if ($op==='restore') {
                if (array_keys($f)!==['revisionId','draftVersion']||!self::id($f['revisionId'])) return GuestEventResponse::error(400);
                if ($this->revisions===null) return GuestEventResponse::error(404);
                try {$out=$this->revisions->restore($digest,$w,$e,self::version($f['draftVersion']),$f['revisionId']);}catch (\InvalidArgumentException){return GuestEventResponse::error(400);}
                return self::result($out,['SAVED','UNCHANGED']);
            }
            if ($op==='issue') {
                if (array_keys($f)!==['invitationId','ttl']||($f['invitationId']!==null&&!self::id($f['invitationId']))||!is_int($f['ttl'])||$f['ttl']<1||$f['ttl']>2592000) return GuestEventResponse::error(400);
                $out=$this->backend->issue($digest,$w,$e,$f['invitationId'],$f['ttl']);
                return $out===null?GuestEventResponse::error(404):GuestEventResponse::project(['id'=>$out['id'],'token'=>$out['token'],'expiresAt'=>$out['expiresAt']]);
            }
            if ($op==='timing') {
                if ($this->timing===null) return GuestEventResponse::error(404);
                if (array_keys($f)!==['policyVersion','revisionId','shareVersion','timingVersion']||($f['revisionId']!==null&&!self::id($f['revisionId']))) return GuestEventResponse::error(400);
                $policy=self::version($f['policyVersion']);$share=self::version($f['shareVersion'],true);
                $timing=$f['timingVersion']===null?null:self::version($f['timingVersion']);
                if ($share>2147483647||($timing!==null&&($timing>10000||$f['revisionId']===null))) return GuestEventResponse::error(400);
                try {$out=$this->timing->set($digest,$w,$e,$policy,$f['revisionId'],$share,$timing);}catch (\InvalidArgumentException){return GuestEventResponse::error(400);}
                return self::result($out,['SHARED','WITHDRAWN','UNCHANGED']);
            }
            if ($op==='recover-mail') {
                if ($this->delivery===null||!$this->delivery->canRecover()) return GuestEventResponse::error(404);
                if (array_keys($f)!==['id','reservedAt']||!self::id($f['id'])||!is_int($f['reservedAt'])||$f['reservedAt']<1||$f['reservedAt']>253402300799) return GuestEventResponse::error(400);
                try {$result=$this->delivery->markUncertain($digest,$w,$e,$f['id'],$f['reservedAt']);}
                catch (\InvalidArgumentException){return GuestEventResponse::error(400);}
                return self::result(['result'=>$result],['UNCERTAIN','UNCHANGED']);
            }
            if ($op==='deliver') {
                if ($this->delivery===null) return GuestEventResponse::error(404);
                if (array_keys($f)!==['id','token','address','locale','consent']||!self::id($f['id'])||!is_string($f['token'])||!is_string($f['address'])||!is_string($f['locale'])||$f['consent']!==true) return GuestEventResponse::error(400);
                try {$out=$this->delivery->send($digest,$w,$e,$f['id'],$f['token'],$f['address'],$f['locale'],$f['consent']);}
                catch (\InvalidArgumentException){return GuestEventResponse::error(400);}
                return $out==='DENIED'?GuestEventResponse::error(404):GuestEventResponse::project(['result'=>$out]);
            }
            if ($op==='revoke') {
                if (array_keys($f)!==['id']||!self::id($f['id'])) return GuestEventResponse::error(400);
                return $this->backend->revoke($digest,$w,$e,$f['id'])?GuestEventResponse::project(['result'=>'REVOKED']):GuestEventResponse::error(404);
            }
            if ($op==='publish') {
                if (array_keys($f)!==['revisionId','draftVersion','policyVersion','visibility','indexOptIn']||!self::id($f['revisionId'])||!is_string($f['visibility'])||($visibility=Visibility::tryFrom($f['visibility']))===null||!is_bool($f['indexOptIn'])||($f['indexOptIn']&&$visibility!==Visibility::Public)) return GuestEventResponse::error(400);
                return self::result($this->backend->publish($digest,$w,$e,$f['revisionId'],self::version($f['draftVersion']),self::version($f['policyVersion']),$visibility,$f['indexOptIn']),['PUBLISHED','UNCHANGED']);
            }
            if (array_keys($f)!==['policyVersion']) return GuestEventResponse::error(400);
            return self::result($this->backend->unpublish($digest,$w,$e,self::version($f['policyVersion'])),['UNPUBLISHED','UNCHANGED']);
        } catch (OwnerPublicationBadRequest) {return GuestEventResponse::error(400);}
        catch (\Throwable) {return GuestEventResponse::error(503);}
    }
    private static function id(mixed $v): bool {return is_string($v)&&preg_match('/\A[0-9a-f]{32}\z/D',$v)===1;}
    private static function version(mixed $v,bool $zero=false): int
    {if (!is_string($v)||!preg_match('/\A[1-9][0-9]{0,17}\z/D',$v)&&!($zero&&$v==='0')) throw new OwnerPublicationBadRequest('Invalid version');return (int)$v;}
    private static function result(array $out,array $success): GuestEventResponse
    {
        $result=$out['result']??null;
        if (in_array($result,$success,true)) return GuestEventResponse::project($out);
        return match($result){'DENIED'=>GuestEventResponse::error(404),'CONFLICT','LIMIT','RIGHT_REQUIRED'=>GuestEventResponse::error(409),default=>GuestEventResponse::error(503)};
    }
}
final class OwnerPublicationBadRequest extends \RuntimeException {}
