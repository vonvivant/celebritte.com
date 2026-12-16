<?php
declare(strict_types=1);
namespace Celebritte\Infrastructure;

use Celebritte\Identity\{OidcProvider,OidcFlow,OidcClient,OidcCurl,OidcQuota,PdoOidcAttempts,PdoFederatedAccounts};
use Celebritte\Security\{SessionTransport,FileRateLimitStore};
use Celebritte\Http\OidcLabRouter;

/** Explicit laboratory config. No secrets in web root, logs, browser or repository. */
final readonly class OidcLabConfig
{
    private function __construct(public bool $enabled,private array $providers,#[\SensitiveParameter] private string $vault,#[\SensitiveParameter] private string $quota,private string $directory){}
    public static function load(string $directory,string $webRoot,string $appRoot):self
    {
        clearstatcache();$dir=realpath($directory);$web=realpath($webRoot);$app=realpath($appRoot);
        if($dir!==$directory||$web===false||$app===false||!is_dir($web)||!is_dir($app))throw new \RuntimeException('Invalid OIDC roots');
        foreach([$web,$app] as $root)if(self::within($dir,$root)||self::within($root,$dir))throw new \RuntimeException('OIDC root overlap');
        $owner=self::privateDirectory($dir);
        if(self::privateDirectory($dir.'/quotas')!==$owner||!is_writable($dir.'/quotas'))throw new \RuntimeException('Unsafe quota root');
        foreach(['quota.lock','quota.json'] as $file)self::read($dir.'/quotas/'.$file,$owner,1048576);
        $v=json_decode(self::read($dir.'/oidc.json',$owner,8192),true,8,JSON_THROW_ON_ERROR);
        $fields=['enabled','environment','vaultKey','quotaKey','providers'];
        if(!is_array($v)||count($v)!==count($fields)||array_diff($fields,array_keys($v))||!is_bool($v['enabled'])||$v['environment']!=='sandbox'||!is_array($v['providers'])||!array_is_list($v['providers'])||count($v['providers'])<1||count($v['providers'])>2)throw new \RuntimeException('Invalid OIDC configuration');
        foreach(['vaultKey','quotaKey'] as $key)if(!is_string($v[$key])||!preg_match('/\A[0-9a-f]{64}\z/D',$v[$key])||$v[$key]===str_repeat('0',64))throw new \RuntimeException('Invalid OIDC key');
        if(hash_equals($v['vaultKey'],$v['quotaKey']))throw new \RuntimeException('Reused OIDC key');
        $providers=[];
        foreach($v['providers'] as $p){
            if(!is_array($p)||count($p)!==4||array_diff(['name','clientId','secret','tenant'],array_keys($p))||!is_string($p['name'])||!is_string($p['clientId'])||!is_string($p['secret'])||($p['tenant']!==null&&!is_string($p['tenant']))||isset($providers[$p['name']]))throw new \RuntimeException('Invalid provider configuration');
            $providers[$p['name']]=new OidcProvider($p['name'],$p['clientId'],$p['secret'],$p['tenant']);
        }
        return new self($v['enabled'],array_values($providers),hex2bin($v['vaultKey']),hex2bin($v['quotaKey']),$dir);
    }
    public function router(\PDO $pdo,string $database,IdentityConfig $identity,?\PDO $accountsPdo=null,?\PDO $proofPdo=null):OidcLabRouter
    {
        if(!$this->enabled||!extension_loaded('curl')||!preg_match('/\Acelebritte_lab_[a-zA-Z0-9_]{1,40}\z/D',$database)||$pdo->query('SELECT DATABASE()')->fetchColumn()!==$database||!str_contains((string)$pdo->query('SELECT VERSION()')->fetchColumn(),'MariaDB'))throw new \RuntimeException('Disposable OIDC lab required');
        if(count(array_unique([$this->vault,$this->quota,$identity->csrfKey(),$identity->quotaKey()]))!==4)throw new \RuntimeException('Reused identity keys');
        if($accountsPdo===null||$proofPdo===null)throw new \RuntimeException('Separate OIDC connections required');
        self::auditConnections($pdo,$accountsPdo,$proofPdo,$database);
        $accounts=new PdoFederatedAccounts($accountsPdo);$proof=new PdoFederatedAccounts($proofPdo);
        $flow=new OidcFlow(new PdoOidcAttempts($pdo,$this->vault),new OidcClient(new OidcCurl()),$accounts);
        return new OidcLabRouter($this->providers,$flow,new SessionTransport($identity->csrfKey()),new OidcQuota(new FileRateLimitStore($this->directory.'/quotas'),$this->quota),$proof);
    }
    /** Verify distinct service credentials before constructing any provider flow. */
    public static function auditConnections(\PDO $attempts,\PDO $accounts,\PDO $proof,string $database):void
    {
        require_once __DIR__.'/SchemaSecurity.php';require_once __DIR__.'/PdoSchemaSecurity.php';
        foreach(['oidc_attempts'=>$attempts,'oidc_accounts'=>$accounts,'oidc_link_proof'=>$proof] as $role=>$pdo){
            if($pdo->query('SELECT DATABASE()')->fetchColumn()!==$database||!str_contains((string)$pdo->query('SELECT VERSION()')->fetchColumn(),'MariaDB'))throw new \RuntimeException('OIDC database mismatch');
            PdoSchemaSecurity::columnRole($pdo,$role);
        }
    }
    private static function within(string $p,string $root):bool{return $p===$root||str_starts_with($p,rtrim($root,'/').'/');}
    private static function privateDirectory(string $dir):int
    {clearstatcache(true,$dir);$s=@lstat($dir);if($s===false||realpath($dir)!==$dir||($s['mode']&0177777)!==0040700)throw new \RuntimeException('Private OIDC directory required');return $s['uid'];}
    private static function read(string $file,int $owner,int $max):string
    {
        clearstatcache(true,$file);$a=@lstat($file);
        if($a===false||$a['uid']!==$owner||$a['nlink']!==1||!in_array($a['mode']&0177777,[0100400,0100600],true)||$a['size']>$max)throw new \RuntimeException('Unsafe OIDC file');
        $h=@fopen($file,'rb');if($h===false)throw new \RuntimeException('OIDC file unavailable');
        try{$b=fstat($h);$raw=stream_get_contents($h,$max+1);$c=fstat($h);if($b===false||$c===false||$raw===false||strlen($raw)!==$a['size']||strlen($raw)>$max)throw new \RuntimeException('OIDC file changed');foreach(['dev','ino','uid','gid','mode','nlink','size','mtime','ctime'] as $k)if($a[$k]!==$b[$k]||$b[$k]!==$c[$k])throw new \RuntimeException('OIDC file changed');return $raw;}finally{fclose($h);}
    }
    public function __debugInfo():array{return ['config'=>'[redacted]'];}
    public function __serialize():array{throw new \LogicException('OIDC configuration cannot be serialized');}
}
