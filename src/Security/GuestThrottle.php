<?php
declare(strict_types=1);
namespace Celebritte\Security;

/** Bounded separate guest namespace; no token, session or raw address in quota keys. */
final class GuestThrottle
{
    public function __construct(private readonly RateLimitStore $store,#[\SensitiveParameter] private readonly string $key)
    {if (strlen($key)!==32) throw new \InvalidArgumentException('Invalid guest quota key');}
    public function allow(string $method,string $peer,string $event): bool
    {
        if (!in_array($method,['GET','POST'],true)||!preg_match('/\A[0-9a-f]{32}\z/D',$event)) throw new \InvalidArgumentException('Invalid guest quota context');
        $ip=@inet_pton($peer);if ($ip===false) throw new \InvalidArgumentException('Invalid peer');
        if (strlen($ip)===16&&substr($ip,0,12)===str_repeat("\0",10)."\xff\xff") $ip=substr($ip,12);
        if (strlen($ip)===16) $ip=substr($ip,0,8);
        $read=$method==='GET';return $this->store->consume([
            [$this->digest($method.':global','all'),$read?120:30,60],
            [$this->digest($method.':ip',$ip),$read?30:10,60],
            [$this->digest($method.':event-ip',hex2bin($event).$ip),$read?15:5,60],
        ]);
    }
    private function digest(string $scope,#[\SensitiveParameter] string $value): string
    {return hash_hmac('sha256',"guest-v1\0".$scope."\0".$value,$this->key);}
    public function __debugInfo(): array {return ['quota'=>'[redacted]'];}
    public function __serialize(): array {throw new \LogicException('Quota cannot be serialized');}
}
