<?php
declare(strict_types=1);
namespace Celebritte\Http;

use Celebritte\Security\SessionTransport;

/** Private mount. Disabled before any factory or I/O, no new public entry point. */
final class AdminLabEntry
{
    public static function dispatch(bool $enabled,#[\SensitiveParameter] array $server,#[\SensitiveParameter] mixed $input,int $now,callable $factory,?callable $loader=null):GuestEventResponse
    {
        if(!$enabled)return GuestEventResponse::error(503);
        try{
            if(($server['HTTPS']??null)!=='on'||($server['HTTP_HOST']??null)!=='celebritte.com')return GuestEventResponse::error(403);
            foreach($server as $key=>$v)if(is_string($key)&&(str_starts_with($key,'HTTP_X_FORWARDED_')||in_array($key,['HTTP_FORWARDED','HTTP_X_REAL_IP','HTTP_X_HTTP_METHOD_OVERRIDE','HTTP_X_METHOD_OVERRIDE','HTTP_TRANSFER_ENCODING','HTTP_CONTENT_ENCODING','CONTENT_ENCODING'],true)))return GuestEventResponse::error(400);
            $uri=$server['REQUEST_URI']??null;$panel=$uri==='/admin-panel-lab';
            if(!$panel&&(!is_string($uri)||!preg_match('~\A/admin-lab/(challenge|elevate|logout|prices(?:/[0-9a-f]{32})?|offers/[0-9a-f]{32}|create|availability|coupon-create|campaign-create|offer-availability|free-switch|users(?:/[0-9a-f]{32})?|events(?:/[0-9a-f]{32})?|audit(?:/[0-9a-f]{32})?|user-change|event-withdraw|rights/[0-9a-f]{32}/[0-9a-f]{32}(?:/[0-9a-f]{32})?|free-revoke)\z~D',$uri,$m)))return GuestEventResponse::error(404);
            $method=($panel||in_array(explode('/',$m[1])[0],['challenge','prices','offers','users','events','audit','rights'],true))?'GET':'POST';
            if(($server['REQUEST_METHOD']??null)!==$method)return GuestEventResponse::error(405,$method);
            $cookie=$server['HTTP_COOKIE']??'';if(!is_string($cookie)||SessionTransport::readCookie($cookie,SessionTransport::SESSION)===null)return GuestEventResponse::error(403);
            if(!$panel&&!in_array($m[1],['challenge','elevate'],true)&&SessionTransport::readCookie($cookie,SessionTransport::ADMIN)===null)return GuestEventResponse::error(403);
            $peer=$server['REMOTE_ADDR']??null;if(!is_string($peer)||@inet_pton($peer)===false)return GuestEventResponse::error(400);
            if(!is_resource($input)||get_resource_type($input)!=='stream'||$now<1||$now>253402300799)return GuestEventResponse::error(503);
            if(!$panel){
                $origin=$server['HTTP_ORIGIN']??null;$site=$server['HTTP_SEC_FETCH_SITE']??null;
                if(($origin!==null&&$origin!=='https://celebritte.com')||($method==='POST'&&$origin!=='https://celebritte.com')||($site!==null&&!in_array($site,$method==='POST'?['same-origin']:['same-origin','none'],true)))return GuestEventResponse::error(403);
                $router=$factory();if(!$router instanceof AdminLabRouter)return GuestEventResponse::error(503);
                return $router->route($server,$input,$now);
            }
            $byte=@fread($input,1);if($byte===false||($byte===''&&!feof($input)))return GuestEventResponse::error(503);
            if($byte!==''||!in_array($server['CONTENT_LENGTH']??'0',['','0'],true))return GuestEventResponse::error(400);
            $html=$loader===null?@file_get_contents(__DIR__.'/../../studio/admin.html',false,null,0,524289):$loader('admin.html');
            if(!is_string($html)||strlen($html)>524288||substr_count($html,'data-admin-lab=""')!==1)return GuestEventResponse::error(503);
            return GuestEventResponse::page(str_replace('data-admin-lab=""','data-admin-lab="enabled"',$html));
        }catch(\Throwable){return GuestEventResponse::error(503);}
    }
}
