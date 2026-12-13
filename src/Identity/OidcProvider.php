<?php
declare(strict_types=1);
namespace Celebritte\Identity;

/** Fixed HTTPS authorities. No endpoint or tenant from an unverified token or browser. */
final readonly class OidcProvider
{
    public const CONSUMER_TENANT='9188040d-6c67-4c5b-b112-36a304b66dad';
    public string $issuer;
    public string $authorize;
    public string $token;
    public string $jwks;
    public string $redirect;
    public function __construct(public string $name,public string $clientId,#[\SensitiveParameter] private string $secret,public ?string $tenant=null)
    {
        if(!preg_match('/\A[A-Za-z0-9._-]{1,255}\z/D',$clientId)||strlen($secret)<16||strlen($secret)>512||preg_match('/[\x00-\x20\x7f]/',$secret))throw new \InvalidArgumentException('Invalid OIDC client');
        if($name==='google'&&$tenant===null){
            $this->issuer='https://accounts.google.com';
            $this->authorize='https://accounts.google.com/o/oauth2/v2/auth';
            $this->token='https://oauth2.googleapis.com/token';
            $this->jwks='https://www.googleapis.com/oauth2/v3/certs';
        }elseif($name==='microsoft'&&is_string($tenant)&&self::guid($tenant)){
            $authority=$tenant===self::CONSUMER_TENANT?'consumers':$tenant;
            $root='https://login.microsoftonline.com/'.$authority;
            $this->issuer='https://login.microsoftonline.com/'.$tenant.'/v2.0';
            $this->authorize=$root.'/oauth2/v2.0/authorize';
            $this->token=$root.'/oauth2/v2.0/token';
            $this->jwks=$root.'/discovery/v2.0/keys';
        }else throw new \InvalidArgumentException('Unsupported OIDC authority');
        $this->redirect='https://celebritte.com/oidc-lab/'.$name.'/callback';
    }
    public static function guid(string $v):bool{return preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\z/D',$v)===1;}
    public function authorization(string $state,string $nonce,string $verifier):string
    {
        foreach([$state,$nonce,$verifier] as $v)OidcEncoding::randomToken($v);
        $query=['client_id'=>$this->clientId,'redirect_uri'=>$this->redirect,'response_type'=>'code','scope'=>'openid email','state'=>$state,'nonce'=>$nonce,'code_challenge'=>OidcEncoding::encode(hash('sha256',$verifier,true)),'code_challenge_method'=>'S256','prompt'=>'select_account'];
        if($this->name==='microsoft')$query['response_mode']='query';
        return $this->authorize.'?'.http_build_query($query,'','&',PHP_QUERY_RFC3986);
    }
    public function exchangeFields(#[\SensitiveParameter] string $code,#[\SensitiveParameter] string $verifier):array
    {
        OidcEncoding::code($code);OidcEncoding::randomToken($verifier);
        return ['client_id'=>$this->clientId,'client_secret'=>$this->secret,'code'=>$code,'code_verifier'=>$verifier,'redirect_uri'=>$this->redirect,'grant_type'=>'authorization_code'];
    }
    public function __debugInfo():array{return ['provider'=>$this->name,'credentials'=>'[redacted]'];}
    public function __serialize():array{throw new \LogicException('OIDC provider cannot be serialized');}
}

final class OidcEncoding
{
    public static function encode(string $bytes):string{return rtrim(strtr(base64_encode($bytes),'+/','-_'),'=');}
    public static function decode(#[\SensitiveParameter] string $encoded,int $limit):string
    {
        if($encoded===''||strlen($encoded)>intdiv($limit*4+2,3)||!preg_match('/\A[A-Za-z0-9_-]+\z/D',$encoded))throw new \InvalidArgumentException('Invalid base64url');
        $out=base64_decode(strtr($encoded,'-_','+/'),true);
        if($out===false||strlen($out)>$limit||self::encode($out)!==$encoded)throw new \InvalidArgumentException('Noncanonical base64url');return $out;
    }
    public static function randomToken(string $v):void
    {if(strlen($v)!==43||strlen(self::decode($v,32))!==32)throw new \InvalidArgumentException('Invalid OIDC random token');}
    public static function generate():string{return self::encode(random_bytes(32));}
    public static function code(#[\SensitiveParameter] string $v):void
    {if(strlen($v)<1||strlen($v)>4096||preg_match('/[\x00-\x20\x7f]/',$v))throw new \InvalidArgumentException('Invalid authorization code');}
}
