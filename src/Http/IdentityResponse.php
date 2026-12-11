<?php
declare(strict_types=1);
namespace Celebritte\Http;

use Celebritte\Security\{IdentityGateway, IdentityResult, SessionTransport};

/** Response descriptor only. IdentityEmitter preserves repeated headers at the SAPI boundary. */
final readonly class IdentityResponse
{
    private const STATUSES = [204,400,401,403,404,405,411,413,415,429,503];
    private function __construct(public int $status, #[\SensitiveParameter] private array $headers) {}

    public function __debugInfo(): array { return ['status'=>$this->status,'headers'=>'[redacted]']; }
    public function __serialize(): array { throw new \LogicException('Response cannot be serialized'); }

    /** Each element is a separate header; never join Set-Cookie values. No response body. */
    public function headers(): array { return $this->headers; }

    public static function fromResult(IdentityResult $result): self
    {
        $cookies=$result->cookies();
        if ($result->status===204) {
            // Accept only the gateway's exact session/clear-preauth pair; no arbitrary cookie headers.
            if (!array_is_list($cookies) || count($cookies)!==2 || !is_string($cookies[0])
                || $cookies[1]!==SessionTransport::clear(SessionTransport::PREAUTH)) { return self::reject(503); }
            $session=$cookies[0];
            if ($session!==SessionTransport::clear(SessionTransport::SESSION)) {
                if (strlen($session)>512 || preg_match('/\A__Host-celebritte_session=([0-9a-f]{64}); Max-Age=([1-9][0-9]{0,4});/D',$session,$parts)!==1
                    || (int)$parts[2]>43200 || $session!==SessionTransport::cookie(SessionTransport::SESSION,$parts[1],(int)$parts[2])) {
                    return self::reject(503);
                }
            }
            return self::make(204,$cookies);
        }
        return self::reject($cookies===[]?$result->status:503);
    }

    public static function reject(int $status): self
    {
        return self::make(in_array($status,self::STATUSES,true) && $status!==204?$status:503,[]);
    }

    private static function make(int $status, #[\SensitiveParameter] array $cookies): self
    {
        $headers=[['Cache-Control','no-store'],['X-Robots-Tag','noindex, nofollow'],['Referrer-Policy','no-referrer'],['X-Content-Type-Options','nosniff'],['Content-Security-Policy',"default-src 'none'; frame-ancestors 'none'; base-uri 'none'"]];
        // HTTP 204 must not carry Content-Length (RFC 9110).
        if ($status!==204) { $headers[]=['Content-Length','0']; }
        if ($status===405) { $headers[]=['Allow','POST']; }
        foreach ($cookies as $cookie) { $headers[]=['Set-Cookie',$cookie]; }
        return new self($status,$headers);
    }
}

/** Bounded request body read and dispatch; no public entry point or header emission. */
final class IdentityHttp
{
    public function __construct(private readonly IdentityGateway $gateway) {}

    /** @param resource $input Blocking stream from trusted server, not a client-controlled path. */
    public function handle(#[\SensitiveParameter] array $server, #[\SensitiveParameter] mixed $input,int $now): IdentityResponse
    {
        try {
            if (!is_resource($input) || get_resource_type($input)!=='stream') { return IdentityResponse::reject(503); }
            // One extra byte detects overflow without loading an unbounded request into memory.
            $body=@stream_get_contents($input,8193);
            if ($body===false) { return IdentityResponse::reject(503); }
            if (strlen($body)>8192) { return IdentityResponse::reject(413); }
            return IdentityResponse::fromResult(IdentityPost::parse($server,$body)->dispatch($this->gateway,$now));
        } catch (RequestRejected $e) { return IdentityResponse::reject($e->status); }
        catch (\Throwable) { return IdentityResponse::reject(503); }
    }
}
