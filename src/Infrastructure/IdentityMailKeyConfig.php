<?php
declare(strict_types=1);
namespace Celebritte\Infrastructure;

use Celebritte\Identity\{IdentityMailVault,EmailKey};
use Celebritte\Event\OrganizerMailTransport;

/** Separate private key and explicit laboratory recipients. Paths originate only in trusted configuration. */
final readonly class IdentityMailKeyConfig
{
    private function __construct(private string $directory,private int $owner,#[\SensitiveParameter] private string $key){}
    public static function load(string $directory,string $webRoot,string $appRoot):self
    {
        $web=realpath($webRoot);$app=realpath($appRoot);
        if($web===false||$app===false||!is_dir($web)||!is_dir($app))throw new \RuntimeException('Invalid application roots');
        foreach([$web,$app] as $root)if(self::within($directory,$root)||self::within($root,$directory))throw new \RuntimeException('Identity mail key overlaps application');
        $owner=self::directory($directory);
        $raw=self::read($directory.'/identity-mail.hex',$owner,65);
        if(!preg_match('/\A[0-9a-f]{64}\n\z/D',$raw)||$raw===str_repeat('0',64)."\n")throw new \RuntimeException('Invalid identity mail key');
        return new self($directory,$owner,hex2bin(substr($raw,0,-1)));
    }
    public function vault():IdentityMailVault{return new IdentityMailVault($this->key);}
    public function assertSeparate(IdentityConfig $identity):void
    {
        if(hash_equals($this->key,$identity->csrfKey())||hash_equals($this->key,$identity->quotaKey()))throw new \RuntimeException('Reused identity mail key');
    }
    public function assertDisjoint(string $other):void
    {
        if(realpath($other)!==$other||self::within($other,$this->directory)||self::within($this->directory,$other))throw new \RuntimeException('Overlapping mail configuration roots');
    }
    public function laboratoryTransport(OrganizerMailTransport $inner):OrganizerMailTransport
    {
        if(self::directory($this->directory)!==$this->owner)throw new \RuntimeException('Identity mail key directory changed');
        $raw=self::read($this->directory.'/lab-recipients.json',$this->owner,8192);
        $v=json_decode($raw,true,8,JSON_THROW_ON_ERROR);
        if(!is_array($v)||!array_is_list($v)||count($v)<1||count($v)>10)throw new \RuntimeException('Explicit mail recipients required');
        $allowed=[];
        foreach($v as $email){
            if(!is_string($email)||EmailKey::normalize($email)!==$email||!preg_match('/\A[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\z/D',$email)||isset($allowed[$email]))throw new \RuntimeException('Invalid mail recipient list');
            $allowed[$email]=true;
        }
        return new class($inner,$allowed) implements OrganizerMailTransport{
            public function __construct(private readonly OrganizerMailTransport $inner,#[\SensitiveParameter] private readonly array $allowed){}
            public function send(#[\SensitiveParameter] string $address,string $subject,#[\SensitiveParameter] string $body):string
            {return isset($this->allowed[$address])?$this->inner->send($address,$subject,$body):'suppressed';}
            public function __debugInfo():array{return ['transport'=>'[redacted]'];}
            public function __serialize():array{throw new \LogicException('Transport cannot be serialized');}
        };
    }
    private static function within(string $path,string $root):bool{return $path===$root||str_starts_with($path,rtrim($root,'/').'/');}
    private static function directory(string $dir):int
    {
        clearstatcache(true,$dir);$s=@lstat($dir);
        if($s===false||realpath($dir)!==$dir||($s['mode']&0177777)!==0040700)throw new \RuntimeException('Private mail key directory required');
        return $s['uid'];
    }
    private static function same(array $a,array $b):bool
    {foreach(['dev','ino','uid','gid','mode','nlink','size','mtime','ctime'] as $k)if($a[$k]!==$b[$k])return false;return true;}
    private static function read(string $file,int $owner,int $max):string
    {
        clearstatcache(true,$file);$a=@lstat($file);
        if($a===false||realpath($file)!==$file||$a['uid']!==$owner||$a['nlink']!==1||!in_array($a['mode']&0177777,[0100400,0100600],true)||$a['size']>$max)throw new \RuntimeException('Unsafe identity mail file');
        $h=@fopen($file,'rb');if($h===false)throw new \RuntimeException('Identity mail file unavailable');
        try{
            $b=fstat($h);$raw=stream_get_contents($h,$max+1);$c=fstat($h);clearstatcache(true,$file);$d=@lstat($file);
            if($b===false||$c===false||$d===false||$raw===false||strlen($raw)!==$a['size']||strlen($raw)>$max||!self::same($a,$b)||!self::same($b,$c)||!self::same($c,$d))throw new \RuntimeException('Identity mail file changed');
            return $raw;
        }finally{fclose($h);}
    }
    public function __debugInfo():array{return ['mailKey'=>'[redacted]'];}
    public function __serialize():array{throw new \LogicException('Configuration cannot be serialized');}
}
