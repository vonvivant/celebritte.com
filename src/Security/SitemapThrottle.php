<?php
declare(strict_types=1);
namespace Celebritte\Security;

/** Independent crawler work budget; crawler load cannot directly exhaust the guest quota namespace. */
final class SitemapThrottle
{
    public function __construct(private readonly RateLimitStore $store,#[\SensitiveParameter] private readonly string $key)
    {if (strlen($key)!==32) throw new \InvalidArgumentException('Invalid sitemap quota key');}

    public function allow(string $peer):bool
    {
        $ip=@inet_pton($peer);if ($ip===false) throw new \InvalidArgumentException('Invalid peer');
        if (strlen($ip)===16&&substr($ip,0,12)===str_repeat("\0",10)."\xff\xff") $ip=substr($ip,12);
        if (strlen($ip)===16) $ip=substr($ip,0,8);
        return $this->store->consume([
            [hash_hmac('sha256',"sitemap-v1\0global",$this->key),24,60],
            [hash_hmac('sha256',"sitemap-v1\0ip\0".$ip,$this->key),8,60],
        ]);
    }
    public function __debugInfo():array {return ['quota'=>'[redacted]'];}
    public function __serialize():array {throw new \LogicException('Quota cannot be serialized');}
}
