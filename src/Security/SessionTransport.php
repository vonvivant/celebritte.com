<?php
declare(strict_types=1);
namespace Celebritte\Security;

/** Pure HTTP transport helpers. No authentication, session lookup or response emission. */
final class SessionTransport
{
    private const ORIGIN = 'https://celebritte.com';
    public const SESSION = '__Host-celebritte_session';
    public const OIDC = '__Host-celebritte_oidc';
    public const ADMIN = '__Host-celebritte_admin';
    public const PREAUTH = '__Host-celebritte_preauth';
    private const PREAUTH_ACTIONS = ['login','register','verify_issue','verify_consume','reset_request','reset_consume','oidc_begin'];
    private const SESSION_ACTIONS = ['logout','organizer_rsvp_update','organizer_content_update','organizer_remember_preview','owner_event_mutation','owner_guest_mutation','owner_studio_mutation','owner_publication_mutation','owner_published_timing','owner_invitation_delivery','owner_invitation_recovery','guest_invitation_consent','owner_billing_mutation','admin_elevate','oidc_link','oidc_unlink'];
    private const ADMIN_ACTIONS=['admin_prices_mutation','admin_offers_mutation','admin_moderation_mutation','admin_logout'];
    private const CSRF_TTL = 600;

    public function __construct(#[\SensitiveParameter] private readonly string $key)
    {
        if (strlen($key)!==32) { throw new \InvalidArgumentException('32-byte CSRF key required'); }
    }
    public function __debugInfo(): array { return ['key'=>'[redacted]']; }
    public function __serialize(): array { throw new \LogicException('Transport cannot be serialized'); }

    /** Issue a fresh anonymous binding; never use it as a session credential. */
    public static function newPreauth(): string { return bin2hex(random_bytes(32)); }

    /** Values for separate Set-Cookie headers. Emit only over verified canonical HTTPS. */
    public static function cookie(string $name, #[\SensitiveParameter] string $value, int $maxAge): string
    {
        $limit = match($name) { self::SESSION=>43200, self::ADMIN=>900, self::OIDC=>600, self::PREAUTH=>600, default=>throw new \InvalidArgumentException('Unknown cookie') };
        if (!self::validBinding($value) || $maxAge<1 || $maxAge>$limit) { throw new \InvalidArgumentException('Invalid cookie'); }
        return $name.'='.$value.'; Max-Age='.$maxAge.'; Path=/; Secure; HttpOnly; SameSite='.(in_array($name,[self::SESSION,self::OIDC],true)?'Lax':'Strict');
    }

    public static function clear(string $name): string
    {
        if (!in_array($name,[self::SESSION,self::PREAUTH,self::ADMIN,self::OIDC],true)) { throw new \InvalidArgumentException('Unknown cookie'); }
        return $name.'=; Max-Age=0; Expires=Thu, 01 Jan 1970 00:00:00 GMT; Path=/; Secure; HttpOnly; SameSite='.(in_array($name,[self::SESSION,self::OIDC],true)?'Lax':'Strict');
    }

    /** Read raw Cookie header to reject duplicates, rather than rely on PHP's collapsed cookie map. */
    public static function readCookie(#[\SensitiveParameter] string $header,string $name): ?string
    {
        if (!in_array($name,[self::SESSION,self::PREAUTH,self::ADMIN,self::OIDC],true)) { throw new \InvalidArgumentException('Unknown cookie'); }
        if (strlen($header)>8192 || preg_match('/[\x00-\x1f\x7f]/',$header)===1) { return null; }
        $found=null;
        foreach (explode(';',$header) as $part) {
            $pair=explode('=',trim($part,' '),2);
            if (trim($pair[0],' ')!==$name) { continue; }
            if ($found!==null || count($pair)!==2 || $pair[0]!==$name || !self::validBinding($pair[1])) { return null; }
            $found=$pair[1];
        }
        return $found;
    }

    /** Server-render token bound to the exact cookie, action and short server-clock expiry. */
    public function csrf(string $name, #[\SensitiveParameter] string $binding,string $action,int $now): string
    {
        if (!self::validScope($name,$action) || !self::validBinding($binding) || $now<1 || $now>PHP_INT_MAX-self::CSRF_TTL) {
            throw new \InvalidArgumentException('Invalid CSRF context');
        }
        $expiry=(string)($now+self::CSRF_TTL);
        return $expiry.'.'.$this->mac($name,$binding,$action,$expiry);
    }

    /** Exact origin, POST and token required. Missing Fetch Metadata is allowed; missing Origin is not. */
    public function permits(string $method,?string $origin,?string $fetchSite,string $name,
        #[\SensitiveParameter] string $binding,string $action,#[\SensitiveParameter] string $token,int $now): bool
    {
        if ($method!=='POST' || $origin!==self::ORIGIN || ($fetchSite!==null && $fetchSite!=='same-origin')
            || !self::validScope($name,$action) || !self::validBinding($binding) || $now<1 || $now>PHP_INT_MAX-self::CSRF_TTL
            || strlen($token)>85 || preg_match('/\A([1-9][0-9]{0,18})\.([0-9a-f]{64})\z/D',$token,$parts)!==1) { return false; }
        $expiry=(int)$parts[1];
        if ((string)$expiry!==$parts[1] || $expiry<=$now || $expiry>$now+self::CSRF_TTL) { return false; }
        return hash_equals($this->mac($name,$binding,$action,$parts[1]),$parts[2]);
    }

    private function mac(string $name, #[\SensitiveParameter] string $binding,string $action,string $expiry): string
    {
        return hash_hmac('sha256',"celebritte-csrf-v1\0".$name."\0".$action."\0".$expiry."\0".$binding,$this->key);
    }
    private static function validBinding(#[\SensitiveParameter] string $value): bool { return preg_match('/\A[0-9a-f]{64}\z/D',$value)===1; }
    private static function validScope(string $name,string $action): bool
    {
        return match($name) { self::PREAUTH=>in_array($action,self::PREAUTH_ACTIONS,true), self::SESSION=>in_array($action,self::SESSION_ACTIONS,true), self::ADMIN=>in_array($action,self::ADMIN_ACTIONS,true), default=>in_array($action,['guest_rsvp_update','guest_inbox_submit'],true) && preg_match('/\A__Host-celebritte_guest_[0-9a-f]{32}\z/D',$name)===1 };
    }
}
