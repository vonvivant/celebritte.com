<?php
declare(strict_types=1);
namespace Celebritte\Identity;

interface OidcTransport
{
    public function exchange(OidcProvider $provider,#[\SensitiveParameter] string $code,#[\SensitiveParameter] string $verifier):array;
    public function keys(OidcProvider $provider):array;
}

/** No access/refresh token is persisted or returned to the application. */
final readonly class OidcClient
{
    public function __construct(private OidcTransport $transport){}
    public function identity(OidcProvider $provider,#[\SensitiveParameter] string $code,#[\SensitiveParameter] string $verifier,#[\SensitiveParameter] string $nonce,int $now):OidcIdentity
    {
        // Validate all local inputs before the one-time authorization code is sent.
        OidcEncoding::code($code);OidcEncoding::randomToken($verifier);OidcEncoding::randomToken($nonce);
        if($now<1||$now>253402300799)throw new \InvalidArgumentException('Invalid identity clock');
        $tokens=$this->transport->exchange($provider,$code,$verifier);
        $jwt=$tokens['id_token']??null;$access=$tokens['access_token']??null;
        if(!is_string($jwt)||strlen($jwt)>16384||($access!==null&&(!is_string($access)||strlen($access)>16384)))throw new \RuntimeException('Invalid provider response');
        return OidcJwt::verify($provider,$jwt,$this->transport->keys($provider),$nonce,$now,$code,$access);
    }
}

/** Fixed endpoint TLS client; no redirects, proxy, cookies, provider error body or blind retry. */
final class OidcCurl implements OidcTransport
{
    public function exchange(OidcProvider $provider,#[\SensitiveParameter] string $code,#[\SensitiveParameter] string $verifier):array
    {return $this->request($provider->token,http_build_query($provider->exchangeFields($code,$verifier),'','&',PHP_QUERY_RFC3986),65536);}
    public function keys(OidcProvider $provider):array
    {return $this->request($provider->jwks,null,262144);}
    private function request(string $url,#[\SensitiveParameter] ?string $post,int $max):array
    {
        if(!extension_loaded('curl'))throw new \RuntimeException('OIDC transport unavailable');
        $h=curl_init($url);if($h===false)throw new \RuntimeException('OIDC transport unavailable');$body='';
        try{
            $opts=[CURLOPT_FOLLOWLOCATION=>false,CURLOPT_MAXREDIRS=>0,CURLOPT_PROTOCOLS_STR=>'HTTPS',CURLOPT_REDIR_PROTOCOLS_STR=>'HTTPS',CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_PROXY=>'',CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>15,CURLOPT_HTTPHEADER=>['Accept: application/json'],CURLOPT_WRITEFUNCTION=>static function($handle,string $chunk)use(&$body,$max):int{if(strlen($body)+strlen($chunk)>$max)return 0;$body.=$chunk;return strlen($chunk);}];
            if($post!==null){$opts[CURLOPT_POST]=true;$opts[CURLOPT_POSTFIELDS]=$post;$opts[CURLOPT_HTTPHEADER][]='Content-Type: application/x-www-form-urlencoded';}
            if(!curl_setopt_array($h,$opts)||curl_exec($h)===false||curl_getinfo($h,CURLINFO_RESPONSE_CODE)!==200)throw new \RuntimeException('OIDC request failed');
            $type=curl_getinfo($h,CURLINFO_CONTENT_TYPE);
            if(!is_string($type)||strtolower(trim(explode(';',$type,2)[0]))!=='application/json')throw new \RuntimeException('OIDC response type rejected');
            $obj=json_decode($body,true,16,JSON_THROW_ON_ERROR);
            if(!is_array($obj)||array_is_list($obj))throw new \RuntimeException('OIDC response rejected');
            return $obj;
        }catch(\Throwable){throw new \RuntimeException('OIDC provider unavailable');}finally{unset($h);}
    }
}
