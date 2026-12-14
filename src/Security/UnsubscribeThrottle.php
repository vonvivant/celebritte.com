<?php
declare(strict_types=1);
namespace Celebritte\Security;

/** Dedicated global and network budget; do not create quota keys from arbitrary bearer tokens. */
final class UnsubscribeThrottle
{
    public function __construct(private readonly RateLimitStore $store,#[\SensitiveParameter] private readonly string $key)
    {if (strlen($key)!==32) throw new \InvalidArgumentException('Invalid unsubscribe quota key');}
    public function allow(string $peer):bool
    {
        $ip=@inet_pton($peer);if ($ip===false) throw new \InvalidArgumentException('Invalid peer');
        if (strlen($ip)===16&&substr($ip,0,12)===str_repeat("\0",10)."\xff\xff") $ip=substr($ip,12);
        if (strlen($ip)===16) $ip=substr($ip,0,8);
        return $this->store->consume([
            [hash_hmac('sha256',"unsubscribe-v1\0global",$this->key),120,60],
            [hash_hmac('sha256',"unsubscribe-v1\0ip\0".$ip,$this->key),12,60],
        ]);
    }
}
