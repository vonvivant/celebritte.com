<?php
declare(strict_types=1);
namespace Celebritte\Http;

use Celebritte\Infrastructure\BillingLabRoutes;
use Celebritte\Billing\MercadoPagoWebhook;
use Celebritte\Security\SessionTransport;

/** Explicit private sandbox mount; production index does not load this entry. */
final class BillingLabEntry
{
    /** A missing owner or webhook capability cannot initialize a shared credential. */
    public static function dispatchRestricted(bool $enabled,#[\SensitiveParameter] array $server,#[\SensitiveParameter] mixed $input,int $now,?callable $ownerFactory=null,?callable $webhookFactory=null,?MercadoPagoWebhook $preflightVerifier=null,?callable $loader=null):GuestEventResponse
    {
        return self::dispatch($enabled,$server,$input,$now,static fn()=>null,$loader,$preflightVerifier,$webhookFactory,$ownerFactory);
    }

    /** Compatibility with explicit broad-credential test fixtures only. */
    public static function dispatch(bool $enabled,#[\SensitiveParameter] array $server,#[\SensitiveParameter] mixed $input,int $now,callable $factory,?callable $loader=null,?MercadoPagoWebhook $preflightVerifier=null,?callable $webhookFactory=null,?callable $ownerFactory=null):GuestEventResponse
    {
        if(!$enabled)return GuestEventResponse::error(503);
        try{
            if(($server['HTTPS']??null)!=='on'||($server['HTTP_HOST']??null)!=='celebritte.com')return GuestEventResponse::error(403);
            foreach($server as $key=>$value)if(is_string($key)&&(str_starts_with($key,'HTTP_X_FORWARDED_')||in_array($key,['HTTP_FORWARDED','HTTP_X_REAL_IP','HTTP_X_HTTP_METHOD_OVERRIDE','HTTP_X_METHOD_OVERRIDE','HTTP_TRANSFER_ENCODING','HTTP_CONTENT_ENCODING','CONTENT_ENCODING'],true)))return GuestEventResponse::error(400);
            $uri=$server['REQUEST_URI']??null;if(!is_string($uri))return GuestEventResponse::error(404);
            $panel=preg_match('~\A/owner-billing-panel-lab/[0-9a-f]{32}/[0-9a-f]{32}\z~D',$uri)===1;
            $owner=preg_match('~\A/owner-billing-lab/[0-9a-f]{32}/[0-9a-f]{32}/(overview|create|cancel|dispatch|grant-free)\z~D',$uri,$m)===1;
            $hook=preg_match('~\A/mercadopago-webhook-lab\?(?:data\.id=([1-9][0-9]{0,19})&type=payment|type=payment&data\.id=([1-9][0-9]{0,19}))\z~D',$uri,$hookMatch)===1;
            if(!$panel&&!$owner&&!$hook)return GuestEventResponse::error(404);
            $method=($panel||($owner&&$m[1]==='overview'))?'GET':'POST';
            if(($server['REQUEST_METHOD']??null)!==$method)return GuestEventResponse::error(405,$method);
            if($owner){$origin=$server['HTTP_ORIGIN']??null;$site=$server['HTTP_SEC_FETCH_SITE']??null;if(($origin!==null&&$origin!=='https://celebritte.com')||($method==='POST'&&$origin!=='https://celebritte.com')||($site!==null&&!in_array($site,$method==='POST'?['same-origin']:['same-origin','none'],true)))return GuestEventResponse::error(403);}
            $peer=$server['REMOTE_ADDR']??null;if(!is_string($peer)||@inet_pton($peer)===false)return GuestEventResponse::error(400);
            if(!is_resource($input)||get_resource_type($input)!=='stream'||$now<1||$now>253402300799)return GuestEventResponse::error(503);
            if($panel||$owner){$cookie=$server['HTTP_COOKIE']??'';if(!is_string($cookie)||SessionTransport::readCookie($cookie,SessionTransport::SESSION)===null)return GuestEventResponse::error(403);}
            if($panel){
                $byte=@fread($input,1);if($byte===false||($byte===''&&!feof($input)))return GuestEventResponse::error(503);if($byte!==''||!in_array($server['CONTENT_LENGTH']??'0',['','0'],true))return GuestEventResponse::error(400);
                $html=$loader===null?@file_get_contents(__DIR__.'/../../studio/billing.html',false,null,0,524289):$loader('billing.html');
                if(!is_string($html)||strlen($html)>524288||substr_count($html,'data-lab-path=""')!==1)return GuestEventResponse::error(503);
                return GuestEventResponse::page(str_replace('data-lab-path=""','data-lab-path="'.$uri.'"',$html));
            }
            // The trusted mount must obtain this verifier from private sandbox config, before the DB factory.
            if($hook){
                if($preflightVerifier===null)return GuestEventResponse::error(503);
                $rid=$server['HTTP_X_REQUEST_ID']??null;$sig=$server['HTTP_X_SIGNATURE']??null;
                if(!is_string($rid)||!is_string($sig))return GuestEventResponse::error(403);
                try{$preflightVerifier->verify($hookMatch[1]!==''?$hookMatch[1]:$hookMatch[2],$rid,$sig,$now);}catch(\InvalidArgumentException){return GuestEventResponse::error(403);}
                $length=$server['CONTENT_LENGTH']??null;
                if(!is_string($length)||!preg_match('/\A[1-9][0-9]{0,8}\z/D',$length))return GuestEventResponse::error(400);
                if((int)$length>16384)return GuestEventResponse::error(413);
                if(!in_array($server['CONTENT_TYPE']??null,['application/json','application/json; charset=utf-8','application/json;charset=UTF-8'],true))return GuestEventResponse::error(415);
            }
            // No owner checkout credential or provider POST transport is needed for receipt intake.
            if($hook&&$webhookFactory!==null){
                $router=$webhookFactory();
                if(!$router instanceof MercadoPagoWebhookRouter)return GuestEventResponse::error(503);
                return GuestEventResponse::error($router->route($server,$input,$now));
            }
            if($owner&&$ownerFactory!==null){
                $router=$ownerFactory();
                if(!$router instanceof OwnerBillingRouter)return GuestEventResponse::error(503);
                return $router->route($server,$input,$now);
            }
            $routes=$factory();if(!$routes instanceof BillingLabRoutes)return GuestEventResponse::error(503);
            if($owner)return $routes->owner->route($server,$input,$now);
            $status=$routes->webhook?->route($server,$input,$now)??503;
            return GuestEventResponse::error($status);
        }catch(\Throwable){return GuestEventResponse::error(503);}
    }
}
