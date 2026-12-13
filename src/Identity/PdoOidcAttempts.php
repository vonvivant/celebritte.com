<?php
declare(strict_types=1);
namespace Celebritte\Identity;

/** Stores nonce/verifier encrypted and bound to the exact browser, client and state. */
final class PdoOidcAttempts implements OidcAttemptStore
{
    public function __construct(private readonly \PDO $pdo,#[\SensitiveParameter] private readonly string $key)
    {
        if(strlen($key)!==32||$key===str_repeat("\0",32)||$pdo->getAttribute(\PDO::ATTR_DRIVER_NAME)!=='mysql'||$pdo->getAttribute(\PDO::ATTR_ERRMODE)!==\PDO::ERRMODE_EXCEPTION||$pdo->getAttribute(\PDO::ATTR_EMULATE_PREPARES)||$pdo->getAttribute(\PDO::ATTR_PERSISTENT))throw new \InvalidArgumentException('Invalid OIDC store');
    }
    public function issue(OidcProvider $provider,string $state,string $browser,string $nonce,string $verifier,string $mode,?string $slug,string $locale,?string $baseDigest):void
    {
        foreach([$state,$nonce,$verifier] as $v)OidcEncoding::randomToken($v);
        if(!in_array($mode,['login','signup','link'],true)||!in_array($locale,['es','en','pt'],true)||($mode==='signup')!==($slug!==null)||($mode==='link')!==($baseDigest!==null)||($baseDigest!==null&&strlen($baseDigest)!==32))throw new \InvalidArgumentException('Invalid OIDC attempt');
        if($slug!==null)ProfileSlug::validate($slug);
        $s=hash('sha256',$state,true);$b=Credentials::tokenDigest($browser);$scope=self::scope($provider);
        $aad=self::aad($s,$b,$scope,$mode,$slug,$locale,$baseDigest);$iv=random_bytes(24);
        $sealed=$iv.sodium_crypto_aead_xchacha20poly1305_ietf_encrypt($nonce.$verifier,$aad,$iv,$this->key);
        $this->transaction(function()use($s,$b,$provider,$scope,$sealed,$mode,$slug,$locale,$baseDigest):bool{
            $this->q('DELETE FROM oidc_attempts WHERE expires_at<=UNIX_TIMESTAMP() ORDER BY expires_at LIMIT 100',[]);
            $this->one('INSERT INTO oidc_attempts(state_digest,browser_digest,provider,client_scope,secret_envelope,mode,slug,locale,base_digest,created_at,expires_at) VALUES(?,?,?,?,?,?,?,?,?,UNIX_TIMESTAMP(),UNIX_TIMESTAMP()+600)',[$s,$b,$provider->name,$scope,$sealed,$mode,$slug,$locale,$baseDigest]);
            return true;
        });
    }
    public function consume(OidcProvider $provider,string $state,string $browser):?array
    {
        OidcEncoding::randomToken($state);$s=hash('sha256',$state,true);$b=Credentials::tokenDigest($browser);$scope=self::scope($provider);
        return $this->transaction(function()use($s,$b,$provider,$scope):?array{
            $row=$this->q('SELECT secret_envelope,mode,slug,locale,base_digest,expires_at FROM oidc_attempts WHERE state_digest=? AND browser_digest=? AND provider=? AND client_scope=? FOR UPDATE',[$s,$b,$provider->name,$scope])->fetch(\PDO::FETCH_ASSOC);
            if($row===false)return null;
            $this->one('DELETE FROM oidc_attempts WHERE state_digest=? AND browser_digest=?',[$s,$b]);
            $now=$this->pdo->query('SELECT UNIX_TIMESTAMP()')->fetchColumn();
            if((!is_int($now)&&!is_string($now))||!preg_match('/\A[1-9][0-9]{0,11}\z/D',(string)$now)||(int)$now>253402300799)throw new \RuntimeException('Invalid OIDC clock');
            if((int)$row['expires_at']<=(int)$now)return null;
            $envelope=$row['secret_envelope'];
            if(!is_string($envelope)||strlen($envelope)!==126)throw new \RuntimeException('Invalid attempt envelope');
            $aad=self::aad($s,$b,$scope,$row['mode'],$row['slug'],$row['locale'],$row['base_digest']);
            $plain=sodium_crypto_aead_xchacha20poly1305_ietf_decrypt(substr($envelope,24),$aad,substr($envelope,0,24),$this->key);
            if($plain===false||strlen($plain)!==86)throw new \RuntimeException('Invalid attempt proof');
            try{$nonce=substr($plain,0,43);$verifier=substr($plain,43);OidcEncoding::randomToken($nonce);OidcEncoding::randomToken($verifier);}finally{sodium_memzero($plain);}
            return ['nonce'=>$nonce,'verifier'=>$verifier,'mode'=>$row['mode'],'slug'=>$row['slug'],'locale'=>$row['locale'],'baseDigest'=>$row['base_digest']];
        });
    }
    private static function scope(OidcProvider $p):string{return hash('sha256',$p->issuer."\0".$p->clientId."\0".$p->redirect,true);}
    private static function aad(string $s,string $b,string $scope,string $mode,?string $slug,string $locale,?string $base):string
    {return "celebritte-oidc-v1\0".$s.$b.$scope.$mode."\0".($slug??'')."\0".$locale."\0".($base??'');}
    private function q(string $sql,#[\SensitiveParameter] array $params):\PDOStatement{$q=$this->pdo->prepare($sql);if(!$q->execute($params))throw new \RuntimeException('OIDC query not confirmed');return $q;}
    private function one(string $sql,array $params):void{if($this->q($sql,$params)->rowCount()!==1)throw new \RuntimeException('OIDC write not confirmed');}
    private function transaction(callable $op):mixed
    {
        if($this->pdo->inTransaction())throw new \LogicException('Independent attempt transaction required');
        try{
            if((int)$this->pdo->query('SELECT @@autocommit')->fetchColumn()!==1||!$this->pdo->beginTransaction())throw new \RuntimeException('OIDC transaction unavailable');
            $out=$op();if(!$this->pdo->commit())throw new \RuntimeException('OIDC commit not confirmed');return $out;
        }catch(\Throwable){try{if($this->pdo->inTransaction())$this->pdo->rollBack();}catch(\Throwable){}throw new \RuntimeException('OIDC attempt not confirmed');}
    }
    public function __debugInfo():array{return ['store'=>'[redacted]'];}
    public function __serialize():array{throw new \LogicException('OIDC store cannot be serialized');}
}
