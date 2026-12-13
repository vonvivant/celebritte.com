<?php
declare(strict_types=1);
namespace Celebritte\Admin;

/** Domain policy for moderation; no client-provided role or state is authoritative. */
final class AdminModeration
{
    public const MAX_VERSION=999999999999999999;
    public static function id(string $id):string
    {
        if(!preg_match('/\A[0-9a-f]{32}\z/D',$id))throw new \InvalidArgumentException('Invalid subject');
        return hex2bin($id);
    }
    public static function version(mixed $value):int
    {
        if((!is_string($value)&&!is_int($value))||!preg_match('/\A[1-9][0-9]{0,17}\z/D',(string)$value))throw new \InvalidArgumentException('Invalid version');
        return (int)$value;
    }
    public static function transition(string $state,string $action):?string
    {
        if(!in_array($state,['ACTIVE','SUSPENDED','DELETED'],true)||!in_array($action,['suspend','reactivate','revoke'],true))throw new \InvalidArgumentException('Invalid moderation state');
        return match($action){
            'suspend'=>$state==='ACTIVE'?'SUSPENDED':null,
            'reactivate'=>$state==='SUSPENDED'?'ACTIVE':null,
            'revoke'=>$state==='DELETED'?null:$state,
        };
    }
    public static function withdrawVersion(mixed $version):int
    {return min(self::MAX_VERSION,self::version($version)+1);}
}
