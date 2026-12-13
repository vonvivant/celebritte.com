<?php
declare(strict_types=1);
foreach (['Credentials','ProfileSlug','Registration','OidcProvider','OidcJwt','OidcClient','OidcFlow'] as $name) require __DIR__.'/../src/Identity/'.$name.'.php';
use Celebritte\Identity\{Credentials,OidcProvider,OidcEncoding,OidcIdentity,OidcTransport,OidcAttemptStore,FederatedAccountStore,OidcClient,OidcFlow};
set_error_handler(static function(int $severity,string $message):never{throw new ErrorException($message,0,$severity);});
final class Attempts implements OidcAttemptStore {
    public array $rows=[]; public int $consumes=0;
    public function issue(OidcProvider $provider,string $state,string $browser,string $nonce,string $verifier,string $mode,?string $slug,string $locale,?string $baseDigest):void {
        $this->rows[$state]=compact('browser','nonce','verifier','mode','slug','locale','baseDigest')+['issuer'=>$provider->issuer,'client'=>$provider->clientId];
    }
    public function consume(OidcProvider $provider,string $state,string $browser):?array {
        ++$this->consumes;$r=$this->rows[$state]??null;
        if($r===null||$r['browser']!==$browser||$r['issuer']!==$provider->issuer||$r['client']!==$provider->clientId)return null;
        unset($this->rows[$state]);return $r;
    }
}
final class Transport implements OidcTransport {
    public int $exchanges=0;public int $reads=0;public ?string $nonce=null;public bool $fail=false;public ?string $expectedVerifier=null;
    private OpenSSLAsymmetricKey $key;private array $jwk;
    public function __construct(private readonly int $now){
        $this->key=openssl_pkey_new(['private_key_bits'=>2048,'private_key_type'=>OPENSSL_KEYTYPE_RSA]);
        $rsa=openssl_pkey_get_details($this->key)['rsa'];$this->jwk=['kid'=>'flow-fixture','kty'=>'RSA','use'=>'sig','alg'=>'RS256','n'=>OidcEncoding::encode($rsa['n']),'e'=>OidcEncoding::encode($rsa['e'])];
    }
    public function exchange(OidcProvider $provider,string $code,string $verifier):array {
        ++$this->exchanges;
        if($this->fail)throw new RuntimeException('Synthetic exchange unavailable');
        if($verifier!==$this->expectedVerifier)throw new LogicException('Verifier mismatch');
        $c=['iss'=>$provider->issuer,'sub'=>'fixture-subject','aud'=>$provider->clientId,'nonce'=>$this->nonce,'iat'=>$this->now-1,'exp'=>$this->now+300,'email'=>'fixture@gmail.com','email_verified'=>true];
        $input=OidcEncoding::encode(json_encode(['alg'=>'RS256','kid'=>'flow-fixture'],JSON_THROW_ON_ERROR)).'.'.OidcEncoding::encode(json_encode($c,JSON_THROW_ON_ERROR));
        if(!openssl_sign($input,$signature,$this->key,OPENSSL_ALGO_SHA256))throw new RuntimeException('Fixture signing failed');
        return ['id_token'=>$input.'.'.OidcEncoding::encode($signature),'access_token'=>'fixture-access'];
    }
    public function keys(OidcProvider $provider):array{++$this->reads;return ['keys'=>[$this->jwk]];}
}
final class Accounts implements FederatedAccountStore {
    public array $calls=[];
    public function authenticate(OidcIdentity $identity,string $mode,?string $slug,string $locale,?string $baseDigest):array{
        $this->calls[]=[$identity,$mode,$slug,$locale,$baseDigest];return ['result'=>$mode==='link'?'LINKED':'AUTHENTICATED'];
    }
}
$n=0;function ck(bool $ok):void{global $n;if(!$ok)throw new RuntimeException('Assertion '.($n+1));++$n;}
function reject(callable $f,string $class=InvalidArgumentException::class):void{try{$f();}catch(Throwable $e){ck($e instanceof $class);return;}ck(false);}
$now=1800000000;$google=new OidcProvider('google','fixture-client',str_repeat('x',32));$other=new OidcProvider('google','other-client',str_repeat('y',32));
$attempts=new Attempts();$transport=new Transport($now);$client=new OidcClient($transport);$accounts=new Accounts();$flow=new OidcFlow($attempts,$client,$accounts);
$base=random_bytes(32);$begin=function(string $mode='login',?string $slug=null,?string $digest=null)use($flow,$google,$attempts,$transport):array{
    $out=$flow->begin($google,$mode,$slug,'pt',$digest);parse_str(parse_url($out['url'],PHP_URL_QUERY),$q);$r=$attempts->rows[$q['state']];
    $transport->nonce=$r['nonce'];$transport->expectedVerifier=$r['verifier'];
    ck($q['code_challenge']===OidcEncoding::encode(hash('sha256',$r['verifier'],true))&&$q['nonce']===$r['nonce']&&$out['browser']===$r['browser']);
    return [$q['state'],$out['browser']];
};
foreach([['bad',null,'pt',null],['signup','admin','pt',null],['link',null,'pt',null],['login',null,'xx',null]] as [$mode,$slug,$locale,$digest])reject(fn()=>$flow->begin($google,$mode,$slug,$locale,$digest));
ck($attempts->rows===[]);
[$s,$b]=$begin('signup','fixture-profile');$complete=fn(string $state,string $browser,?string $digest=null,int $clock=1800000000)=>$flow->complete($google,$state,$browser,'code',$digest,$clock);
foreach([0,253402300800] as $clock)reject(fn()=>$complete($s,$b,null,$clock));reject(fn()=>$complete($s,$b,'bad'));reject(fn()=>$complete('bad',$b));reject(fn()=>$complete($s,'bad'));
ck($attempts->consumes===0&&$transport->exchanges===0&&isset($attempts->rows[$s]));
ck($complete($s,Credentials::issueToken())===['result'=>'NO_ATTEMPT']);ck($flow->complete($other,$s,$b,'code',null,$now)===['result'=>'NO_ATTEMPT']);ck(isset($attempts->rows[$s])&&$transport->exchanges===0);
ck($complete($s,$b)===['result'=>'AUTHENTICATED']);ck(!isset($attempts->rows[$s])&&$transport->exchanges===1&&$transport->reads===1);
[$identity,$mode,$slug,$locale,$digest]=$accounts->calls[0];ck($identity->authoritativeEmail&&$identity->subject==='fixture-subject'&&$identity->validUntil===$now+300&&$mode==='signup'&&$slug==='fixture-profile'&&$locale==='pt'&&$digest===null);
ck($complete($s,$b)===['result'=>'NO_ATTEMPT']&&$transport->exchanges===1&&count($accounts->calls)===1);
[$s,$b]=$begin('link',null,$base);ck($complete($s,$b,random_bytes(32))===['result'=>'DENIED']&&$transport->exchanges===1&&!isset($attempts->rows[$s]));
[$s,$b]=$begin('link',null,$base);ck($complete($s,$b,$base)===['result'=>'LINKED']&&$accounts->calls[1][4]===$base);
[$s,$b]=$begin();ck(!$flow->cancel($other,$s,$b)&&isset($attempts->rows[$s]));ck($flow->cancel($google,$s,$b)&&!$flow->cancel($google,$s,$b));
[$s,$b]=$begin();$transport->fail=true;reject(fn()=>$complete($s,$b),RuntimeException::class);ck(!isset($attempts->rows[$s])&&$complete($s,$b)===['result'=>'NO_ATTEMPT']&&count($accounts->calls)===2);
$calls=$transport->exchanges;$nonce=OidcEncoding::generate();$verifier=OidcEncoding::generate();
foreach([['bad code',$verifier,$nonce,$now],['code','bad',$nonce,$now],['code',$verifier,'bad',$now],['code',$verifier,$nonce,0],['code',$verifier,$nonce,253402300800]] as $args)reject(fn()=>$client->identity($google,...$args));
ck($transport->exchanges===$calls);
echo "$n OIDC flow checks passed (signed tokens; simulated persistence and transport)\n";
