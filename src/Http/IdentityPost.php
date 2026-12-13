<?php
declare(strict_types=1);
namespace Celebritte\Http;

use Celebritte\Security\{IdentityGateway, IdentityResult};

/** Transport rejection, with a fixed public status and no request details. */
final class RequestRejected extends \RuntimeException
{
    public function __construct(public readonly int $status) { parent::__construct('Identity request rejected'); }
}

/** Server-side adapter for direct HTTPS only. Never construct server context from form data. */
final readonly class IdentityPost
{
    private const MAX_BODY = 8192;
    private function __construct(public string $action, private string $peer,
        private ?string $origin, private ?string $fetchSite,
        #[\SensitiveParameter] private string $cookie, #[\SensitiveParameter] private array $fields) {}

    public function __debugInfo(): array { return ['action'=>$this->action,'request'=>'[redacted]']; }
    public function __serialize(): array { throw new \LogicException('Request cannot be serialized'); }

    /** Use actual server variables and a bounded read of php://input, not $_POST. */
    public static function parse(#[\SensitiveParameter] array $server, #[\SensitiveParameter] string $body): self
    {
        if (($server['HTTPS']??null)!=='on' || ($server['HTTP_HOST']??null)!=='celebritte.com') { throw new RequestRejected(403); }
        // Direct-mode only; deployment behind a proxy needs a separately reviewed trust contract.
        foreach ($server as $name=>$value) {
            if (is_string($name) && (str_starts_with($name,'HTTP_X_FORWARDED_') || in_array($name,['HTTP_FORWARDED','HTTP_X_REAL_IP','HTTP_X_HTTP_METHOD_OVERRIDE','HTTP_X_METHOD_OVERRIDE','HTTP_TRANSFER_ENCODING','HTTP_CONTENT_ENCODING','CONTENT_ENCODING'],true))) {
                throw new RequestRejected(400);
            }
        }
        $action=match($server['REQUEST_URI']??null) {
            '/auth/login'=>'login', '/auth/logout'=>'logout', default=>throw new RequestRejected(404),
        };
        if (($server['REQUEST_METHOD']??null)!=='POST') { throw new RequestRejected(405); }
        if (($server['CONTENT_TYPE']??null)!=='application/x-www-form-urlencoded') { throw new RequestRejected(415); }
        $length=$server['CONTENT_LENGTH']??null;
        if ($length===null) { throw new RequestRejected(411); }
        if (!is_string($length) || preg_match('/\A(?:0|[1-9][0-9]{0,9})\z/D',$length)!==1) { throw new RequestRejected(400); }
        if ((int)$length>self::MAX_BODY || strlen($body)>self::MAX_BODY) { throw new RequestRejected(413); }
        if ((int)$length!==strlen($body)) { throw new RequestRejected(400); }
        $peer=$server['REMOTE_ADDR']??null;
        if (!is_string($peer) || @inet_pton($peer)===false) { throw new RequestRejected(400); }
        $origin=self::header($server,'HTTP_ORIGIN',256);
        $fetchSite=self::header($server,'HTTP_SEC_FETCH_SITE',32);
        $cookie=self::header($server,'HTTP_COOKIE',8192)??'';
        $limits=$action==='login'?['email'=>254,'password'=>1024,'csrf'=>85]:['csrf'=>85];
        $fields=[];
        foreach (explode('&',$body) as $part) {
            $pair=explode('=',$part,2);
            if (count($pair)!==2 || !isset($limits[$pair[0]]) || array_key_exists($pair[0],$fields)
                || preg_match('/%(?![0-9a-fA-F]{2})/',$pair[1])===1) { throw new RequestRejected(400); }
            $value=urldecode($pair[1]);
            if (strlen($value)>$limits[$pair[0]] || str_contains($value,"\0")) { throw new RequestRejected(400); }
            $fields[$pair[0]]=$value;
        }
        if (count($fields)!==count($limits)) { throw new RequestRejected(400); }
        return new self($action,$peer,$origin,$fetchSite,$cookie,$fields);
    }

    private static function header(#[\SensitiveParameter] array $server,string $name,int $limit): ?string
    {
        if (!array_key_exists($name,$server)) { return null; }
        $value=$server[$name];
        if (!is_string($value) || strlen($value)>$limit || preg_match('/[\x00-\x1f\x7f,]/',$value)===1) { throw new RequestRejected(400); }
        return $value;
    }

    /** Gateway revalidates origin, CSRF and cookies and charges login quota before hashing. */
    public function dispatch(IdentityGateway $gateway,int $now): IdentityResult
    {
        return $this->action==='login'
            ? $gateway->login(true,'POST',$this->origin,$this->fetchSite,$this->cookie,$this->fields['csrf'],$this->peer,$this->fields['email'],$this->fields['password'],$now)
            : $gateway->logout(true,'POST',$this->origin,$this->fetchSite,$this->cookie,$this->fields['csrf'],$now,$this->peer);
    }
}
