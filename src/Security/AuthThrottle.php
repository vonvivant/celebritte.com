<?php
declare(strict_types=1);
namespace Celebritte\Security;

interface RateLimitStore
{
    /** Atomically charge ordered budgets; stop at the first exhausted budget. */
    public function consume(array $rules): bool;
}

/** Internal pre-authentication gate; use trusted peer IP, not arbitrary forwarded headers. */
final class AuthThrottle
{
    public function __construct(private readonly RateLimitStore $store, #[\SensitiveParameter] private readonly string $key)
    {
        if (strlen($key) !== 32) { throw new \InvalidArgumentException('32-byte HMAC key required'); }
    }

    public function allow(string $action, string $ip, #[\SensitiveParameter] ?string $email = null): bool
    {
        [$ipLimit,$accountLimit] = match ($action) {
            'login'=>[20,8], 'register'=>[8,4], 'reset_request','verify_issue'=>[8,3],
            'reset_consume','verify_consume'=>[15,null], default=>throw new \InvalidArgumentException('Unknown auth action'),
        };
        $packed = @inet_pton($ip);
        if ($packed === false) { throw new \InvalidArgumentException('Invalid peer IP'); }
        // IPv4-mapped addresses use the same budget; IPv6 groups by /64.
        if (strlen($packed) === 16 && substr($packed,0,12) === str_repeat("\0",10)."\xff\xff") { $packed = substr($packed,12); }
        if (strlen($packed) === 16) { $packed = substr($packed,0,8); }
        $rules = [[$this->digest('global','all'),120,60],[$this->digest($action.':ip',$packed),$ipLimit,900]];
        if ($accountLimit !== null) {
            // Same normalization as account lookup; malformed subjects share one bounded bucket.
            try { $subject = \Celebritte\Identity\EmailKey::normalize($email ?? ''); }
            catch (\InvalidArgumentException) { $subject = '!invalid'; }
            $rules[] = [$this->digest($action.':account',$subject),$accountLimit,900];
        }
        // Store errors propagate: callers MUST NOT continue to authentication on failure.
        return $this->store->consume($rules);
    }

    /** Independent logout budgets; a login flood cannot directly exhaust these buckets. */
    public function allowLogout(string $ip, #[\SensitiveParameter] string $sessionDigest): bool
    {
        if (strlen($sessionDigest)!==32) { throw new \InvalidArgumentException('Invalid session digest'); }
        $packed=@inet_pton($ip);
        if ($packed===false) { throw new \InvalidArgumentException('Invalid peer IP'); }
        if (strlen($packed)===16 && substr($packed,0,12)===str_repeat("\0",10)."\xff\xff") { $packed=substr($packed,12); }
        if (strlen($packed)===16) { $packed=substr($packed,0,8); }
        return $this->store->consume([
            [$this->digest('logout:global','all'),120,60],
            [$this->digest('logout:ip',$packed),30,60],
            [$this->digest('logout:session',$sessionDigest),10,60],
        ]);
    }

    public function __debugInfo(): array { return ['quota'=>'[redacted]']; }
    public function __serialize(): array { throw new \LogicException('Quota cannot be serialized'); }

    private function digest(string $scope, #[\SensitiveParameter] string $value): string
    {
        return hash_hmac('sha256',$scope."\0".$value,$this->key);
    }
}
