<?php
declare(strict_types=1);
namespace Celebritte\Http;

use Celebritte\Admin\{PdoAdminAccess,PdoAdminPrices,PdoAdminOffers,PdoAdminModeration,AdminModeration,AdminCoupon,AdminFreeCampaign,AdminOfferTerms,AdminThrottle,AdminThrottled,AdminStepUpRequired};
use Celebritte\Billing\{PriceVersion,PriceQuote};
use Celebritte\Security\SessionTransport;
use Celebritte\Identity\Credentials;

interface AdminLabBackend
{
    public function elevate(string $base,string $password,string $code,string $peer):?array;
    public function revoke(string $admin,string $base):void;
    public function prices(string $admin,string $base,?string $after):?array;
    public function create(string $admin,string $base,PriceVersion $price,bool $freeAllowed,string $reason):array;
    public function availability(string $admin,string $base,string $price,string $version,bool $expected,bool $enabled,string $reason):array;
    public function offers(string $admin,string $base,string $price):?array;
    public function createCoupon(string $admin,string $base,AdminCoupon $coupon,string $reason):array;
    public function createCampaign(string $admin,string $base,AdminFreeCampaign $campaign,string $reason):array;
    public function offerAvailability(string $admin,string $base,string $kind,string $price,string $id,string $version,bool $expected,bool $enabled,string $reason):array;
    public function globalFree(string $admin,string $base,string $version,bool $expected,bool $enabled,string $reason):array;
}
interface AdminModerationBackend
{
    public function users(string $admin,string $base,?string $after):?array;
    public function events(string $admin,string $base,?string $after):?array;
    public function audit(string $admin,string $base,?string $after):?array;
    public function changeUser(string $admin,string $base,string $id,string $version,string $action,string $reason):array;
    public function withdrawEvent(string $admin,string $base,string $workspace,string $event,string $version,string $reason):array;
}
interface AdminFreeRightsBackend
{
    public function freeRights(string $admin,string $base,string $workspace,string $event,?string $after):?array;
    public function revokeFree(string $admin,string $base,string $workspace,string $event,string $order,string $reason):array;
}
final readonly class PdoAdminLabBackend implements AdminLabBackend,AdminModerationBackend,AdminFreeRightsBackend
{
    public function __construct(private PdoAdminAccess $access,private PdoAdminPrices $catalog,private PdoAdminOffers $offers,private PdoAdminModeration $moderation){}
    public function elevate(string $base,string $password,string $code,string $peer):?array{return $this->access->elevate($base,$password,$code,$peer);}
    public function revoke(string $admin,string $base):void{$this->access->revoke($admin,$base);}
    public function prices(string $admin,string $base,?string $after):?array{return $this->catalog->list($admin,$base,$after);}
    public function create(string $admin,string $base,PriceVersion $price,bool $freeAllowed,string $reason):array{return $this->catalog->create($admin,$base,$price,$freeAllowed,$reason);}
    public function availability(string $admin,string $base,string $price,string $version,bool $expected,bool $enabled,string $reason):array{return $this->catalog->availability($admin,$base,$price,$version,$expected,$enabled,$reason);}
    public function offers(string $admin,string $base,string $price):?array{return $this->offers->list($admin,$base,$price);}
    public function createCoupon(string $admin,string $base,AdminCoupon $coupon,string $reason):array{return $this->offers->createCoupon($admin,$base,$coupon,$reason);}
    public function createCampaign(string $admin,string $base,AdminFreeCampaign $campaign,string $reason):array{return $this->offers->createCampaign($admin,$base,$campaign,$reason);}
    public function offerAvailability(string $admin,string $base,string $kind,string $price,string $id,string $version,bool $expected,bool $enabled,string $reason):array{return $this->offers->availability($admin,$base,$kind,$price,$id,$version,$expected,$enabled,$reason);}
    public function globalFree(string $admin,string $base,string $version,bool $expected,bool $enabled,string $reason):array{return $this->offers->globalFree($admin,$base,$version,$expected,$enabled,$reason);}
    public function users(string $admin,string $base,?string $after):?array{return $this->moderation->users($admin,$base,$after);}
    public function events(string $admin,string $base,?string $after):?array{return $this->moderation->events($admin,$base,$after);}
    public function audit(string $admin,string $base,?string $after):?array{return $this->moderation->audit($admin,$base,$after);}
    public function changeUser(string $admin,string $base,string $id,string $version,string $action,string $reason):array{return $this->moderation->changeUser($admin,$base,$id,$version,$action,$reason);}
    public function withdrawEvent(string $admin,string $base,string $workspace,string $event,string $version,string $reason):array{return $this->moderation->withdrawEvent($admin,$base,$workspace,$event,$version,$reason);}
    public function freeRights(string $admin,string $base,string $workspace,string $event,?string $after):?array{return $this->moderation->freeRights($admin,$base,$workspace,$event,$after);}
    public function revokeFree(string $admin,string $base,string $workspace,string $event,string $order,string $reason):array{return $this->moderation->revokeFree($admin,$base,$workspace,$event,$order,$reason);}
}

/** Explicit private lab routes; no role assignment, secret enrollment, or production mounting. */
final class AdminLabRouter
{
    public function __construct(private readonly AdminLabBackend $backend,private readonly SessionTransport $transport,private readonly AdminThrottle $quota){}
    public function route(#[\SensitiveParameter] array $server,#[\SensitiveParameter] mixed $input,int $now):GuestEventResponse
    {
        try{
            if(($server['HTTPS']??null)!=='on'||($server['HTTP_HOST']??null)!=='celebritte.com')return GuestEventResponse::error(403);
            foreach($server as $key=>$v)if(is_string($key)&&(str_starts_with($key,'HTTP_X_FORWARDED_')||in_array($key,['HTTP_FORWARDED','HTTP_X_REAL_IP','HTTP_X_HTTP_METHOD_OVERRIDE','HTTP_X_METHOD_OVERRIDE','HTTP_TRANSFER_ENCODING','HTTP_CONTENT_ENCODING','CONTENT_ENCODING'],true)))return GuestEventResponse::error(400);
            $uri=$server['REQUEST_URI']??null;
            if(!is_string($uri)||!preg_match('~\A/admin-lab/(challenge|elevate|logout|prices(?:/([0-9a-f]{32}))?|offers/([0-9a-f]{32})|create|availability|coupon-create|campaign-create|offer-availability|free-switch|users(?:/[0-9a-f]{32})?|events(?:/[0-9a-f]{32})?|audit(?:/[0-9a-f]{32})?|user-change|event-withdraw|rights/[0-9a-f]{32}/[0-9a-f]{32}(?:/[0-9a-f]{32})?|free-revoke)\z~D',$uri,$m))return GuestEventResponse::error(404);
            $parts=explode('/',$m[1]);$op=$parts[0];$cursor=$parts[1]??null;
            $method=in_array($op,['challenge','prices','offers','users','events','audit','rights'],true)?'GET':'POST';
            $moderation=in_array($op,['users','events','audit','user-change','event-withdraw'],true);
            if($moderation&&!($this->backend instanceof AdminModerationBackend))return GuestEventResponse::error(404);
            $rights=in_array($op,['rights','free-revoke'],true);
            if($rights&&!($this->backend instanceof AdminFreeRightsBackend))return GuestEventResponse::error(404);
            $moderation=$moderation||$rights;
            if(($server['REQUEST_METHOD']??null)!==$method)return GuestEventResponse::error(405,$method);
            $origin=$server['HTTP_ORIGIN']??null;$site=$server['HTTP_SEC_FETCH_SITE']??null;
            if(($origin!==null&&$origin!=='https://celebritte.com')||($site!==null&&!in_array($site,$method==='POST'?['same-origin']:['same-origin','none'],true)))return GuestEventResponse::error(403);
            $cookie=$server['HTTP_COOKIE']??'';$peer=$server['REMOTE_ADDR']??null;
            if(!is_string($cookie)||!is_string($peer)||@inet_pton($peer)===false)return GuestEventResponse::error(400);
            $baseToken=SessionTransport::readCookie($cookie,SessionTransport::SESSION);
            if($baseToken===null)return GuestEventResponse::error(403);
            $adminToken=SessionTransport::readCookie($cookie,SessionTransport::ADMIN);
            if(!in_array($op,['challenge','elevate'],true)&&$adminToken===null)return GuestEventResponse::error(403);
            $base=Credentials::tokenDigest($baseToken);$admin=$adminToken===null?null:Credentials::tokenDigest($adminToken);
            if(!is_resource($input)||get_resource_type($input)!=='stream'||$now<1||$now>253402300799)return GuestEventResponse::error(503);
            if($method==='GET'){
                $byte=@fread($input,1);if($byte===false||($byte===''&&!feof($input)))return GuestEventResponse::error(503);
                if($byte!==''||!in_array($server['CONTENT_LENGTH']??'0',['','0'],true))return GuestEventResponse::error(400);
                if(!$this->quota->allow('read',$peer,$base))return GuestEventResponse::error(429);
                if($op==='challenge')return GuestEventResponse::project(['csrf'=>$this->transport->csrf(SessionTransport::SESSION,$baseToken,'admin_elevate',$now),'logoutCsrf'=>$adminToken===null?null:$this->transport->csrf(SessionTransport::ADMIN,$adminToken,'admin_logout',$now)]);
                $result=match($op){
                    'offers'=>$this->backend->offers($admin,$base,$cursor),
                    'users'=>$this->backend->users($admin,$base,$cursor),
                    'events'=>$this->backend->events($admin,$base,$cursor),
                    'audit'=>$this->backend->audit($admin,$base,$cursor),
                    'rights'=>$this->backend->freeRights($admin,$base,$parts[1],$parts[2],$parts[3]??null),
                    default=>$this->backend->prices($admin,$base,$cursor),
                };
                if($result===null)return GuestEventResponse::error(403);
                // Read-only audit/support projections do not receive mutation tokens.
                $result['csrf']=$moderation&&($op==='audit'||($result['canWrite']??false)!==true)?null:$this->transport->csrf(SessionTransport::ADMIN,$adminToken,$moderation?'admin_moderation_mutation':($op==='offers'?'admin_offers_mutation':'admin_prices_mutation'),$now);
                return GuestEventResponse::project($result);
            }
            $name=$op==='elevate'?SessionTransport::SESSION:SessionTransport::ADMIN;$binding=$op==='elevate'?$baseToken:$adminToken;
            $action=match($op){'elevate'=>'admin_elevate','logout'=>'admin_logout','user-change','event-withdraw','free-revoke'=>'admin_moderation_mutation','coupon-create','campaign-create','offer-availability','free-switch'=>'admin_offers_mutation',default=>'admin_prices_mutation'};
            $csrf=$server['HTTP_X_CELEBRITTE_CSRF']??null;
            if(!is_string($csrf)||!$this->transport->permits('POST',$origin,$site,$name,$binding,$action,$csrf,$now))return GuestEventResponse::error(403);
            if(($server['CONTENT_TYPE']??null)!=='application/json')return GuestEventResponse::error(415);
            $length=$server['CONTENT_LENGTH']??null;if($length===null)return GuestEventResponse::error(411);
            if(!is_string($length)||!preg_match('/\A[1-9][0-9]{0,8}\z/D',$length))return GuestEventResponse::error(400);
            if((int)$length>16384)return GuestEventResponse::error(413);
            // Elevation uses a tighter quota before lookup and another per-account quota before password verification.
            if($op!=='elevate'&&!$this->quota->allow('write',$peer,$base))return GuestEventResponse::error(429);
            $body=@stream_get_contents($input,16385);if($body===false)return GuestEventResponse::error(503);
            if(strlen($body)>16384)return GuestEventResponse::error(413);if(strlen($body)!==(int)$length)return GuestEventResponse::error(400);
            try{
                $v=json_decode($body,false,8,JSON_THROW_ON_ERROR);
                if(!$v instanceof \stdClass||$body!==json_encode($v,JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_LINE_TERMINATORS))return GuestEventResponse::error(400);
                $keys=array_keys(get_object_vars($v));
                if($op==='elevate'){
                    if($keys!==['password','code']||!is_string($v->password)||strlen($v->password)<1||strlen($v->password)>1024||!is_string($v->code)||!preg_match('/\A[0-9]{6}\z/D',$v->code))return GuestEventResponse::error(400);
                    $result=$this->backend->elevate($base,$v->password,$v->code,$peer);
                    if($result===null)return GuestEventResponse::error(403);
                    $ttl=($result['expiresAt']??0)-$now;
                    if(!is_int($ttl)||$ttl<1||$ttl>900||!is_string($result['token']??null))return GuestEventResponse::error(503);
                    return GuestEventResponse::redeemed(SessionTransport::cookie(SessionTransport::ADMIN,$result['token'],$ttl));
                }
                if($op==='logout'){
                    if($keys!==[])return GuestEventResponse::error(400);
                    $this->backend->revoke($admin,$base);
                    return GuestEventResponse::redeemed(SessionTransport::clear(SessionTransport::ADMIN));
                }
                if($op==='create'){
                    if($keys!==['id','plan','baseMinor','taxBps','durationDays','validFrom','validUntil','addons','freeAllowed','reason']||!is_string($v->id)||!is_string($v->plan)||!is_int($v->baseMinor)||!is_int($v->taxBps)||!is_int($v->durationDays)||!is_int($v->validFrom)||!is_int($v->validUntil)||!$v->addons instanceof \stdClass||!is_bool($v->freeAllowed)||!is_string($v->reason))return GuestEventResponse::error(400);
                    $addons=[];
                    foreach(get_object_vars($v->addons) as $code=>$terms){
                        if(!$terms instanceof \stdClass||array_keys(get_object_vars($terms))!==['minor','max'])return GuestEventResponse::error(400);
                        $addons[$code]=get_object_vars($terms);
                    }
                    $price=new PriceVersion($v->id,$v->plan,'AR','ARS',$v->baseMinor,$v->taxBps,$v->durationDays,$v->validFrom,$v->validUntil,$addons);
                    $result=$this->backend->create($admin,$base,$price,$v->freeAllowed,$v->reason);
                }elseif($op==='free-revoke'){
                    if($keys!==['workspace','event','id','reason']||!is_string($v->workspace)||!is_string($v->event)||!is_string($v->id)||!is_string($v->reason))return GuestEventResponse::error(400);
                    foreach([$v->workspace,$v->event,$v->id] as $id)AdminModeration::id($id);AdminOfferTerms::reason($v->reason);
                    $result=$this->backend->revokeFree($admin,$base,$v->workspace,$v->event,$v->id,$v->reason);
                }elseif($op==='user-change'){
                    if($keys!==['id','version','action','reason']||!is_string($v->id)||!is_string($v->version)||!is_string($v->action)||!is_string($v->reason))return GuestEventResponse::error(400);
                    AdminModeration::id($v->id);AdminModeration::version($v->version);AdminModeration::transition('ACTIVE',$v->action);AdminOfferTerms::reason($v->reason);
                    $result=$this->backend->changeUser($admin,$base,$v->id,$v->version,$v->action,$v->reason);
                }elseif($op==='event-withdraw'){
                    if($keys!==['workspace','id','version','reason']||!is_string($v->workspace)||!is_string($v->id)||!is_string($v->version)||!is_string($v->reason))return GuestEventResponse::error(400);
                    AdminModeration::id($v->workspace);AdminModeration::id($v->id);AdminModeration::version($v->version);AdminOfferTerms::reason($v->reason);
                    $result=$this->backend->withdrawEvent($admin,$base,$v->workspace,$v->id,$v->version,$v->reason);
                }elseif($op==='coupon-create'){
                    if($keys!==['id','price','kind','value','expiresAt','maxUses','reason']||!is_string($v->id)||!is_string($v->price)||!is_string($v->kind)||!is_int($v->value)||!is_int($v->expiresAt)||!is_int($v->maxUses)||!is_string($v->reason))return GuestEventResponse::error(400);
                    $result=$this->backend->createCoupon($admin,$base,new AdminCoupon($v->id,$v->price,$v->kind,$v->value,$v->expiresAt,$v->maxUses),$v->reason);
                }elseif($op==='campaign-create'){
                    if($keys!==['id','price','validFrom','validUntil','maxGrants','maxPerWorkspace','reason']||!is_string($v->id)||!is_string($v->price)||!is_int($v->validFrom)||!is_int($v->validUntil)||!is_int($v->maxGrants)||!is_int($v->maxPerWorkspace)||!is_string($v->reason))return GuestEventResponse::error(400);
                    $result=$this->backend->createCampaign($admin,$base,new AdminFreeCampaign($v->id,$v->price,$v->validFrom,$v->validUntil,$v->maxGrants,$v->maxPerWorkspace),$v->reason);
                }elseif($op==='offer-availability'){
                    if($keys!==['kind','price','id','version','expected','enabled','reason']||!is_string($v->kind)||!in_array($v->kind,['coupon','campaign'],true)||!is_string($v->price)||!is_string($v->id)||!is_string($v->version)||!is_bool($v->expected)||!is_bool($v->enabled)||!is_string($v->reason))return GuestEventResponse::error(400);
                    PriceQuote::identifier($v->price);PriceQuote::identifier($v->id);AdminOfferTerms::version($v->version);
                    $result=$this->backend->offerAvailability($admin,$base,$v->kind,$v->price,$v->id,$v->version,$v->expected,$v->enabled,$v->reason);
                }elseif($op==='free-switch'){
                    if($keys!==['version','expected','enabled','reason']||!is_string($v->version)||!is_bool($v->expected)||!is_bool($v->enabled)||!is_string($v->reason))return GuestEventResponse::error(400);
                    AdminOfferTerms::version($v->version);$result=$this->backend->globalFree($admin,$base,$v->version,$v->expected,$v->enabled,$v->reason);
                }else{
                    if($keys!==['id','version','expected','enabled','reason']||!is_string($v->id)||!is_string($v->version)||!preg_match('/\A[1-9][0-9]{0,17}\z/D',$v->version)||!is_bool($v->expected)||!is_bool($v->enabled)||!is_string($v->reason))return GuestEventResponse::error(400);
                    PriceQuote::identifier($v->id);
                    $result=$this->backend->availability($admin,$base,$v->id,$v->version,$v->expected,$v->enabled,$v->reason);
                }
            }catch(\InvalidArgumentException|\JsonException){return GuestEventResponse::error(400);}
            if(in_array($result['result']??null,['CREATED','SAVED','UNCHANGED','ALREADY_REVOKED'],true))return GuestEventResponse::project($result);
            return match($result['result']??null){'DENIED','PROTECTED'=>GuestEventResponse::error(403),'NOT_FOUND'=>GuestEventResponse::error(404),'CONFLICT','EXPIRED','OVERLAP','LIMIT','INVALID_TERMS','INVALID_STATE'=>GuestEventResponse::error(409),default=>GuestEventResponse::error(503)};
        }catch(AdminStepUpRequired){return GuestEventResponse::error(403);}catch(AdminThrottled){return GuestEventResponse::error(429);}catch(\Throwable){return GuestEventResponse::error(503);}
    }
}
