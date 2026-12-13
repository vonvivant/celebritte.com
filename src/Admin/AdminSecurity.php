<?php
declare(strict_types=1);
namespace Celebritte\Admin;

/** Global administrative grants are independent of workspace ownership. */
final class AdminPolicy
{
    public const ROLES=['SUPERADMIN','FINANCE','CATALOG_EDITOR','SEO_EDITOR','SUPPORT','SECURITY_AUDITOR','OPS'];
    private const PERMISSIONS=['prices.read'=>['FINANCE'],'prices.write'=>['FINANCE'],'audit.read'=>['SECURITY_AUDITOR'],'catalog.write'=>['CATALOG_EDITOR'],'cms.write'=>['SEO_EDITOR'],'support.read'=>['SUPPORT'],'users.read'=>['SUPPORT'],'users.write'=>[],'events.read'=>['SUPPORT'],'events.write'=>[],'free-rights.read'=>['FINANCE'],'free-rights.revoke'=>[],'ops.read'=>['OPS']];
    public static function permits(string $role,string $permission):bool
    {return isset(self::PERMISSIONS[$permission])&&in_array($role,self::ROLES,true)&&($role==='SUPERADMIN'||in_array($role,self::PERMISSIONS[$permission],true));}
}

/** Administrative writes must finish within the live session and recent MFA window. */
final class AdminStepUpRequired extends \RuntimeException {}
final class AdminWindow
{
    public static function permits(int $now,int $issued,int $mfa,int $expires,int $baseExpires,bool $stepUp):bool
    {
        return $now>=1&&$issued>=1&&$mfa>=$issued&&$mfa<=$now&&$expires>$now&&$baseExpires>$now&&$expires<=$issued+900&&(!$stepUp||$now-$mfa<300);
    }
}

/** RFC 6238 SHA-1, 6 digits, 30 seconds; only counters strictly newer than the durable floor qualify. */
final class AdminTotp
{
    public static function code(#[\SensitiveParameter] string $seed,int $counter):string
    {
        if(strlen($seed)!==20||$counter<0||$counter>8446743359)throw new \InvalidArgumentException('Invalid TOTP input');
        $mac=hash_hmac('sha1',pack('N2',intdiv($counter,4294967296),$counter%4294967296),$seed,true);
        $offset=ord($mac[19])&15;$n=unpack('N',substr($mac,$offset,4))[1]&0x7fffffff;
        return str_pad((string)($n%1000000),6,'0',STR_PAD_LEFT);
    }
    public static function accept(#[\SensitiveParameter] string $seed,#[\SensitiveParameter] string $code,int $now,int $last):?int
    {
        if(strlen($seed)!==20||$now<30||$now>253402300799||$last< -1||$last>8446743359||!preg_match('/\A[0-9]{6}\z/D',$code))return null;
        $center=intdiv($now,30);$matched=null;
        for($c=$center-1;$c<=$center+1;$c++){
            if($c>8446743359)continue;
            $equal=hash_equals(self::code($seed,$c),$code);
            if($equal&&$c>$last)$matched=$c;
        }
        return $matched;
    }
}

/** Seed custody: authenticated encryption bound to the account, never a plaintext DB secret. */
final class AdminSeedVault
{
    public function __construct(#[\SensitiveParameter] private readonly string $key)
    {if(strlen($key)!==32||$key===str_repeat("\0",32))throw new \InvalidArgumentException('Invalid MFA key');}
    public function seal(string $user,#[\SensitiveParameter] string $seed):string
    {
        $aad=self::aad($user);if(strlen($seed)!==20)throw new \InvalidArgumentException('Invalid MFA seed');
        $nonce=random_bytes(24);return $nonce.sodium_crypto_aead_xchacha20poly1305_ietf_encrypt($seed,$aad,$nonce,$this->key);
    }
    public function open(string $user,#[\SensitiveParameter] string $sealed):string
    {
        $aad=self::aad($user);if(strlen($sealed)!==60)throw new \InvalidArgumentException('Invalid MFA envelope');
        $seed=sodium_crypto_aead_xchacha20poly1305_ietf_decrypt(substr($sealed,24),$aad,substr($sealed,0,24),$this->key);
        if($seed===false||strlen($seed)!==20)throw new \RuntimeException('MFA envelope unavailable');return $seed;
    }
    private static function aad(string $user):string
    {if(!preg_match('/\A[0-9a-f]{32}\z/D',$user))throw new \InvalidArgumentException('Invalid MFA account');return "celebritte-admin-totp-v1\0".hex2bin($user);}
    public function __debugInfo():array{return ['key'=>'[redacted]'];}
    public function __serialize():array{throw new \LogicException('MFA vault cannot be serialized');}
}
