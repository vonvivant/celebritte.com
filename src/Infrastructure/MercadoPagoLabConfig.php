<?php
declare(strict_types=1);
namespace Celebritte\Infrastructure;

use Celebritte\Billing\{MercadoPago,MercadoPagoCurl,MercadoPagoWebhook};

/** Sandbox-only private configuration, disjoint from application and public directories. */
final readonly class MercadoPagoLabConfig
{
    private function __construct(public bool $enabled,public string $merchant,public int $batchLimit,#[\SensitiveParameter] private string $accessToken,#[\SensitiveParameter] private string $webhookSecret,#[\SensitiveParameter] private string $quotaKey) {}
    public static function load(string $directory,string $webRoot,string $appRoot):self
    {
        clearstatcache();
        $web=realpath($webRoot);$app=realpath($appRoot);$dir=realpath($directory);
        if($web===false||$app===false||$dir!==$directory||!is_dir($web)||!is_dir($app))throw new \RuntimeException('Invalid configuration roots');
        foreach([$web,$app] as $root)if(self::within($dir,$root)||self::within($root,$dir))throw new \RuntimeException('Configuration overlaps application roots');
        $ds=@lstat($dir);
        if($ds===false||($ds['mode']&0177777)!==0040700)throw new \RuntimeException('Private configuration directory required');
        $file=$dir.'/mercadopago.json';$before=@lstat($file);
        if($before===false||$before['uid']!==$ds['uid']||$before['nlink']!==1||!in_array($before['mode']&0177777,[0100400,0100600],true)||$before['size']<2||$before['size']>4096)throw new \RuntimeException('Unsafe provider configuration');
        $handle=@fopen($file,'rb');if($handle===false)throw new \RuntimeException('Provider configuration unavailable');
        try{
            $opened=fstat($handle);$raw=stream_get_contents($handle,4097);$after=fstat($handle);
            if($opened===false||$after===false||$raw===false||!self::same($before,$opened)||!self::same($opened,$after)||strlen($raw)!==$before['size'])throw new \RuntimeException('Configuration changed');
            $data=json_decode($raw,true,8,JSON_THROW_ON_ERROR);
        }catch(\Throwable){throw new \RuntimeException('Invalid provider configuration');}finally{fclose($handle);}
        $keys=['enabled','environment','merchant','accessToken','webhookSecret','quotaKey','batchLimit'];
        if(!is_array($data)||count($data)!==count($keys)||array_diff($keys,array_keys($data))||!is_bool($data['enabled'])||$data['environment']!=='sandbox'||!is_string($data['merchant'])||!is_int($data['batchLimit'])||$data['batchLimit']<1||$data['batchLimit']>10||!is_string($data['accessToken'])||!preg_match('/\ATEST-[A-Za-z0-9_-]{15,507}\z/D',$data['accessToken'])||!is_string($data['webhookSecret'])||!preg_match('/\A[0-9a-fA-F]{32,128}\z/D',$data['webhookSecret'])||!is_string($data['quotaKey'])||!preg_match('/\A[0-9a-f]{64}\z/D',$data['quotaKey'])||$data['quotaKey']===str_repeat('0',64)||hash_equals(strtolower($data['webhookSecret']),$data['quotaKey']))throw new \RuntimeException('Invalid sandbox configuration fields');
        MercadoPago::numericId($data['merchant']);
        return new self($data['enabled'],$data['merchant'],$data['batchLimit'],$data['accessToken'],$data['webhookSecret'],hex2bin($data['quotaKey']));
    }
    public function provider():MercadoPago
    {if(!$this->enabled)throw new \RuntimeException('Provider disabled');return new MercadoPago(new MercadoPagoCurl($this->accessToken),$this->merchant,'sandbox');}
    public function verifier():MercadoPagoWebhook
    {if(!$this->enabled)throw new \RuntimeException('Provider disabled');return new MercadoPagoWebhook($this->webhookSecret);}
    public function quotaKey():string
    {if(!$this->enabled)throw new \RuntimeException('Provider disabled');return $this->quotaKey;}
    public function __debugInfo():array{return ['configuration'=>'[redacted]'];}
    public function __serialize():array{throw new \LogicException('Configuration cannot be serialized');}
    private static function within(string $p,string $root):bool{return $p===$root||str_starts_with($p,rtrim($root,'/').'/');}
    private static function same(array $a,array $b):bool
    {foreach(['dev','ino','uid','gid','mode','nlink','size','mtime','ctime'] as $k)if($a[$k]!==$b[$k])return false;return true;}
}
