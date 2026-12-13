<?php
declare(strict_types=1);
namespace Celebritte\Http;

use Celebritte\Billing\{PdoBillingOwnerRead,PdoBillingCheckout,MercadoPagoDispatch,PdoFreePublication,PriceQuote};
use Celebritte\Security\{SessionTransport,OrganizerThrottle};

interface OwnerBillingBackend
{
    public function read(string $digest,string $workspace,string $event):?array;
    public function create(string $digest,string $workspace,string $event,string $request,string $price,array $selection,?string $coupon):array;
    public function cancel(string $digest,string $workspace,string $event,string $order):array;
    public function dispatch(string $digest,string $workspace,string $event,string $order,int $now):array;
}
interface OwnerFreeBillingBackend
{
    public function grantFree(string $digest,string $workspace,string $event,string $order):array;
}
final readonly class PdoOwnerBillingBackend implements OwnerBillingBackend,OwnerFreeBillingBackend
{
    public function __construct(private PdoBillingOwnerRead $reader,private PdoBillingCheckout $checkout,private ?MercadoPagoDispatch $dispatcher,private ?PdoFreePublication $free=null) {}
    public function read(string $digest,string $workspace,string $event):?array{return $this->reader->read($digest,$workspace,$event);}
    public function create(string $digest,string $workspace,string $event,string $request,string $price,array $selection,?string $coupon):array{return $this->checkout->create($digest,$workspace,$event,$request,$price,$selection,$coupon);}
    public function cancel(string $digest,string $workspace,string $event,string $order):array{return $this->checkout->cancelDraft($digest,$workspace,$event,$order);}
    public function dispatch(string $digest,string $workspace,string $event,string $order,int $now):array{return $this->dispatcher===null?['result'=>'PROVIDER_DISABLED']:$this->dispatcher->start($digest,$workspace,$event,$order,$now);}
    public function grantFree(string $digest,string $workspace,string $event,string $order):array{return ['result'=>$this->free===null?'DISABLED':$this->free->grant($digest,$workspace,$event,$order)];}
}

/** Owner-only billing sandbox. No state from a redirect is accepted as payment evidence. */
final class OwnerBillingRouter
{
    private const ACTION='owner_billing_mutation';
    public function __construct(private readonly OwnerBillingBackend $backend,private readonly SessionTransport $transport,private readonly OrganizerThrottle $quota) {}
    public function route(#[\SensitiveParameter] array $server,#[\SensitiveParameter] mixed $input,int $now):GuestEventResponse
    {
        try{
            if(($server['HTTPS']??null)!=='on'||($server['HTTP_HOST']??null)!=='celebritte.com')return GuestEventResponse::error(403);
            foreach($server as $key=>$value)if(is_string($key)&&(str_starts_with($key,'HTTP_X_FORWARDED_')||in_array($key,['HTTP_FORWARDED','HTTP_X_REAL_IP','HTTP_X_HTTP_METHOD_OVERRIDE','HTTP_X_METHOD_OVERRIDE','HTTP_TRANSFER_ENCODING','HTTP_CONTENT_ENCODING','CONTENT_ENCODING'],true)))return GuestEventResponse::error(400);
            $uri=$server['REQUEST_URI']??null;
            if(!is_string($uri)||!preg_match('~\A/owner-billing-lab/([0-9a-f]{32})/([0-9a-f]{32})/(overview|create|cancel|dispatch|grant-free)\z~D',$uri,$p))return GuestEventResponse::error(404);
            [$w,$e,$op]=[$p[1],$p[2],$p[3]];$method=$op==='overview'?'GET':'POST';
            if(($server['REQUEST_METHOD']??null)!==$method)return GuestEventResponse::error(405,$method);
            $origin=$server['HTTP_ORIGIN']??null;$site=$server['HTTP_SEC_FETCH_SITE']??null;
            if(($origin!==null&&$origin!=='https://celebritte.com')||($site!==null&&!in_array($site,$method==='POST'?['same-origin']:['same-origin','none'],true)))return GuestEventResponse::error(403);
            $cookie=$server['HTTP_COOKIE']??'';$peer=$server['REMOTE_ADDR']??null;
            if(!is_string($cookie)||!is_string($peer)||@inet_pton($peer)===false)return GuestEventResponse::error(400);
            $token=SessionTransport::readCookie($cookie,SessionTransport::SESSION);if($token===null)return GuestEventResponse::error(403);
            $digest=hash('sha256',$token,true);
            if(!is_resource($input)||get_resource_type($input)!=='stream'||$now<1||$now>253402300799)return GuestEventResponse::error(503);
            if($method==='GET'){
                $byte=@fread($input,1);if($byte===false||($byte===''&&!feof($input)))return GuestEventResponse::error(503);
                if($byte!==''||!in_array($server['CONTENT_LENGTH']??'0',['','0'],true))return GuestEventResponse::error(400);
                if(!$this->quota->allow('GET',$peer,$digest))return GuestEventResponse::error(429);
                $out=$this->backend->read($digest,$w,$e);if($out===null)return GuestEventResponse::error(404);
                $out['csrf']=$this->transport->csrf(SessionTransport::SESSION,$token,self::ACTION,$now);return GuestEventResponse::project($out);
            }
            $csrf=$server['HTTP_X_CELEBRITTE_CSRF']??null;
            if(!is_string($csrf)||!$this->transport->permits('POST',$origin,$site,SessionTransport::SESSION,$token,self::ACTION,$csrf,$now))return GuestEventResponse::error(403);
            if(($server['CONTENT_TYPE']??null)!=='application/json')return GuestEventResponse::error(415);
            $length=$server['CONTENT_LENGTH']??null;if($length===null)return GuestEventResponse::error(411);if(!is_string($length)||!preg_match('/\A[1-9][0-9]{0,8}\z/D',$length))return GuestEventResponse::error(400);if((int)$length>4096)return GuestEventResponse::error(413);
            if(!$this->quota->allow('POST',$peer,$digest))return GuestEventResponse::error(429);
            $body=@stream_get_contents($input,4097);if($body===false)return GuestEventResponse::error(503);if(strlen($body)>4096)return GuestEventResponse::error(413);if(strlen($body)!==(int)$length)return GuestEventResponse::error(400);
            try{$f=json_decode($body,false,8,JSON_THROW_ON_ERROR);if(!$f instanceof \stdClass||json_encode($f,JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES)!==$body)return GuestEventResponse::error(400);$fields=get_object_vars($f);
                if($op==='create'){
                    if(array_keys($fields)!==['requestKey','priceId','selection','couponId']||!is_string($f->requestKey)||!is_string($f->priceId)||!$f->selection instanceof \stdClass||($f->couponId!==null&&!is_string($f->couponId)))return GuestEventResponse::error(400);
                    PriceQuote::identifier($f->requestKey);PriceQuote::identifier($f->priceId);if($f->couponId!==null)PriceQuote::identifier($f->couponId);
                    $selection=get_object_vars($f->selection);if(count($selection)>50)return GuestEventResponse::error(400);
                    foreach($selection as $code=>$qty){if(!is_string($code)||!is_int($qty)||$qty<1||$qty>100)return GuestEventResponse::error(400);PriceQuote::code($code);}
                    $out=$this->backend->create($digest,$w,$e,$f->requestKey,$f->priceId,$selection,$f->couponId);
                }else{
                    if(array_keys($fields)!==['orderId']||!is_string($f->orderId))return GuestEventResponse::error(400);PriceQuote::identifier($f->orderId);
                    $out=match($op){
                        'cancel'=>$this->backend->cancel($digest,$w,$e,$f->orderId),
                        'grant-free'=>$this->backend instanceof OwnerFreeBillingBackend?$this->backend->grantFree($digest,$w,$e,$f->orderId):['result'=>'DISABLED'],
                        default=>$this->backend->dispatch($digest,$w,$e,$f->orderId,$now),
                    };
                }
            }catch(\InvalidArgumentException|\JsonException){return GuestEventResponse::error(400);}
            $result=$out['result']??null;
            if(in_array($result,['CREATED','EXISTING','CANCELLED','ALREADY_CANCELLED','READY','RECONCILE','FREE_GRANTED','ALREADY_GRANTED'],true))return GuestEventResponse::project($out);
            return match($result){'DENIED'=>GuestEventResponse::error(404),'PROVIDER_DISABLED'=>GuestEventResponse::error(503),'CONFLICT','OPEN_ORDER','PRICE_UNAVAILABLE','COUPON_UNAVAILABLE','INVALID_QUOTE','NOT_CANCELLABLE','NOT_DISPATCHABLE','QUOTE_EXPIRED','FREE_REQUIRES_INTERNAL_GRANT','FREE_UNAVAILABLE','DISABLED','POLICY_UNAVAILABLE','NOT_FREE','NOT_GRANTABLE','LIMIT'=>GuestEventResponse::error(409),default=>GuestEventResponse::error(503)};
        }catch(\Throwable){return GuestEventResponse::error(503);}
    }
}
