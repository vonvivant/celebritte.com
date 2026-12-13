<?php
declare(strict_types=1);
namespace Celebritte\Identity;

/** State is consumed before network exchange, not retried on uncertain network outcome. */
interface OidcAttemptStore
{
    public function issue(OidcProvider $provider,string $state,string $browser,string $nonce,string $verifier,string $mode,?string $slug,string $locale,?string $baseDigest):void;
    public function consume(OidcProvider $provider,string $state,string $browser):?array;
}
interface FederatedAccountStore
{
    public function authenticate(OidcIdentity $identity,string $mode,?string $slug,string $locale,?string $baseDigest):array;
}
final readonly class OidcFlow
{
    public function __construct(private OidcAttemptStore $attempts,private OidcClient $client,private FederatedAccountStore $accounts){}
    public function begin(OidcProvider $provider,string $mode,?string $slug,string $locale,?string $baseDigest=null):array
    {
        if(!in_array($mode,['login','signup','link'],true)||!in_array($locale,['es','en','pt'],true)||($mode==='signup')!==($slug!==null)||($mode==='link')!==($baseDigest!==null)||($baseDigest!==null&&strlen($baseDigest)!==32))throw new \InvalidArgumentException('Invalid OIDC intent');
        if($slug!==null)ProfileSlug::validate($slug);
        $state=OidcEncoding::generate();$browser=Credentials::issueToken();$nonce=OidcEncoding::generate();$verifier=OidcEncoding::generate();
        $this->attempts->issue($provider,$state,$browser,$nonce,$verifier,$mode,$slug,$locale,$baseDigest);
        return ['url'=>$provider->authorization($state,$nonce,$verifier),'browser'=>$browser];
    }
    public function cancel(OidcProvider $provider,#[\SensitiveParameter] string $state,#[\SensitiveParameter] string $browser):bool
    {OidcEncoding::randomToken($state);Credentials::tokenDigest($browser);return $this->attempts->consume($provider,$state,$browser)!==null;}

    public function complete(OidcProvider $provider,#[\SensitiveParameter] string $state,#[\SensitiveParameter] string $browser,#[\SensitiveParameter] string $code,?string $currentBase,int $now):array
    {
        OidcEncoding::randomToken($state);Credentials::tokenDigest($browser);OidcEncoding::code($code);
        if($now<1||$now>253402300799||($currentBase!==null&&strlen($currentBase)!==32))throw new \InvalidArgumentException('Invalid OIDC callback context');
        $attempt=$this->attempts->consume($provider,$state,$browser);
        if($attempt===null)return ['result'=>'NO_ATTEMPT'];
        $base=$attempt['baseDigest'];
        if($base!==null?($currentBase===null||!hash_equals($base,$currentBase)):($currentBase!==null))return ['result'=>'DENIED'];
        $identity=$this->client->identity($provider,$code,$attempt['verifier'],$attempt['nonce'],$now);
        // Time is checked by the account store after network I/O; token proof itself is bounded by nonce/attempt.
        return $this->accounts->authenticate($identity,$attempt['mode'],$attempt['slug'],$attempt['locale'],$base);
    }
}
