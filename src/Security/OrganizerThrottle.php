<?php
declare(strict_types=1);
namespace Celebritte\Security;

/** Separate quota namespace: private dashboard traffic must not consume login budgets. */
final class OrganizerThrottle
{
    public function __construct(private readonly RateLimitStore $store,#[\SensitiveParameter] private readonly string $key)
    {
        if (strlen($key)!==32) throw new \InvalidArgumentException('32-byte quota key required');
    }
    public function allow(string $method,string $peer,#[\SensitiveParameter] string $digest): bool
    {
        if (!in_array($method,['GET','POST'],true) || strlen($digest)!==32) throw new \InvalidArgumentException('Invalid organizer quota context');
        $packed=@inet_pton($peer);
        if ($packed===false) throw new \InvalidArgumentException('Invalid peer IP');
        if (strlen($packed)===16 && substr($packed,0,12)===str_repeat("\0",10)."\xff\xff") $packed=substr($packed,12);
        if (strlen($packed)===16) $packed=substr($packed,0,8);
        $limit=$method==='GET'?60:20;
        return $this->store->consume([
            [$this->digest('global','all'),120,60],
            [$this->digest($method.':ip',$packed),$limit,60],
            [$this->digest($method.':session',$digest),$limit,60],
        ]);
    }
    /** Additional dedicated mail budget, independent of ordinary dashboard capacity. */
    public function allowInvitationMail(string $peer,#[\SensitiveParameter] string $digest,string $event):bool
    {
        if (strlen($digest)!==32||preg_match('/\A[0-9a-f]{32}\z/D',$event)!==1) throw new \InvalidArgumentException('Invalid mail quota context');
        $packed=@inet_pton($peer);if ($packed===false) throw new \InvalidArgumentException('Invalid peer IP');
        if (strlen($packed)===16&&substr($packed,0,12)===str_repeat("\0",10)."\xff\xff") $packed=substr($packed,12);
        if (strlen($packed)===16) $packed=substr($packed,0,8);
        return $this->store->consume([
            [$this->digest('mail:global','all'),6,60],
            [$this->digest('mail:ip',$packed),3,60],
            [$this->digest('mail:session',$digest),3,60],
            [$this->digest('mail:event',hex2bin($event)),3,60],
        ]);
    }
    private function digest(string $scope,#[\SensitiveParameter] string $value): string
    {
        return hash_hmac('sha256',"organizer-v1\0".$scope."\0".$value,$this->key);
    }
    public function __debugInfo(): array { return ['quota'=>'[redacted]']; }
    public function __serialize(): array { throw new \LogicException('Quota cannot be serialized'); }
}
