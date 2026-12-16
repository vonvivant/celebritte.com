<?php
declare(strict_types=1);
namespace Celebritte\Http;

use Celebritte\Infrastructure\PublicationLabRoutes;
use Celebritte\Security\{SessionTransport,UnsubscribeThrottle};

/** Private mounting boundary. The public index never calls this class. */
final class PublicationLabEntry
{
    /** Restricted mounting has no broad factory, including when a specific capability is absent. */
    public static function dispatchRestricted(bool $enabled,#[\SensitiveParameter] array $server,#[\SensitiveParameter] mixed $input,int $now,?callable $publicFactory=null,?callable $guestFactory=null,?callable $ownerFactory=null,?callable $pageLoader=null,?UnsubscribeThrottle $unsubscribeQuota=null,?callable $unsubscribeFactory=null):GuestEventResponse
    {
        return self::dispatch($enabled,$server,$input,$now,static fn()=>null,$pageLoader,$unsubscribeQuota,$unsubscribeFactory,$publicFactory,$guestFactory,$ownerFactory);
    }

    /** Compatibility with explicit broad-credential test fixtures only. */
    public static function dispatch(bool $enabled,#[\SensitiveParameter] array $server,#[\SensitiveParameter] mixed $input,int $now,callable $factory,?callable $pageLoader=null,?UnsubscribeThrottle $unsubscribeQuota=null,?callable $unsubscribeFactory=null,?callable $publicFactory=null,?callable $guestFactory=null,?callable $ownerFactory=null): GuestEventResponse
    {
        if (!$enabled) return GuestEventResponse::error(503);
        try {
            if (($server['HTTPS']??null)!=='on'||($server['HTTP_HOST']??null)!=='celebritte.com') return GuestEventResponse::error(403);
            foreach ($server as $key=>$value) if (is_string($key)&&(str_starts_with($key,'HTTP_X_FORWARDED_')||in_array($key,['HTTP_FORWARDED','HTTP_X_REAL_IP','HTTP_X_HTTP_METHOD_OVERRIDE','HTTP_X_METHOD_OVERRIDE','HTTP_TRANSFER_ENCODING','HTTP_CONTENT_ENCODING','CONTENT_ENCODING'],true))) return GuestEventResponse::error(400);
            if (($server['REQUEST_URI']??null)===OrganizerUnsubscribeLab::PATH) {
                if ($unsubscribeQuota===null||$unsubscribeFactory===null) return GuestEventResponse::error(404);
                return OrganizerUnsubscribeLab::dispatch(true,$server,$input,$unsubscribeQuota,$unsubscribeFactory);
            }
            $uri=$server['REQUEST_URI']??null;$method=$server['REQUEST_METHOD']??null;
            if (!is_string($uri)) return GuestEventResponse::error(404);
            $page=preg_match('~\A/(guest-view-lab|owner-publication-panel-lab|owner-studio-lab)/[0-9a-f]{32}/[0-9a-f]{32}\z~D',$uri,$p)===1;
            $public=!$page&&preg_match('~\A/public-event-lab/[a-z0-9-]{3,30}/[a-z0-9-]{1,80}(?:/qr\.png|/calendar\.ics|/card/(?:artwork|artwork-print|artwork-portrait|artwork-square|artwork-print-landscape|artwork-print-portrait|digital-portrait|digital-square|print-landscape|print-portrait|print-postcard)(?:/download\.(?:pdf|png|jpg))?)?\z~D',$uri)===1;
            $guest=!$page&&!$public&&preg_match('~\A/guest-event-lab/[0-9a-f]{32}/[0-9a-f]{32}(/redeem|/leave|/rsvp|/mail-consent|/details|/agenda\.ics|/calendar\.ics|/card/artwork(?:-(?:portrait|square)(?:/download\.(?:pdf|png|jpg))?)?|/inbox(?:/page/([1-9]))?)?\z~D',$uri,$g)===1;
            $owner=!$page&&!$public&&!$guest&&preg_match('~\A/owner-publication-lab/[0-9a-f]{32}/[0-9a-f]{32}/(grants|draft|history|restore|issue|revoke|publish|unpublish|deliver|recover-mail|timing)\z~D',$uri,$o)===1;
            if (!$page&&!$public&&!$guest&&!$owner) return GuestEventResponse::error(404);
            $allowed=($page||$public)?['GET']:($guest?(in_array($g[1]??null,['/rsvp','/inbox','/mail-consent'],true)?['GET','POST']:(isset($g[2])||str_starts_with($g[1]??'','/card/artwork')||in_array($g[1]??null,['/details','/agenda.ics','/calendar.ics'],true)?['GET']:(isset($g[1])?['POST']:['GET']))):match($o[1]){'grants','history'=>['GET'],'draft','timing'=>['GET','POST'],default=>['POST']});
            if (!in_array($method,$allowed,true)) return GuestEventResponse::error(405,implode(', ',$allowed));
            $origin=$server['HTTP_ORIGIN']??null;$site=$server['HTTP_SEC_FETCH_SITE']??null;
            // Page shells are safe to navigate from a message or another site; only API reads/mutations enforce same-origin metadata.
            if (!$page&&!$public&&(($origin!==null&&$origin!=='https://celebritte.com')||($site!==null&&!in_array($site,$method==='POST'?['same-origin']:['same-origin','none'],true))||($method==='POST'&&$origin!=='https://celebritte.com'))) return GuestEventResponse::error(403);
            $peer=$server['REMOTE_ADDR']??null;if (!is_string($peer)||@inet_pton($peer)===false) return GuestEventResponse::error(400);
            if (!is_resource($input)||get_resource_type($input)!=='stream'||$now<1||$now>253402300799) return GuestEventResponse::error(503);
            if ($owner||($page&&$p[1]!=='guest-view-lab')) {
                $cookie=$server['HTTP_COOKIE']??'';if (!is_string($cookie)||SessionTransport::readCookie($cookie,SessionTransport::SESSION)===null) return GuestEventResponse::error(403);
            }
            if ($page) {
                $byte=@fread($input,1);if ($byte===false||($byte===''&&!feof($input))) return GuestEventResponse::error(503);
                if ($byte!==''||!in_array($server['CONTENT_LENGTH']??'0',['','0'],true)) return GuestEventResponse::error(400);
                // Fixed trusted file selector only. The shell has no event data or bearer; API requests authorize independently.
                $name=match($p[1]){'guest-view-lab'=>'guest-view.html','owner-studio-lab'=>'pilot.html',default=>'publication.html'};
                $html=$pageLoader===null?@file_get_contents(__DIR__.'/../../studio/'.$name,false,null,0,524289):$pageLoader($name);
                if (!is_string($html)||strlen($html)>524288||substr_count($html,'data-lab-path=""')!==1) return GuestEventResponse::error(503);
                $studio=$p[1]==='owner-studio-lab';
                if ($studio) {
                    // The offline pilot keeps connect-src none. Only this fixed private shell may reach the same-origin draft API.
                    if (substr_count($html,"connect-src 'none'")!==1) return GuestEventResponse::error(503);
                    $html=str_replace("connect-src 'none'","connect-src 'self'",$html);
                }
                return GuestEventResponse::page(str_replace('data-lab-path=""','data-lab-path="'.$uri.'"',$html),$studio||$p[1]==='guest-view-lab');
            }
            // A separately provisioned public reader must not initialize or fall back to the writer.
            if($public&&$publicFactory!==null){
                $router=$publicFactory();
                return $router instanceof PublicEventRouter?$router->route($server,$input):GuestEventResponse::error(503);
            }
            // A dedicated guest mount never opens or falls back to owner credentials.
            if($guest&&$guestFactory!==null){
                $router=$guestFactory();
                return $router instanceof GuestEventRouter?$router->route($server,$input,$now):GuestEventResponse::error(503);
            }
            if($owner&&$ownerFactory!==null){
                $router=$ownerFactory();
                return $router instanceof OwnerPublicationRouter?$router->route($server,$input,$now):GuestEventResponse::error(503);
            }
            $routes=$factory();if (!$routes instanceof PublicationLabRoutes) return GuestEventResponse::error(503);
            if ($public) return $routes->public?->route($server,$input)??GuestEventResponse::error(404);
            return ($guest?$routes->guest:$routes->owner)->route($server,$input,$now);
        } catch (\Throwable) {return GuestEventResponse::error(503);}
    }
}
