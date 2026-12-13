<?php
declare(strict_types=1);
namespace Celebritte\Admin;

use Celebritte\Security\RateLimitStore;

final class AdminThrottled extends \RuntimeException {}
/** Dedicated rate-limit namespace; account budget survives rotation of base session. */
final class AdminThrottle
{
    public function __construct(private readonly RateLimitStore $store,#[\SensitiveParameter] private readonly string $key)
    {if(strlen($key)!==32||$key===str_repeat("\0",32))throw new \InvalidArgumentException('Invalid admin quota key');}
    public function allow(string $kind,string $peer,#[\SensitiveParameter] string $base):bool
    {
        if(strlen($base)!==32||!in_array($kind,['elevate','read','write'],true))throw new \InvalidArgumentException('Invalid admin quota context');
        $ip=@inet_pton($peer);if($ip===false)throw new \InvalidArgumentException('Invalid peer');
        if(strlen($ip)===16&&substr($ip,0,12)===str_repeat("\0",10)."\xff\xff")$ip=substr($ip,12);
        if(strlen($ip)===16)$ip=substr($ip,0,8);
        [$global,$local,$period]=match($kind){'elevate'=>[30,5,900],'read'=>[120,40,60],'write'=>[60,15,60]};
        return $this->store->consume([[$this->hash($kind.':global','all'),$global,60],[$this->hash($kind.':ip',$ip),$local,$period],[$this->hash($kind.':session',$base),$local,$period]]);
    }
    public function account(string $user):bool
    {
        if(strlen($user)!==16)throw new \InvalidArgumentException('Invalid admin account');
        return $this->store->consume([[$this->hash('elevate:account',$user),5,900]]);
    }
    private function hash(string $scope,#[\SensitiveParameter] string $subject):string{return hash_hmac('sha256',"celebritte-admin-v1\0".$scope."\0".$subject,$this->key);}
    public function __debugInfo():array{return ['quota'=>'[redacted]'];}
    public function __serialize():array{throw new \LogicException('Quota cannot be serialized');}
}
