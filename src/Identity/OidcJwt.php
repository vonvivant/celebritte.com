<?php
declare(strict_types=1);
namespace Celebritte\Identity;

/** Validated ID-token identity; email is a hint, never a key for account linking. */
final readonly class OidcIdentity
{
    public function __construct(public string $issuer,public string $subject,#[\SensitiveParameter] public ?string $email,public bool $authoritativeEmail,public int $validUntil)
    {
        if(strlen($issuer)>255||!str_starts_with($issuer,'https://')||!preg_match('/\A[\x21-\x7e]{1,255}\z/D',$subject)||($authoritativeEmail&&$email===null)||$validUntil<1||$validUntil>253402300799)throw new \InvalidArgumentException('Invalid identity');
        if($email!==null&&EmailKey::normalize($email)!==$email)throw new \InvalidArgumentException('Invalid email hint');
    }
    public function __debugInfo():array{return ['identity'=>'[redacted]'];}
    public function __serialize():array{throw new \LogicException('Identity cannot be serialized');}
}

/** RS256 only. Keys come from the configured provider's TLS JWKS endpoint, never from JWT URLs. */
final class OidcJwt
{
    public static function verify(OidcProvider $provider,#[\SensitiveParameter] string $jwt,array $jwks,#[\SensitiveParameter] string $nonce,int $now,#[\SensitiveParameter] string $code,#[\SensitiveParameter] ?string $accessToken=null):OidcIdentity
    {
        OidcEncoding::randomToken($nonce);OidcEncoding::code($code);
        if($now<1||$now>253402300799||strlen($jwt)>16384||substr_count($jwt,'.')!==2)throw new \InvalidArgumentException('Invalid ID token');
        [$head,$body,$sig]=explode('.',$jwt);
        $header=self::object(OidcEncoding::decode($head,2048));$claims=self::object(OidcEncoding::decode($body,8192));
        $signature=OidcEncoding::decode($sig,512);
        if(($header['alg']??null)!=='RS256'||!is_string($header['kid']??null)||!preg_match('/\A[A-Za-z0-9._-]{1,128}\z/D',$header['kid'])||isset($header['typ'])&&$header['typ']!=='JWT'||array_diff(array_keys($header),['alg','kid','typ','x5t']))throw new \InvalidArgumentException('Unsupported ID token header');
        $issuer=$claims['iss']??null;
        if($provider->name==='google'){
            if(!in_array($issuer,[$provider->issuer,'accounts.google.com'],true))throw new \InvalidArgumentException('Invalid issuer');
        }else{
            if($issuer!==$provider->issuer||($claims['tid']??null)!==$provider->tenant||($claims['ver']??null)!=='2.0')throw new \InvalidArgumentException('Invalid Microsoft issuer');
        }
        $keys=$jwks['keys']??null;if(!is_array($keys)||!array_is_list($keys)||count($keys)<1||count($keys)>100)throw new \InvalidArgumentException('Invalid JWKS');
        $key=null;
        foreach($keys as $candidate){
            if(!is_array($candidate)||($candidate['kid']??null)!==$header['kid'])continue;
            if($provider->name==='microsoft'){
                $keyIssuer=$candidate['issuer']??null;
                if(!is_string($keyIssuer)||str_replace('{tenantid}',$provider->tenant,$keyIssuer)!==$provider->issuer)continue;
            }
            if($key!==null)throw new \InvalidArgumentException('Ambiguous signing key');$key=$candidate;
        }
        if($key===null||($key['kty']??null)!=='RSA'||($key['use']??null)!=='sig'||isset($key['alg'])&&$key['alg']!=='RS256'||!is_string($key['n']??null)||!is_string($key['e']??null))throw new \InvalidArgumentException('Signing key unavailable');
        $modulus=OidcEncoding::decode($key['n'],512);$exponent=OidcEncoding::decode($key['e'],4);
        if(strlen($modulus)<256||strlen($modulus)>512||(ord($modulus[0])&128)===0||(ord($modulus[strlen($modulus)-1])&1)!==1||$exponent!=="\x01\x00\x01"||strlen($signature)!==strlen($modulus))throw new \InvalidArgumentException('Unsupported RSA key');
        $rsa=self::der(48,self::integer($modulus).self::integer($exponent));
        $algorithm="\x30\x0d\x06\x09\x2a\x86\x48\x86\xf7\x0d\x01\x01\x01\x05\x00";
        $spki=self::der(48,$algorithm.self::der(3,"\0".$rsa));
        $pem="-----BEGIN PUBLIC KEY-----\n".chunk_split(base64_encode($spki),64,"\n")."-----END PUBLIC KEY-----\n";
        $pub=openssl_pkey_get_public($pem);
        if($pub===false||openssl_verify($head.'.'.$body,$signature,$pub,OPENSSL_ALGO_SHA256)!==1)throw new \InvalidArgumentException('Invalid signature');
        $aud=$claims['aud']??null;
        if($aud!==$provider->clientId&&$aud!==[$provider->clientId])throw new \InvalidArgumentException('Invalid audience');
        if(array_key_exists('azp',$claims)&&$claims['azp']!==$provider->clientId)throw new \InvalidArgumentException('Invalid authorized party');
        $iat=$claims['iat']??null;$exp=$claims['exp']??null;$nbf=$claims['nbf']??null;
        if(!is_int($iat)||!is_int($exp)||$iat<$now-600||$iat>$now+60||$exp<=$now||$exp<=$iat||$exp>253402300799||$exp-$iat>86400||(array_key_exists('nbf',$claims)&&(!is_int($nbf)||$nbf>$now+60||$nbf>=$exp)))throw new \InvalidArgumentException('Invalid token lifetime');
        if(!is_string($claims['nonce']??null)||!hash_equals($nonce,$claims['nonce']))throw new \InvalidArgumentException('Invalid nonce');
        foreach(['c_hash'=>$code,'at_hash'=>$accessToken] as $claim=>$value){
            if(array_key_exists($claim,$claims)&&(!is_string($value)||!is_string($claims[$claim])||!hash_equals(OidcEncoding::encode(substr(hash('sha256',$value,true),0,16)),$claims[$claim])))throw new \InvalidArgumentException('Invalid token binding');
        }
        $subject=$claims['sub']??null;if(!is_string($subject))throw new \InvalidArgumentException('Invalid subject');
        $email=null;
        if(is_string($claims['email']??null)){try{$email=EmailKey::normalize($claims['email']);}catch(\InvalidArgumentException){}}
        // Microsoft email is never authoritative. Google non-hosted external mail also needs local proof.
        $domain=$email===null?'':substr($email,strrpos($email,'@')+1);
        $authoritative=$provider->name==='google'&&$email!==null&&($claims['email_verified']??null)===true&&($domain==='gmail.com'||(is_string($claims['hd']??null)&&strtolower($claims['hd'])===$domain));
        return new OidcIdentity($provider->issuer,$subject,$email,$authoritative,$exp);
    }
    private static function object(string $json):array
    {
        $obj=json_decode($json,false,8,JSON_THROW_ON_ERROR);
        if(!$obj instanceof \stdClass)throw new \InvalidArgumentException('Invalid JWT object');
        return get_object_vars($obj);
    }
    private static function der(int $tag,string $data):string
    {
        $len=strlen($data);$size=$len<128?chr($len):($len<=255?"\x81".chr($len):"\x82".pack('n',$len));
        return chr($tag).$size.$data;
    }
    private static function integer(string $bytes):string
    {return self::der(2,(ord($bytes[0])&128?"\0":"").$bytes);}
}
