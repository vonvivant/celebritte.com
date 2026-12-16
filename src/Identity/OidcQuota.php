<?php
declare(strict_types=1);
namespace Celebritte\Identity;
use Celebritte\Security\RateLimitStore;

interface OidcLinkGate
{
    public function permitsLink(string $baseDigest,string $password):bool;
}
final class OidcQuota
{
    public function __construct(private readonly RateLimitStore $store,#[\SensitiveParameter] private readonly string $key)
    {if(strlen($key)!==32||$key===str_repeat("\0",32))throw new \InvalidArgumentException('Invalid OIDC quota key');}
    public function allow(string $action,string $peer,#[\SensitiveParameter] ?string $binding=null):bool
    {
        if(!in_array($action,['page','begin','callback','unlink'],true)||($binding!==null&&strlen($binding)!==32))throw new \InvalidArgumentException('Invalid OIDC quota');
        $ip=@inet_pton($peer);if($ip===false)throw new \InvalidArgumentException('Invalid peer');
        if(strlen($ip)===16&&substr($ip,0,12)===str_repeat("\0",10)."\xff\xff")$ip=substr($ip,12);
        if(strlen($ip)===16)$ip=substr($ip,0,8);
        [$global,$local,$period]=match($action){'page'=>[120,30,60],'begin'=>[30,8,900],'callback'=>[30,15,900],'unlink'=>[15,5,900]};
        $rules=[[$this->hash($action.':global','all'),$global,60],[$this->hash($action.':peer',$ip),$local,$period]];
        if($binding!==null)$rules[]=[$this->hash($action.':binding',$binding),$action==='begin'?5:3,900];
        return $this->store->consume($rules);
    }
    private function hash(string $scope,#[\SensitiveParameter] string $v):string{return hash_hmac('sha256',"celebritte-oidc-quota-v1\0".$scope."\0".$v,$this->key);}
    public function __debugInfo():array{return ['quota'=>'[redacted]'];}
    public function __serialize():array{throw new \LogicException('Quota cannot be serialized');}
}
