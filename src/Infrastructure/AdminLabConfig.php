<?php
declare(strict_types=1);
namespace Celebritte\Infrastructure;

use Celebritte\Admin\{AdminSeedVault,AdminThrottle,PdoAdminAccess,PdoAdminPrices,PdoAdminOffers,PdoAdminModeration};
use Celebritte\Security\{SessionTransport,FileRateLimitStore};
use Celebritte\Http\{AdminLabRouter,PdoAdminLabBackend};

/** Private, explicitly enabled sandbox configuration; all keys independent. */
final readonly class AdminLabConfig
{
    private function __construct(public bool $enabled,private string $directory,#[\SensitiveParameter] private string $vaultKey,#[\SensitiveParameter] private string $csrfKey,#[\SensitiveParameter] private string $quotaKey){}
    public static function load(string $directory,string $webRoot,string $appRoot):self
    {
        clearstatcache();$web=realpath($webRoot);$app=realpath($appRoot);$dir=realpath($directory);
        if($web===false||$app===false||$dir!==$directory||!is_dir($web)||!is_dir($app))throw new \RuntimeException('Invalid admin roots');
        foreach([$web,$app] as $root)if(self::within($dir,$root)||self::within($root,$dir))throw new \RuntimeException('Admin configuration overlaps application');
        $owner=self::privateDirectory($dir);
        if(self::privateDirectory($dir.'/quotas')!==$owner||!is_writable($dir.'/quotas'))throw new \RuntimeException('Unsafe admin quota directory');
        foreach(['quota.lock','quota.json'] as $file)self::readPrivate($dir.'/quotas/'.$file,$owner,1048576);
        $raw=self::readPrivate($dir.'/admin.json',$owner,4096);
        try{$v=json_decode($raw,true,4,JSON_THROW_ON_ERROR);}catch(\JsonException){throw new \RuntimeException('Invalid admin configuration');}
        $keys=['enabled','environment','vaultKey','csrfKey','quotaKey'];
        if(!is_array($v)||count($v)!==count($keys)||array_diff($keys,array_keys($v))||!is_bool($v['enabled'])||$v['environment']!=='sandbox')throw new \RuntimeException('Invalid admin configuration');
        foreach(['vaultKey','csrfKey','quotaKey'] as $key)if(!is_string($v[$key])||!preg_match('/\A[0-9a-f]{64}\z/D',$v[$key])||$v[$key]===str_repeat('0',64))throw new \RuntimeException('Invalid admin key');
        if(count(array_unique([$v['vaultKey'],$v['csrfKey'],$v['quotaKey']]))!==3)throw new \RuntimeException('Reused admin key');
        return new self($v['enabled'],$dir,hex2bin($v['vaultKey']),hex2bin($v['csrfKey']),hex2bin($v['quotaKey']));
    }
    public function vault():AdminSeedVault{return new AdminSeedVault($this->vaultKey);}
    public function router(\PDO $pdo,string $database,?\PDO $prices=null,?\PDO $offers=null,?\PDO $moderation=null):AdminLabRouter
    {
        if(!$this->enabled||!preg_match('/\Acelebritte_lab_[a-zA-Z0-9_]{1,40}\z/D',$database)||$pdo->query('SELECT DATABASE()')->fetchColumn()!==$database||!str_contains((string)$pdo->query('SELECT VERSION()')->fetchColumn(),'MariaDB'))throw new \RuntimeException('Disposable admin lab required');
        $quota=new AdminThrottle(new FileRateLimitStore($this->directory.'/quotas'),$this->quotaKey);
        if($prices===null||$offers===null||$moderation===null)throw new \RuntimeException('Separate administrative connections required');
        return self::assembleRestricted($pdo,$prices,$offers,$moderation,$database,$this->vault(),$quota,new SessionTransport($this->csrfKey));
    }
    /** Authorization and audit remain in each operation's own transaction; no broad credential fallback. */
    public static function assembleRestricted(\PDO $elevation,\PDO $prices,\PDO $offers,\PDO $moderation,string $database,AdminSeedVault $vault,AdminThrottle $quota,SessionTransport $transport):AdminLabRouter
    {
        require_once __DIR__.'/SchemaSecurity.php';require_once __DIR__.'/PdoSchemaSecurity.php';
        if(!preg_match('/\Acelebritte_lab_[a-zA-Z0-9_]{1,40}\z/D',$database))throw new \RuntimeException('Disposable admin lab required');
        foreach(['admin_elevation'=>$elevation,'admin_prices'=>$prices,'admin_offers'=>$offers,'admin_moderation'=>$moderation] as $role=>$pdo){
            if($pdo->query('SELECT DATABASE()')->fetchColumn()!==$database||!str_contains((string)$pdo->query('SELECT VERSION()')->fetchColumn(),'MariaDB'))throw new \RuntimeException('Admin database mismatch');
            PdoSchemaSecurity::columnRole($pdo,$role);
        }
        return new AdminLabRouter(new PdoAdminLabBackend(new PdoAdminAccess($elevation,$vault,$quota),new PdoAdminPrices($prices,new PdoAdminAccess($prices,$vault,$quota)),new PdoAdminOffers($offers,new PdoAdminAccess($offers,$vault,$quota)),new PdoAdminModeration($moderation,new PdoAdminAccess($moderation,$vault,$quota))),$transport,$quota);
    }
    public function readSeed(string $user):string
    {
        if(!preg_match('/\A[0-9a-f]{32}\z/D',$user))throw new \InvalidArgumentException('Invalid account');
        $raw=self::readPrivate($this->directory.'/enrollment-'.$user.'.base32',self::privateDirectory($this->directory),33);
        if(!preg_match('/\A[A-Z2-7]{32}\n\z/D',$raw))throw new \RuntimeException('Invalid staged seed');
        return \Celebritte\Admin\AdminSeedText::decode(substr($raw,0,-1));
    }
    /** The operator reads the resulting private file into an authenticator; never print seed in CLI output. */
    public function prepareSeed(string $user):void
    {
        if(!preg_match('/\A[0-9a-f]{32}\z/D',$user))throw new \InvalidArgumentException('Invalid account');
        self::privateDirectory($this->directory);
        $file=$this->directory.'/enrollment-'.$user.'.base32';$seed=random_bytes(20);
        try{$text=\Celebritte\Admin\AdminSeedText::encode($seed)."\n";}finally{sodium_memzero($seed);}
        $old=umask(0077);$h=null;$created=false;$ok=false;
        try{
            $h=@fopen($file,'xb');if($h===false)throw new \RuntimeException('Enrollment already exists or unavailable');$created=true;
            if(!chmod($file,0600)||fwrite($h,$text)!==strlen($text)||!fflush($h)||!fsync($h))throw new \RuntimeException('Enrollment write unconfirmed');$ok=true;
        }finally{if(is_resource($h))fclose($h);umask($old);sodium_memzero($text);if($created&&!$ok)@unlink($file);}
    }
    public function __debugInfo():array{return ['configuration'=>'[redacted]'];}
    public function __serialize():array{throw new \LogicException('Configuration cannot be serialized');}
    private static function within(string $p,string $root):bool{return $p===$root||str_starts_with($p,rtrim($root,'/').'/');}
    private static function privateDirectory(string $dir):int
    {clearstatcache(true,$dir);$s=@lstat($dir);if($s===false||realpath($dir)!==$dir||($s['mode']&0177777)!==0040700)throw new \RuntimeException('Private admin directory required');return $s['uid'];}
    private static function readPrivate(string $file,int $owner,int $max):string
    {
        clearstatcache(true,$file);$a=@lstat($file);if($a===false||$a['uid']!==$owner||$a['nlink']!==1||!in_array($a['mode']&0177777,[0100400,0100600],true)||$a['size']>$max)throw new \RuntimeException('Unsafe admin file');
        $h=@fopen($file,'rb');if($h===false)throw new \RuntimeException('Admin file unavailable');
        try{$b=fstat($h);$raw=stream_get_contents($h,$max+1);$c=fstat($h);if($b===false||$c===false||$raw===false||strlen($raw)!==$a['size']||strlen($raw)>$max)throw new \RuntimeException('Admin file changed');foreach(['dev','ino','uid','gid','mode','nlink','size','mtime','ctime'] as $k)if($a[$k]!==$b[$k]||$b[$k]!==$c[$k])throw new \RuntimeException('Admin file changed');return $raw;}finally{fclose($h);}
    }
}
