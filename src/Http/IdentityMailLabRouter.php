<?php
declare(strict_types=1);
namespace Celebritte\Http;

use Celebritte\Identity\{IdentityMailSignup,IdentityMailRequests,IdentityMailConflict,IdentityMailActivation,PasswordReset};
use Celebritte\Security\{AuthThrottle,SessionTransport};

/** Fixed response envelope, no user identifiers, submitted fields or bearer values. */
final readonly class IdentityMailWire
{
    private function __construct(public int $status,private string $html='',#[\SensitiveParameter] private ?string $cookie=null){}
    public static function reject(int $status):self
    {
        if(!in_array($status,[400,403,404,405,411,413,415,429,503],true))throw new \InvalidArgumentException('Invalid mail HTTP status');
        return new self($status);
    }
    public static function page(string $html,?string $cookie=null):self{return new self(200,$html,$cookie);}
    public function body():string{return $this->html;}
    public function headers():array
    {
        $h=[['Cache-Control','no-store'],['X-Robots-Tag','noindex, nofollow'],['Referrer-Policy','no-referrer'],['X-Content-Type-Options','nosniff'],['Content-Security-Policy',"default-src 'none'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'"],['Content-Type','text/html; charset=UTF-8'],['Content-Length',(string)strlen($this->html)]];
        if($this->status===405)$h[]=['Allow','GET, POST'];if($this->cookie!==null)$h[]=['Set-Cookie',$this->cookie];return $h;
    }
    public function __debugInfo():array{return ['status'=>$this->status,'response'=>'[redacted]'];}
    public function __serialize():array{throw new \LogicException('Response cannot be serialized');}
}

final class IdentityMailLabRouter
{
    private const ROUTES=['register'=>['register',['email'=>254,'slug'=>30]],'verify-request'=>['verify_issue',['email'=>254]],'verify'=>['verify_consume',['token'=>64,'password'=>1024]],'reset-request'=>['reset_request',['email'=>254]],'reset'=>['reset_consume',['token'=>64,'password'=>1024]]];
    public function __construct(private readonly IdentityMailSignup $registration,private readonly IdentityMailRequests $requests,private readonly IdentityMailActivation $verification,private readonly PasswordReset $reset,private readonly SessionTransport $transport,private readonly AuthThrottle $quota){}
    public static function routeName(mixed $uri):?string
    {
        if(!is_string($uri)||!str_starts_with($uri,'/identity-mail-lab/'))return null;
        $name=substr($uri,strlen('/identity-mail-lab/'));return isset(self::ROUTES[$name])?$name:null;
    }
    public function route(#[\SensitiveParameter] array $server,#[\SensitiveParameter] mixed $input,string $locale,int $now):IdentityMailWire
    {
        try{
            $status=IdentityMailLabEntry::preflight($server,$input,$locale,$now);if($status!==null)return IdentityMailWire::reject($status);
            $name=self::routeName($server['REQUEST_URI']);[$action,$fields]=self::ROUTES[$name];$method=$server['REQUEST_METHOD'];
            $cookie=$server['HTTP_COOKIE']??'';
            if(!is_string($cookie)||strlen($cookie)>8192||preg_match('/[\x00-\x1f\x7f,]/',$cookie))return IdentityMailWire::reject(400);
            if(str_contains($cookie,SessionTransport::SESSION)||str_contains($cookie,SessionTransport::ADMIN))return IdentityMailWire::reject(403);
            $binding=SessionTransport::readCookie($cookie,SessionTransport::PREAUTH);
            if($binding===null&&str_contains($cookie,SessionTransport::PREAUTH))return IdentityMailWire::reject(403);
            if($method==='GET'){
                $byte=@fread($input,1);if($byte===false||($byte===''&&!feof($input)))return IdentityMailWire::reject(503);
                if($byte!==''||!in_array($server['CONTENT_LENGTH']??null,[null,'','0'],true)||!in_array($server['CONTENT_TYPE']??null,[null,''],true))return IdentityMailWire::reject(400);
                $binding??=SessionTransport::newPreauth();
                return IdentityMailWire::page(self::form($name,$locale,$fields,$this->transport->csrf(SessionTransport::PREAUTH,$binding,$action,$now)),SessionTransport::cookie(SessionTransport::PREAUTH,$binding,600));
            }
            if(($server['CONTENT_TYPE']??null)!=='application/x-www-form-urlencoded')return IdentityMailWire::reject(415);
            $length=$server['CONTENT_LENGTH']??null;if($length===null)return IdentityMailWire::reject(411);
            if(!is_string($length)||!preg_match('/\A[1-9][0-9]{0,8}\z/D',$length))return IdentityMailWire::reject(400);
            if((int)$length>8192)return IdentityMailWire::reject(413);
            $body=@stream_get_contents($input,8193);if($body===false)return IdentityMailWire::reject(503);
            if(strlen($body)>8192)return IdentityMailWire::reject(413);if(strlen($body)!==(int)$length)return IdentityMailWire::reject(400);
            $v=self::fields($body,$fields+['csrf'=>85]);
            if($binding===null||!$this->transport->permits('POST',$server['HTTP_ORIGIN']??null,$server['HTTP_SEC_FETCH_SITE']??null,SessionTransport::PREAUTH,$binding,$action,$v['csrf'],$now))return IdentityMailWire::reject(403);
            if(!$this->quota->allow($action,$server['REMOTE_ADDR'],$v['email']??null))return IdentityMailWire::reject(429);
            switch($name){
                case 'register':
                    try{$this->registration->register($v['email'],$v['slug'],$locale);}catch(IdentityMailConflict){}
                    break;
                case 'verify-request':$this->requests->request($v['email'],'VERIFY_EMAIL');break;
                case 'reset-request':$this->requests->request($v['email'],'RESET_PASSWORD');break;
                case 'verify':$this->verification->activate($v['token'],$v['password']);break;
                case 'reset':$this->reset->consume($v['token'],$v['password']);break;
            }
            // Uniform result for missing accounts, duplicate registrations and invalid/used codes.
            return IdentityMailWire::page(self::result($locale,in_array($name,['verify','reset'],true)));
        }catch(\InvalidArgumentException){return IdentityMailWire::reject(400);}
        catch(\Throwable){return IdentityMailWire::reject(503);}
    }
    private static function fields(string $body,array $limits):array
    {
        $out=[];
        foreach(explode('&',$body) as $part){
            $pair=explode('=',$part,2);
            if(count($pair)!==2||!isset($limits[$pair[0]])||isset($out[$pair[0]])||preg_match('/%(?![0-9a-fA-F]{2})/',$pair[1]))throw new \InvalidArgumentException('Invalid fields');
            $v=urldecode($pair[1]);if(strlen($v)>$limits[$pair[0]]||str_contains($v,"\0"))throw new \InvalidArgumentException('Invalid field');
            $out[$pair[0]]=$v;
        }
        if(count($out)!==count($limits))throw new \InvalidArgumentException('Missing fields');return $out;
    }
    private static function copy(string $locale):array
    {
        return match($locale){
            'es'=>['Crear cuenta','Solicitar verificación','Verificar correo','Solicitar recuperación','Cambiar contraseña','Correo electrónico','Contraseña nueva','Nombre de perfil','Código del correo','Continuar','Si la solicitud corresponde a una cuenta elegible, se procesará el correo.','Si el código era válido, se procesó la operación. Podés intentar ingresar.'],
            'en'=>['Create account','Request verification','Verify email','Request recovery','Reset password','Email address','New password','Profile name','Email code','Continue','If the request matches an eligible account, the email will be processed.','If the code was valid, the operation was processed. You can try signing in.'],
            'pt'=>['Criar conta','Solicitar verificação','Verificar e-mail','Solicitar recuperação','Alterar senha','E-mail','Nova senha','Nome do perfil','Código do e-mail','Continuar','Se a solicitação corresponder a uma conta elegível, o e-mail será processado.','Se o código era válido, a operação foi processada. Você pode tentar entrar.'],
        };
    }
    private static function head(string $locale,string $title):string
    {return '<!doctype html><html lang="'.$locale.'"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>'.$title.' | Celebritte</title></head><body><main><h1>'.$title.'</h1>';}
    private static function nav(array $copy):string
    {
        $html='<nav>';foreach(array_keys(self::ROUTES) as $i=>$name)$html.='<p><a href="/identity-mail-lab/'.$name.'">'.$copy[$i].'</a></p>';return $html.'</nav>';
    }
    private static function form(string $name,string $locale,array $fields,string $csrf):string
    {
        $copy=self::copy($locale);$i=array_search($name,array_keys(self::ROUTES),true);
        $html=self::head($locale,$copy[$i]).'<form method="post" action="/identity-mail-lab/'.$name.'"><input type="hidden" name="csrf" value="'.htmlspecialchars($csrf,ENT_QUOTES,'UTF-8').'">';
        foreach($fields as $field=>$max){
            [$label,$type,$autocomplete,$extra]=match($field){
                'email'=>[$copy[5],'email','email',''],
                'password'=>[$copy[6],'password','new-password',' minlength="12"'],
                'slug'=>[$copy[7],'text','off',' pattern="[a-z0-9][a-z0-9-]{1,28}[a-z0-9]"'],
                'token'=>[$copy[8],'text','one-time-code',' pattern="[0-9a-f]{64}" spellcheck="false"'],
            };
            $html.='<p><label>'.$label.' <input name="'.$field.'" type="'.$type.'" autocomplete="'.$autocomplete.'" maxlength="'.$max.'"'.$extra.' required></label></p>';
        }
        return $html.'<button type="submit">'.$copy[9].'</button></form>'.self::nav($copy).'</main></body></html>';
    }
    private static function result(string $locale,bool $consumption):string
    {$copy=self::copy($locale);return self::head($locale,$copy[$consumption?11:10]).self::nav($copy).'</main></body></html>';}
}

/** Private entry. Disabled/invalid requests must not construct the router or database factories. */
final class IdentityMailLabEntry
{
    public static function preflight(array $server,mixed $input,string $locale,int $now):?int
    {
        if(($server['HTTPS']??null)!=='on'||($server['HTTP_HOST']??null)!=='celebritte.com')return 403;
        foreach($server as $key=>$v)if(is_string($key)&&(str_starts_with($key,'HTTP_X_FORWARDED_')||in_array($key,['HTTP_FORWARDED','HTTP_X_REAL_IP','HTTP_X_HTTP_METHOD_OVERRIDE','HTTP_X_METHOD_OVERRIDE','HTTP_TRANSFER_ENCODING','HTTP_CONTENT_ENCODING','CONTENT_ENCODING'],true)))return 400;
        if(IdentityMailLabRouter::routeName($server['REQUEST_URI']??null)===null)return 404;
        $method=$server['REQUEST_METHOD']??null;if(!in_array($method,['GET','POST'],true))return 405;
        $peer=$server['REMOTE_ADDR']??null;if(!is_string($peer)||@inet_pton($peer)===false)return 400;
        $origin=$server['HTTP_ORIGIN']??null;$site=$server['HTTP_SEC_FETCH_SITE']??null;
        if($method==='POST'?($origin!=='https://celebritte.com'||!in_array($site,[null,'same-origin'],true)):(!in_array($origin,[null,'https://celebritte.com'],true)||!in_array($site,[null,'none','same-origin','cross-site'],true)))return 403;
        if(!is_resource($input)||get_resource_type($input)!=='stream'||!in_array($locale,['es','en','pt'],true)||$now<1||$now>253402300799)return 503;
        return null;
    }
    public static function dispatch(bool $enabled,#[\SensitiveParameter] array $server,#[\SensitiveParameter] mixed $input,string $locale,int $now,callable $factory):IdentityMailWire
    {
        if(!$enabled)return IdentityMailWire::reject(503);
        try{$status=self::preflight($server,$input,$locale,$now);if($status!==null)return IdentityMailWire::reject($status);$router=$factory();return $router instanceof IdentityMailLabRouter?$router->route($server,$input,$locale,$now):IdentityMailWire::reject(503);}
        catch(\Throwable){return IdentityMailWire::reject(503);}
    }
}

final class IdentityMailEmitter
{
    public static function emit(IdentityMailWire $response):void
    {
        if(headers_sent()||headers_list()!==[]||ob_get_level()!==0)throw new \RuntimeException('Clean mail response context required');
        $headers=$response->headers();$length=[];
        foreach($headers as [$name,$value]){
            if(!in_array($name,['Cache-Control','X-Robots-Tag','Referrer-Policy','X-Content-Type-Options','Content-Security-Policy','Content-Type','Content-Length','Allow','Set-Cookie'],true)||!is_string($value)||preg_match('/[\x00-\x1f\x7f]/',$value))throw new \RuntimeException('Invalid mail response header');
            if($name==='Content-Length')$length[]=$value;
        }
        if($length!==[(string)strlen($response->body())])throw new \RuntimeException('Invalid response length');
        http_response_code($response->status);foreach($headers as [$name,$value])header($name.': '.$value,$name!=='Set-Cookie');echo $response->body();
    }
}
