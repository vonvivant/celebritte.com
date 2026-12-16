<?php
declare(strict_types=1);
namespace Celebritte\Http;

/** Disabled before provider/DB construction; no public index inclusion. */
final class OidcLabEntry
{
    public static function dispatch(bool $enabled,#[\SensitiveParameter] array $server,#[\SensitiveParameter] mixed $input,string $locale,int $now,callable $factory):OidcWire
    {
        if(!$enabled)return OidcWire::reject(503);
        try{
            if(($server['HTTPS']??null)!=='on'||($server['HTTP_HOST']??null)!=='celebritte.com')return OidcWire::reject(403);
            foreach($server as $key=>$v)if(is_string($key)&&(str_starts_with($key,'HTTP_X_FORWARDED_')||in_array($key,['HTTP_FORWARDED','HTTP_X_REAL_IP','HTTP_X_HTTP_METHOD_OVERRIDE','HTTP_X_METHOD_OVERRIDE','HTTP_TRANSFER_ENCODING','HTTP_CONTENT_ENCODING','CONTENT_ENCODING'],true)))return OidcWire::reject(400);
            $uri=$server['REQUEST_URI']??null;
            if(!is_string($uri)||strlen($uri)>8192||preg_match('/[\x00-\x20\x7f]/',$uri))return OidcWire::reject(400);
            $path=explode('?',$uri,2)[0];
            if(!preg_match('~\A/oidc-lab(?:/(?:google|microsoft)/(?:begin|callback|unlink)|/result/(?:signed-in|linked|unlinked|denied|email-proof-required|retry))?\z~D',$path))return OidcWire::reject(404);
            $method=(str_ends_with($path,'/begin')||str_ends_with($path,'/unlink'))?'POST':'GET';if(($server['REQUEST_METHOD']??null)!==$method)return OidcWire::reject(405,$method);
            if(str_contains($uri,'?')&&!str_ends_with($path,'/callback'))return OidcWire::reject(404);
            $peer=$server['REMOTE_ADDR']??null;if(!is_string($peer)||@inet_pton($peer)===false)return OidcWire::reject(400);
            if(!is_resource($input)||get_resource_type($input)!=='stream'||!in_array($locale,['es','en','pt'],true)||$now<1||$now>253402300799)return OidcWire::reject(503);
            if($method==='POST'&&($server['HTTP_ORIGIN']??null)!=='https://celebritte.com')return OidcWire::reject(403);
            $router=$factory();if(!$router instanceof OidcLabRouter)return OidcWire::reject(503);
            return $router->route($server,$input,$locale,$now);
        }catch(\Throwable){return OidcWire::reject(503);}
    }
}
final class OidcEmitter
{
    public static function emit(OidcWire $response):void
    {
        if(headers_sent()||headers_list()!==[]||ob_get_level()!==0)throw new \RuntimeException('Clean OIDC response required');
        $headers=$response->headers();$lengths=[];$locations=[];
        foreach($headers as [$name,$value]){
            if(!in_array($name,['Cache-Control','X-Robots-Tag','Referrer-Policy','X-Content-Type-Options','Content-Security-Policy','Content-Type','Content-Length','Location','Set-Cookie','Allow'],true)||!is_string($value)||preg_match('/[\x00-\x1f\x7f]/',$value))throw new \RuntimeException('Invalid OIDC header');
            if($name==='Content-Length')$lengths[]=$value;if($name==='Location')$locations[]=$value;
        }
        if($lengths!==[(string)strlen($response->body())]||($response->status===303?count($locations)!==1:$locations!==[]))throw new \RuntimeException('Invalid OIDC response');
        http_response_code($response->status);
        foreach($headers as [$name,$value])header($name.': '.$value,$name!=='Set-Cookie');
        echo $response->body();
    }
}
