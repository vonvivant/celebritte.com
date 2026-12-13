<?php
declare(strict_types=1);
namespace Celebritte\Http;

use Celebritte\Billing\{MercadoPagoWebhook,MercadoPagoInbox};
use Celebritte\Security\RateLimitStore;

/** Sandbox-only adapter, not mounted. HTTP status is returned only after durable receipt. */
final class MercadoPagoWebhookRouter
{
    public function __construct(private readonly MercadoPagoWebhook $verifier,private readonly MercadoPagoInbox $inbox,private readonly RateLimitStore $quota,#[\SensitiveParameter] private readonly string $quotaKey)
    {if(strlen($quotaKey)!==32)throw new \InvalidArgumentException('Invalid quota key');}
    public function route(#[\SensitiveParameter] array $server,#[\SensitiveParameter] mixed $input,int $now):int
    {
        try{
            if(($server['HTTPS']??null)!=='on'||($server['HTTP_HOST']??null)!=='celebritte.com')return 403;
            foreach($server as $k=>$v)if(is_string($k)&&(str_starts_with($k,'HTTP_X_FORWARDED_')||in_array($k,['HTTP_FORWARDED','HTTP_X_REAL_IP','HTTP_X_HTTP_METHOD_OVERRIDE','HTTP_X_METHOD_OVERRIDE','HTTP_TRANSFER_ENCODING','HTTP_CONTENT_ENCODING','CONTENT_ENCODING'],true)))return 400;
            $uri=$server['REQUEST_URI']??null;
            if(!is_string($uri)||!preg_match('~\A/mercadopago-webhook-lab\?(?:data\.id=([1-9][0-9]{0,19})&type=payment|type=payment&data\.id=([1-9][0-9]{0,19}))\z~D',$uri,$m))return 404;
            if(($server['REQUEST_METHOD']??null)!=='POST')return 405;
            $request=$server['HTTP_X_REQUEST_ID']??null;$sig=$server['HTTP_X_SIGNATURE']??null;
            if(!is_string($request)||!is_string($sig))return 403;
            try{$id=$this->verifier->verify($m[1]!==''?$m[1]:$m[2],$request,$sig,$now);}catch(\InvalidArgumentException){return 403;}
            $peer=$server['REMOTE_ADDR']??null;$ip=is_string($peer)?@inet_pton($peer):false;if($ip===false)return 400;
            if(strlen($ip)===16&&substr($ip,0,12)===str_repeat("\0",10)."\xff\xff")$ip=substr($ip,12);if(strlen($ip)===16)$ip=substr($ip,0,8);
            if(!is_resource($input)||get_resource_type($input)!=='stream')return 503;
            if(!in_array($server['CONTENT_TYPE']??null,['application/json','application/json; charset=utf-8','application/json;charset=UTF-8'],true))return 415;
            $length=$server['CONTENT_LENGTH']??null;if(!is_string($length)||!preg_match('/\A[1-9][0-9]{0,8}\z/D',$length))return 400;if((int)$length>16384)return 413;
            $body=@stream_get_contents($input,16385);if($body===false)return 503;if(strlen($body)>16384)return 413;if(strlen($body)!==(int)$length)return 400;
            try{$json=json_decode($body,true,16,JSON_THROW_ON_ERROR|JSON_BIGINT_AS_STRING);}catch(\JsonException){return 400;}
            // Body is not signed and supplies no amount, state, order or authorization.
            if(!is_array($json)||($json['type']??null)!=='payment'||!is_array($json['data']??null))return 400;
            $bodyId=$json['data']['id']??null;if((!is_int($bodyId)&&!is_string($bodyId))||(string)$bodyId!==$id)return 400;
            $hash=fn(string $scope,string $value)=>hash_hmac('sha256',"mp-hook-v1\0".$scope."\0".$value,$this->quotaKey);
            if(!$this->quota->consume([[$hash('global','all'),300,60],[$hash('peer',$ip),120,60]]))return 429;
            return $this->inbox->accept($request,$id)?200:409;
        }catch(\Throwable){return 503;}
    }
    public function __debugInfo():array{return ['quota'=>'[redacted]'];}
    public function __serialize():array{throw new \LogicException('Router cannot be serialized');}
}
