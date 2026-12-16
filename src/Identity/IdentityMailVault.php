<?php
declare(strict_types=1);
namespace Celebritte\Identity;

/** Separate key from session, quota and OIDC; bind a bearer to its precise delivery context. */
final readonly class IdentityMailVault
{
    public function __construct(#[\SensitiveParameter] private string $key)
    {if(strlen($key)!==32||$key===str_repeat("\0",32))throw new \InvalidArgumentException('Invalid identity mail key');}
    public function seal(#[\SensitiveParameter] string $token,string $user,string $purpose,string $emailDigest,string $locale):string
    {
        $digest=Credentials::tokenDigest($token);$aad=self::aad($digest,$user,$purpose,$emailDigest,$locale);
        $iv=random_bytes(24);$raw=hex2bin($token);
        try{return $iv.sodium_crypto_aead_xchacha20poly1305_ietf_encrypt($raw,$aad,$iv,$this->key);}finally{sodium_memzero($raw);}
    }
    public function open(#[\SensitiveParameter] string $envelope,string $digest,string $user,string $purpose,string $emailDigest,string $locale):string
    {
        if(strlen($envelope)!==72)throw new \RuntimeException('Invalid mail envelope');
        $raw=sodium_crypto_aead_xchacha20poly1305_ietf_decrypt(substr($envelope,24),self::aad($digest,$user,$purpose,$emailDigest,$locale),substr($envelope,0,24),$this->key);
        if(!is_string($raw)||strlen($raw)!==32)throw new \RuntimeException('Mail proof not confirmed');
        try{$token=bin2hex($raw);if(!hash_equals($digest,Credentials::tokenDigest($token)))throw new \RuntimeException('Mail digest differs');return $token;}finally{sodium_memzero($raw);}
    }
    private static function aad(string $digest,string $user,string $purpose,string $emailDigest,string $locale):string
    {
        if(strlen($digest)!==32||strlen($user)!==16||strlen($emailDigest)!==32||!in_array($purpose,['VERIFY_EMAIL','RESET_PASSWORD'],true)||!in_array($locale,['es','en','pt'],true))throw new \InvalidArgumentException('Invalid mail context');
        return "celebritte-identity-mail-v1\0".$digest.$user.$emailDigest."\0".$purpose."\0".$locale;
    }
    public function __debugInfo():array{return ['vault'=>'[redacted]'];}
    public function __serialize():array{throw new \LogicException('Vault cannot be serialized');}
}
