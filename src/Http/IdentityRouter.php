<?php
declare(strict_types=1);
namespace Celebritte\Http;

use Celebritte\Security\SessionTransport;

/** Unified wire descriptor for the two identity routes; no public entry point. */
final readonly class IdentityWire
{
    private function __construct(public int $status, #[\SensitiveParameter] private array $headers,
        #[\SensitiveParameter] private string $body) {}

    public function headers(): array { return $this->headers; }
    public function body(): string { return $this->body; }
    public function __debugInfo(): array { return ['status'=>$this->status,'response'=>'[redacted]']; }
    public function __serialize(): array { throw new \LogicException('Response cannot be serialized'); }

    public static function fromForm(IdentityForm $form): self
    {
        return new self($form->status,$form->headers(),$form->body());
    }

    public static function fromPost(IdentityResponse $response): self
    {
        // Form credential failures are not HTTP challenge authentication: do not emit bare 401.
        return new self($response->status===401?400:$response->status,$response->headers(),'');
    }

    public static function reject(int $status): self
    {
        $response=IdentityResponse::reject($status);
        $headers=$response->headers();
        if ($response->status===405) {
            $headers=array_values(array_filter($headers,static fn(array $h): bool=>$h[0]!=='Allow'));
            $headers[]=['Allow','GET, POST'];
        }
        return new self($response->status,$headers,'');
    }
}

/** Only direct canonical HTTPS; caller supplies trusted server metadata, stream and locale. */
final class IdentityRouter
{
    public function __construct(private readonly SessionTransport $transport,private readonly IdentityHttp $post) {}

    // The assembled graph contains stores, HMAC keys and a password hash. Never dump it.
    public function __debugInfo(): array { return ['router'=>'[redacted]']; }
    public function __serialize(): array { throw new \LogicException('Router cannot be serialized'); }

    public function route(#[\SensitiveParameter] array $server,#[\SensitiveParameter] mixed $input,string $locale,int $now): IdentityWire
    {
        try {
            if (($server['HTTPS']??null)!=='on' || ($server['HTTP_HOST']??null)!=='celebritte.com') { return IdentityWire::reject(403); }
            if (!in_array($server['REQUEST_URI']??null,['/auth/login','/auth/logout'],true)) { return IdentityWire::reject(404); }
            $method=$server['REQUEST_METHOD']??null;
            if (!in_array($method,['GET','POST'],true)) { return IdentityWire::reject(405); }
            if (!is_resource($input) || get_resource_type($input)!=='stream') { return IdentityWire::reject(503); }
            if ($method==='POST') { return IdentityWire::fromPost($this->post->handle($server,$input,$now)); }
            // GET must have no actual body, not merely absent Content-Length.
            $byte=@fread($input,1);
            if ($byte===false || ($byte==='' && !feof($input))) { return IdentityWire::reject(503); }
            if ($byte!=='') { return IdentityWire::reject(400); }
            return IdentityWire::fromForm(IdentityForm::render($server,$this->transport,$locale,$now));
        } catch (\Throwable) { return IdentityWire::reject(503); }
    }
}

/** Terminal SAPI adapter. Caller must end the request after emit; never retry a committed action. */
final class IdentityEmitter
{
    public static function emit(IdentityWire $response): void
    {
        // Refuse preexisting output or headers rather than merge another response with credentials.
        if (headers_sent() || headers_list()!==[] || ob_get_level()!==0) { throw new \RuntimeException('Clean response context required'); }
        $headers=$response->headers();
        $lengths=[];
        foreach ($headers as [$name,$value]) {
            if (!in_array($name,['Cache-Control','X-Robots-Tag','Referrer-Policy','X-Content-Type-Options','Content-Security-Policy','Content-Length','Content-Type','Allow','Set-Cookie'],true)
                || !is_string($value) || preg_match('/[\x00-\x1f\x7f]/',$value)===1) { throw new \RuntimeException('Invalid response header'); }
            if ($name==='Content-Length') { $lengths[]=$value; }
        }
        if ($response->status===204 ? ($lengths!==[] || $response->body()!=='') : $lengths!==[(string)strlen($response->body())]) {
            throw new \RuntimeException('Invalid response length');
        }
        http_response_code($response->status);
        foreach ($headers as [$name,$value]) { header($name.': '.$value,$name!=='Set-Cookie'); }
        if ($response->status!==204) { echo $response->body(); }
    }
}
