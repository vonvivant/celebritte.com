<?php
declare(strict_types=1);
namespace Celebritte\Security;

use Celebritte\Identity\{Credentials,PasswordSession};

/** Internal response contract. IdentityResponse and IdentityEmitter preserve separate cookies. */
final readonly class IdentityResult
{
    public function __construct(public int $status, #[\SensitiveParameter] private array $cookies = []) {}
    public function cookies(): array { return $this->cookies; }
    public function __debugInfo(): array { return ['status'=>$this->status,'cookies'=>'[redacted]']; }
    public function __serialize(): array { throw new \LogicException('Response cannot be serialized'); }
}

/** Composes trusted request context and identity services; not an HTTP parser or endpoint. */
final class IdentityGateway
{
    public function __construct(private readonly SessionTransport $transport, private readonly AuthThrottle $throttle,
        private readonly PasswordSession $sessions) {}

    /** The caller supplies verified TLS, raw unambiguous headers, trusted peer and server time. */
    public function login(bool $canonicalHttps,string $method,?string $origin,?string $fetchSite,
        #[\SensitiveParameter] string $cookieHeader,#[\SensitiveParameter] string $csrf,string $peer,
        #[\SensitiveParameter] string $email,#[\SensitiveParameter] string $password,int $now): IdentityResult
    {
        // Do not replace an existing session: require explicit logout first. Conservatively reject
        // any occurrence of its name, including malformed or duplicated session cookies.
        if (!$canonicalHttps || str_contains($cookieHeader,SessionTransport::SESSION)) { return new IdentityResult(403); }
        $binding=SessionTransport::readCookie($cookieHeader,SessionTransport::PREAUTH);
        if ($binding===null || !$this->transport->permits($method,$origin,$fetchSite,SessionTransport::PREAUTH,$binding,'login',$csrf,$now)) {
            return new IdentityResult(403);
        }
        try {
            if (!$this->throttle->allow('login',$peer,$email)) { return new IdentityResult(429); }
            $bearer=$this->sessions->login($email,$password);
            if ($bearer===null) { return new IdentityResult(401); }
            // Server expiry remains authoritative. Exact remaining TTL requires extending the store contract.
            return new IdentityResult(204,[SessionTransport::cookie(SessionTransport::SESSION,$bearer,43140),SessionTransport::clear(SessionTransport::PREAUTH)]);
        } catch (\Throwable) { return new IdentityResult(503); }
    }

    /** Logout is idempotent; never report success before server-side revocation returns. */
    public function logout(bool $canonicalHttps,string $method,?string $origin,?string $fetchSite,
        #[\SensitiveParameter] string $cookieHeader,#[\SensitiveParameter] string $csrf,int $now,string $peer): IdentityResult
    {
        if (!$canonicalHttps) { return new IdentityResult(403); }
        $binding=SessionTransport::readCookie($cookieHeader,SessionTransport::SESSION);
        if ($binding===null || !$this->transport->permits($method,$origin,$fetchSite,SessionTransport::SESSION,$binding,'logout',$csrf,$now)) {
            return new IdentityResult(403);
        }
        try {
            if (!$this->throttle->allowLogout($peer,Credentials::tokenDigest($binding))) { return new IdentityResult(429); }
            $this->sessions->logout($binding);
            return new IdentityResult(204,[SessionTransport::clear(SessionTransport::SESSION),SessionTransport::clear(SessionTransport::PREAUTH)]);
        } catch (\Throwable) { return new IdentityResult(503); }
    }
}
