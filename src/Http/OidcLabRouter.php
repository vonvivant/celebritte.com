<?php
declare(strict_types=1);
namespace Celebritte\Http;

use Celebritte\Identity\{OidcProvider,OidcFlow,OidcEncoding,OidcQuota,OidcLinkGate,OidcUnlinkStore,Credentials,ProfileSlug};
use Celebritte\Security\SessionTransport;

/** Dedicated response descriptor: fixed redirects only, all cookies separate, no bearer in body. */
final readonly class OidcWire
{
    private function __construct(public int $status,#[\SensitiveParameter] private string $body='',#[\SensitiveParameter] private array $cookies=[],#[\SensitiveParameter] private ?string $location=null,private ?string $allow=null){}
    public static function reject(int $status,?string $allow=null):self{return new self($status,'',[],null,$allow);}
    public static function page(string $html,array $cookies=[]):self{return new self(200,$html,$cookies);}
    public static function authorization(OidcProvider $p,string $url,string $cookie):self
    {
        if(!str_starts_with($url,$p->authorize.'?')||strlen($url)>4096||preg_match('/[\x00-\x20\x7f]/',$url))throw new \InvalidArgumentException('Invalid authorization redirect');
        return new self(303,'',[$cookie],$url);
    }
    public static function result(string $result,array $cookies=[]):self
    {
        if(!in_array($result,['signed-in','linked','unlinked','denied','email-proof-required','retry'],true))throw new \InvalidArgumentException('Invalid OIDC result');
        return new self(303,'',$cookies,'/oidc-lab/result/'.$result);
    }
    public function body():string{return $this->body;}
    public function headers():array
    {
        $h=[['Cache-Control','no-store'],['X-Robots-Tag','noindex, nofollow'],['Referrer-Policy','no-referrer'],['X-Content-Type-Options','nosniff'],['Content-Security-Policy',"default-src 'none'; style-src 'unsafe-inline'; form-action 'self' https://accounts.google.com https://login.microsoftonline.com; frame-ancestors 'none'; base-uri 'none'"],['Content-Type','text/html; charset=UTF-8'],['Content-Length',(string)strlen($this->body)]];
        if($this->location!==null)$h[]=['Location',$this->location];if($this->allow!==null)$h[]=['Allow',$this->allow];foreach($this->cookies as $cookie)$h[]=['Set-Cookie',$cookie];return $h;
    }
    public function __debugInfo():array{return ['status'=>$this->status,'response'=>'[redacted]'];}
    public function __serialize():array{throw new \LogicException('OIDC response cannot be serialized');}
}

/** Isolated direct-HTTPS mount. Caller must disable query-string logs at the gateway. */
final class OidcLabRouter
{
    private array $providers=[];
    public function __construct(array $providers,private readonly OidcFlow $flow,private readonly SessionTransport $transport,private readonly OidcQuota $quota,private readonly OidcLinkGate $link,private readonly ?OidcUnlinkStore $unlink=null)
    {
        foreach($providers as $p){if(!$p instanceof OidcProvider||isset($this->providers[$p->name]))throw new \InvalidArgumentException('Invalid provider configuration');$this->providers[$p->name]=$p;}
        if(!$this->providers)throw new \InvalidArgumentException('No OIDC providers configured');
    }
    public function route(#[\SensitiveParameter] array $server,#[\SensitiveParameter] mixed $input,string $locale,int $now):OidcWire
    {
        $callback=false;
        try{
            if(($server['HTTPS']??null)!=='on'||($server['HTTP_HOST']??null)!=='celebritte.com')return OidcWire::reject(403);
            foreach($server as $key=>$v)if(is_string($key)&&(str_starts_with($key,'HTTP_X_FORWARDED_')||in_array($key,['HTTP_FORWARDED','HTTP_X_REAL_IP','HTTP_X_HTTP_METHOD_OVERRIDE','HTTP_X_METHOD_OVERRIDE','HTTP_TRANSFER_ENCODING','HTTP_CONTENT_ENCODING','CONTENT_ENCODING'],true)))return OidcWire::reject(400);
            $uri=$server['REQUEST_URI']??null;if(!is_string($uri)||strlen($uri)>8192||preg_match('/[\x00-\x20\x7f]/',$uri))return OidcWire::reject(400);
            $parts=explode('?',$uri,2);$path=$parts[0];$query=$parts[1]??null;
            $panel=$path==='/oidc-lab';$result=preg_match('~\A/oidc-lab/result/(signed-in|linked|unlinked|denied|email-proof-required|retry)\z~D',$path,$rm)===1;
            $providerRoute=preg_match('~\A/oidc-lab/(google|microsoft)/(begin|callback|unlink)\z~D',$path,$pm)===1;
            if(!$panel&&!$result&&!$providerRoute)return OidcWire::reject(404);
            $callback=$providerRoute&&$pm[2]==='callback';
            if(!$callback&&$query!==null)return OidcWire::reject(404);
            $method=$providerRoute&&!$callback?'POST':'GET';
            if(($server['REQUEST_METHOD']??null)!==$method)return OidcWire::reject(405,$method);
            $peer=$server['REMOTE_ADDR']??null;$cookie=$server['HTTP_COOKIE']??'';
            if(!is_string($peer)||@inet_pton($peer)===false||!is_string($cookie)||strlen($cookie)>8192||preg_match('/[\x00-\x1f\x7f,]/',$cookie))return OidcWire::reject(400);
            if(!is_resource($input)||get_resource_type($input)!=='stream'||$now<1||$now>253402300799||!in_array($locale,['es','en','pt'],true))return OidcWire::reject(503);
            $session=SessionTransport::readCookie($cookie,SessionTransport::SESSION);
            if($session===null&&str_contains($cookie,SessionTransport::SESSION))return OidcWire::reject(403);
            $origin=$server['HTTP_ORIGIN']??null;$site=$server['HTTP_SEC_FETCH_SITE']??null;
            if($callback){
                // A top-level GET from the configured provider carries the Lax browser binding.
                if($origin!==null||($site!==null&&!in_array($site,['cross-site','same-origin','none'],true)))return OidcWire::reject(403);
            }elseif(($origin!==null&&$origin!=='https://celebritte.com')||($site!==null&&!in_array($site,$method==='POST'?['same-origin']:['same-origin','none'],true)))return OidcWire::reject(403);
            if($method==='GET'){
                $byte=@fread($input,1);if($byte===false||($byte===''&&!feof($input)))return OidcWire::reject(503);
                if($byte!==''||!in_array($server['CONTENT_LENGTH']??'0',['','0'],true))return OidcWire::reject(400);
                if($callback){
                    $provider=$this->providers[$pm[1]]??null;if($provider===null)return OidcWire::reject(404);
                    $browser=SessionTransport::readCookie($cookie,SessionTransport::OIDC);
                    if($browser===null||$query===null)return OidcWire::result('denied');
                    if(!$this->quota->allow('callback',$peer,Credentials::tokenDigest($browser)))return OidcWire::reject(429);
                    $q=self::fields($query,8192);
                    if(isset($q['error'])){
                        if(!isset($q['state'])||isset($q['code']))return OidcWire::result('denied');
                        return OidcWire::result('denied',$this->flow->cancel($provider,$q['state'],$browser)?[SessionTransport::clear(SessionTransport::OIDC)]:[]);
                    }
                    if(!isset($q['state'],$q['code'])||array_diff(array_keys($q),['state','code','scope','authuser','prompt','session_state','iss','hd']))return OidcWire::result('denied');
                    if(isset($q['iss'])&&!in_array($q['iss'],[$provider->issuer,$provider->name==='google'?'accounts.google.com':$provider->issuer],true))return OidcWire::result('denied');
                    $out=$this->flow->complete($provider,$q['state'],$browser,$q['code'],$session===null?null:Credentials::tokenDigest($session),$now);
                    $clear=[SessionTransport::clear(SessionTransport::OIDC)];
                    return match($out['result']??null){
                        'AUTHENTICATED'=>OidcWire::result('signed-in',[...$clear,SessionTransport::cookie(SessionTransport::SESSION,$out['token'],43140),SessionTransport::clear(SessionTransport::PREAUTH)]),
                        'LINKED','ALREADY_LINKED'=>OidcWire::result('linked',[...$clear,SessionTransport::clear(SessionTransport::SESSION),SessionTransport::clear(SessionTransport::ADMIN),SessionTransport::clear(SessionTransport::PREAUTH)]),
                        'EMAIL_PROOF_REQUIRED'=>OidcWire::result('email-proof-required',$clear),
                        'NO_ATTEMPT'=>OidcWire::result('denied'),
                        default=>OidcWire::result('denied',$clear),
                    };
                }
                if(!$this->quota->allow('page',$peer,$session===null?null:Credentials::tokenDigest($session)))return OidcWire::reject(429);
                if($result)return OidcWire::page($this->resultPage($rm[1],$locale));
                $binding=$session??SessionTransport::readCookie($cookie,SessionTransport::PREAUTH);
                if($binding===null&&str_contains($cookie,SessionTransport::PREAUTH))return OidcWire::reject(403);
                $binding??=SessionTransport::newPreauth();$name=$session===null?SessionTransport::PREAUTH:SessionTransport::SESSION;
                $csrf=$this->transport->csrf($name,$binding,$session===null?'oidc_begin':'oidc_link',$now);
                return OidcWire::page($this->page($csrf,$session!==null,$locale,$session!==null&&$this->unlink!==null?$this->transport->csrf(SessionTransport::SESSION,$session,'oidc_unlink',$now):null),$session===null?[SessionTransport::cookie($name,$binding,600)]:[]);
            }
            $provider=$this->providers[$pm[1]]??null;if($provider===null)return OidcWire::reject(404);
            if(($server['CONTENT_TYPE']??null)!=='application/x-www-form-urlencoded')return OidcWire::reject(415);
            $length=$server['CONTENT_LENGTH']??null;if($length===null)return OidcWire::reject(411);
            if(!is_string($length)||!preg_match('/\A[1-9][0-9]{0,8}\z/D',$length))return OidcWire::reject(400);
            if((int)$length>4096)return OidcWire::reject(413);
            $body=@stream_get_contents($input,4097);if($body===false)return OidcWire::reject(503);if(strlen($body)!==(int)$length)return OidcWire::reject(400);
            $v=self::fields($body,4096);
            if($pm[2]==='unlink'){
                if($this->unlink===null)return OidcWire::reject(404);
                if($session===null||count($v)!==2||!isset($v['csrf'],$v['password'])||!$this->transport->permits('POST',$origin,$site,SessionTransport::SESSION,$session,'oidc_unlink',$v['csrf'],$now))return OidcWire::reject(403);
                $digest=Credentials::tokenDigest($session);
                if(!$this->quota->allow('unlink',$peer,$digest))return OidcWire::reject(429);
                if(!$this->unlink->unlink($provider,$digest,$v['password']))return OidcWire::result('denied');
                return OidcWire::result('unlinked',[SessionTransport::clear(SessionTransport::SESSION),SessionTransport::clear(SessionTransport::ADMIN),SessionTransport::clear(SessionTransport::PREAUTH),SessionTransport::clear(SessionTransport::OIDC)]);
            }
            $mode=$v['mode']??null;
            if(!in_array($mode,['login','signup','link'],true)||($mode==='link')!==($session!==null))return OidcWire::reject(403);
            $keys=$mode==='signup'?['mode','csrf','slug']:($mode==='link'?['mode','csrf','password']:['mode','csrf']);
            if(count($keys)!==count($v)||array_diff($keys,array_keys($v)))return OidcWire::reject(400);
            $binding=$session??SessionTransport::readCookie($cookie,SessionTransport::PREAUTH);$name=$session===null?SessionTransport::PREAUTH:SessionTransport::SESSION;
            if($binding===null||!$this->transport->permits('POST',$origin,$site,$name,$binding,$session===null?'oidc_begin':'oidc_link',$v['csrf'],$now))return OidcWire::reject(403);
            $digest=Credentials::tokenDigest($binding);
            if(!$this->quota->allow('begin',$peer,$digest))return OidcWire::reject(429);
            if($mode==='link'&&!$this->link->permitsLink($digest,$v['password']))return OidcWire::reject(403);
            $slug=$mode==='signup'?ProfileSlug::validate($v['slug']):null;
            $out=$this->flow->begin($provider,$mode,$slug,$locale,$mode==='link'?$digest:null);
            return OidcWire::authorization($provider,$out['url'],SessionTransport::cookie(SessionTransport::OIDC,$out['browser'],600));
        }catch(\InvalidArgumentException|\JsonException){return $callback?OidcWire::result('denied'):OidcWire::reject(400);}
        catch(\Throwable){return $callback?OidcWire::result('retry',[SessionTransport::clear(SessionTransport::OIDC)]):OidcWire::reject(503);}
    }
    private static function fields(string $raw,int $limit):array
    {
        if($raw===''||strlen($raw)>$limit)throw new \InvalidArgumentException('Invalid request');
        $out=[];
        foreach(explode('&',$raw) as $part){
            $pair=explode('=',$part,2);
            if(count($pair)!==2||!preg_match('/\A[a-zA-Z_]{1,32}\z/D',$pair[0])||array_key_exists($pair[0],$out)||preg_match('/%(?![0-9a-fA-F]{2})/',$pair[1]))throw new \InvalidArgumentException('Ambiguous request');
            $value=urldecode($pair[1]);if(strlen($value)>4096||preg_match('/[\x00-\x1f\x7f]/',$value))throw new \InvalidArgumentException('Invalid value');$out[$pair[0]]=$value;
        }
        return $out;
    }
    private function page(string $csrf,bool $link,string $locale,?string $unlinkCsrf):string
    {
        $copy=match($locale){'es'=>['Identidad federada','Ingresar','Crear cuenta','Vincular cuenta','Contraseña actual','Nombre de perfil'], 'en'=>['Federated sign-in','Sign in','Create account','Link account','Current password','Profile name'], 'pt'=>['Identidade federada','Entrar','Criar conta','Vincular conta','Senha atual','Nome do perfil']};
        $html=self::head($locale,$copy[0]);
        foreach($this->providers as $provider){
            $label=$provider->name==='google'?'Google':'Microsoft';
            if($unlinkCsrf!==null){
                $labelUnlink=match($locale){'es'=>'Desvincular todas las identidades de','en'=>'Unlink all identities from','pt'=>'Desvincular todas as identidades de'};
                $html.='<form method="post" action="/oidc-lab/'.$provider->name.'/unlink"><input type="hidden" name="csrf" value="'.self::escape($unlinkCsrf).'"><label>'.$copy[4].'<input type="password" name="password" autocomplete="current-password" maxlength="1024" required></label><button>'.$labelUnlink.' · '.$label.'</button></form>';
            }
            foreach($link?['link']:['login','signup'] as $mode){
                $html.='<form method="post" action="/oidc-lab/'.$provider->name.'/begin"><input type="hidden" name="mode" value="'.$mode.'"><input type="hidden" name="csrf" value="'.self::escape($csrf).'">';
                if($mode==='link')$html.='<label>'.$copy[4].'<input type="password" name="password" autocomplete="current-password" maxlength="1024" required></label>';
                if($mode==='signup')$html.='<label>'.$copy[5].'<input name="slug" pattern="[a-z0-9][a-z0-9-]{1,28}[a-z0-9]" maxlength="30" required></label>';
                $html.='<button>'.($mode==='link'?$copy[3]:($mode==='login'?$copy[1]:$copy[2])).' · '.$label.'</button></form>';
            }
        }
        return $html.'</main></body></html>';
    }
    private function resultPage(string $result,string $locale):string
    {
        $copy=match($locale){'es'=>['Sesión iniciada','Vinculación registrada. Volvé a ingresar.','Identidades desvinculadas. Volvé a ingresar con tu contraseña.','Acceso no confirmado.','El correo requiere verificación local.','Operación no confirmada. Iniciá un nuevo intento.','Volver'], 'en'=>['Signed in','Link recorded. Sign in again.','Identities unlinked. Sign in with your password.','Access not confirmed.','Local email verification required.','Operation not confirmed. Start a new attempt.','Back'], 'pt'=>['Sessão iniciada','Vínculo registrado. Entre novamente.','Identidades desvinculadas. Entre com sua senha.','Acesso não confirmado.','Verificação local do e-mail necessária.','Operação não confirmada. Inicie nova tentativa.','Voltar']};
        $index=array_search($result,['signed-in','linked','unlinked','denied','email-proof-required','retry'],true);
        return self::head($locale,$copy[$index]).'<p><a href="/oidc-lab">'.$copy[6].'</a></p></main></body></html>';
    }
    private static function escape(string $s):string{return htmlspecialchars($s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
    private static function head(string $locale,string $title):string
    {return '<!doctype html><html lang="'.$locale.'"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>'.self::escape($title).' | Celebritte</title><style>body{font:16px system-ui;background:#f5f2ef;color:#302b32;margin:0}main{max-width:640px;margin:auto;padding:24px}form{background:white;padding:16px;margin:12px 0;border-radius:8px}label,input,button{display:block;font:inherit;margin:6px 0;max-width:100%}button{padding:10px;background:#554154;color:white;border:0;border-radius:5px}</style></head><body><main><h1>'.self::escape($title).'</h1>';}
}
