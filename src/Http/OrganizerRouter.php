<?php
declare(strict_types=1);
namespace Celebritte\Http;

use Celebritte\Event\OrganizerBackend;
use Celebritte\Identity\Credentials;
use Celebritte\Security\{OrganizerThrottle,SessionTransport};

/** Private response descriptor. Never log its body or serialize this object. */
final readonly class OrganizerResponse
{
    private function __construct(public int $status,#[\SensitiveParameter] private string $payload,private string $allow='') {}
    public static function error(int $status,string $allow=''): self { return new self($status,'',$allow); }
    public static function json(#[\SensitiveParameter] array $data): self
    {
        $body=json_encode($data,JSON_THROW_ON_ERROR|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT);
        if (strlen($body)>33554432) throw new \RuntimeException('Dashboard response exceeds budget');
        return new self(200,$body);
    }
    public function body(): string { return $this->payload; }
    public function headers(): array
    {
        $headers=[['Cache-Control','no-store'],['X-Robots-Tag','noindex, nofollow'],['Referrer-Policy','no-referrer'],['X-Content-Type-Options','nosniff'],['Content-Security-Policy',"default-src 'none'; frame-ancestors 'none'; base-uri 'none'"],['Content-Type','application/json; charset=UTF-8'],['Content-Length',(string)strlen($this->payload)]];
        if ($this->status===405) $headers[]=['Allow',$this->allow];
        return $headers;
    }
    public function __debugInfo(): array { return ['status'=>$this->status,'response'=>'[redacted]']; }
    public function __serialize(): array { throw new \LogicException('Response cannot be serialized'); }
}

/** Fixed public rejection; storage failures are never reported as malformed requests. */
final class OrganizerBadRequest extends \RuntimeException {}

/** Direct HTTPS owner-only laboratory router. Public index remains locked. */
final class OrganizerRouter
{
    private const ACTION='organizer_rsvp_update';
    public function __construct(private readonly OrganizerBackend $backend,private readonly SessionTransport $transport,private readonly OrganizerThrottle $throttle) {}

    /** Server context and blocking input stream must be provided by trusted deployment code. */
    public function route(#[\SensitiveParameter] array $server,#[\SensitiveParameter] mixed $input,int $now): OrganizerResponse
    {
        try {
            if (($server['HTTPS']??null)!=='on' || ($server['HTTP_HOST']??null)!=='celebritte.com') return OrganizerResponse::error(403);
            foreach ($server as $name=>$value) {
                if (is_string($name) && (str_starts_with($name,'HTTP_X_FORWARDED_') || in_array($name,['HTTP_FORWARDED','HTTP_X_REAL_IP','HTTP_X_HTTP_METHOD_OVERRIDE','HTTP_X_METHOD_OVERRIDE','HTTP_TRANSFER_ENCODING','HTTP_CONTENT_ENCODING','CONTENT_ENCODING'],true))) return OrganizerResponse::error(400);
            }
            $uri=$server['REQUEST_URI']??null;
            if (!is_string($uri) || !preg_match('~\A/organizer/([0-9a-f]{32})/([0-9a-f]{32})(?:/rsvp/([0-9a-f]{32}))?\z~D',$uri,$path)) return OrganizerResponse::error(404);
            $mutation=isset($path[3]); $method=$mutation?'POST':'GET';
            if (($server['REQUEST_METHOD']??null)!==$method) return OrganizerResponse::error(405,$method);
            $peer=$server['REMOTE_ADDR']??null;
            if (!is_string($peer) || @inet_pton($peer)===false) return OrganizerResponse::error(400);
            $cookie=self::header($server,'HTTP_COOKIE',8192)??'';
            $origin=self::header($server,'HTTP_ORIGIN',256); $site=self::header($server,'HTTP_SEC_FETCH_SITE',32);
            if (($origin!==null && $origin!=='https://celebritte.com') || ($site!==null && !in_array($site,['same-origin','none'],true))) return OrganizerResponse::error(403);
            $token=SessionTransport::readCookie($cookie,SessionTransport::SESSION);
            if ($token===null) return OrganizerResponse::error(403);
            $digest=Credentials::tokenDigest($token);
            if (!is_resource($input) || get_resource_type($input)!=='stream' || $now<1) return OrganizerResponse::error(503);
            if ($mutation) {
                if (($server['CONTENT_TYPE']??null)!=='application/x-www-form-urlencoded') return OrganizerResponse::error(415);
                $length=$server['CONTENT_LENGTH']??null;
                if ($length===null) return OrganizerResponse::error(411);
                if (!is_string($length) || !preg_match('/\A(?:0|[1-9][0-9]{0,9})\z/D',$length)) return OrganizerResponse::error(400);
                if ((int)$length>2048) return OrganizerResponse::error(413);
                $body=@stream_get_contents($input,2049);
                if ($body===false) return OrganizerResponse::error(503);
                if (strlen($body)>2048) return OrganizerResponse::error(413);
                if ((int)$length!==strlen($body)) return OrganizerResponse::error(400);
                $fields=self::fields($body);
                if (!$this->transport->permits('POST',$origin,$site,SessionTransport::SESSION,$token,self::ACTION,$fields['csrf'],$now)) return OrganizerResponse::error(403);
                if (!preg_match('/\A[1-9][0-9]{0,17}\z/D',$fields['version']) || !preg_match('/\A(?:0|[1-9][0-9]{0,6})\z/D',$fields['confirmed'])
                    || !in_array($fields['status'],['pending','confirmed','declined'],true)) return OrganizerResponse::error(400);
                $confirmed=(int)$fields['confirmed'];
                if ($confirmed>1000000 || ($fields['status']==='confirmed'?$confirmed<1:$confirmed!==0)) return OrganizerResponse::error(400);
                if (!$this->throttle->allow('POST',$peer,$digest)) return OrganizerResponse::error(429);
                $result=$this->backend->rsvp($digest,$path[1],$path[2],$path[3],(int)$fields['version'],$fields['status'],$confirmed);
                return match($result) {
                    'UPDATED','UNCHANGED'=>OrganizerResponse::json(['result'=>$result]),
                    'DENIED'=>OrganizerResponse::error(404), 'CONFLICT'=>OrganizerResponse::error(409),
                    'INVALID_CAPACITY'=>OrganizerResponse::error(400),default=>OrganizerResponse::error(503),
                };
            }
            $byte=@fread($input,1);
            if ($byte===false || ($byte==='' && !feof($input))) return OrganizerResponse::error(503);
            if ($byte!=='' || !in_array($server['CONTENT_LENGTH']??'0',['','0'],true)) return OrganizerResponse::error(400);
            if (!$this->throttle->allow('GET',$peer,$digest)) return OrganizerResponse::error(429);
            $dashboard=$this->backend->dashboard($digest,$path[1],$path[2]);
            return $dashboard===null?OrganizerResponse::error(404):OrganizerResponse::json(['dashboard'=>$dashboard,'csrf'=>$this->transport->csrf(SessionTransport::SESSION,$token,self::ACTION,$now)]);
        } catch (OrganizerBadRequest) { return OrganizerResponse::error(400); }
        catch (\Throwable) { return OrganizerResponse::error(503); }
    }
    private static function header(#[\SensitiveParameter] array $server,string $name,int $max): ?string
    {
        if (!array_key_exists($name,$server)) return null;
        $v=$server[$name];
        if (!is_string($v) || strlen($v)>$max || preg_match('/[\x00-\x1f\x7f,]/',$v)) throw new OrganizerBadRequest('Invalid header');
        return $v;
    }
    private static function fields(#[\SensitiveParameter] string $body): array
    {
        $limits=['csrf'=>85,'version'=>18,'status'=>16,'confirmed'=>7]; $fields=[];
        foreach (explode('&',$body) as $part) {
            $pair=explode('=',$part,2);
            if (count($pair)!==2 || !isset($limits[$pair[0]]) || array_key_exists($pair[0],$fields) || preg_match('/%(?![0-9a-fA-F]{2})/',$pair[1])) throw new OrganizerBadRequest('Invalid fields');
            $v=urldecode($pair[1]);
            if (strlen($v)>$limits[$pair[0]] || str_contains($v,"\0")) throw new OrganizerBadRequest('Invalid value');
            $fields[$pair[0]]=$v;
        }
        if (count($fields)!==count($limits)) throw new OrganizerBadRequest('Missing fields');
        return $fields;
    }
}

/** Terminal SAPI adapter for trusted dispatch only; never mount the laboratory route in public/index.php. */
final class OrganizerEmitter
{
    public static function emit(OrganizerResponse $response): void
    {
        if (headers_sent() || headers_list()!==[] || ob_get_level()!==0) throw new \RuntimeException('Clean response context required');
        if (!in_array($response->status,[200,400,403,404,405,409,411,413,415,429,503],true)) throw new \RuntimeException('Invalid response status');
        $headers=$response->headers(); $lengths=[];
        foreach ($headers as [$name,$value]) {
            if (!in_array($name,['Cache-Control','X-Robots-Tag','Referrer-Policy','X-Content-Type-Options','Content-Security-Policy','Content-Type','Content-Length','Allow'],true)
                || !is_string($value) || preg_match('/[\x00-\x1f\x7f]/',$value)) throw new \RuntimeException('Invalid response header');
            if ($name==='Content-Length') $lengths[]=$value;
            if ($name==='Allow' && !in_array($value,['GET','POST'],true)) throw new \RuntimeException('Invalid method header');
        }
        if ($lengths!==[(string)strlen($response->body())] || ($response->status!==200 && $response->body()!=='')) throw new \RuntimeException('Invalid response body');
        http_response_code($response->status);
        foreach ($headers as [$name,$value]) header($name.': '.$value);
        echo $response->body();
    }
}
