<?php
declare(strict_types=1);
namespace Celebritte\Http;

/** Private dispatch boundary; activation is a trusted deployment decision, never a request field. */
final class IdentityEntry
{
    public static function rejectStatus(bool $enabled, #[\SensitiveParameter] array $server): ?int
    {
        // No configuration or database access while the release gate is closed.
        if (!$enabled) { return 503; }
        if (($server['HTTPS']??null)!=='on' || ($server['HTTP_HOST']??null)!=='celebritte.com') { return 403; }
        if (!in_array($server['REQUEST_URI']??null,['/auth/login','/auth/logout'],true)) { return 404; }
        if (!in_array($server['REQUEST_METHOD']??null,['GET','POST'],true)) { return 405; }
        foreach ($server as $name=>$value) {
            if (is_string($name) && (str_starts_with($name,'HTTP_X_FORWARDED_') || in_array($name,['HTTP_FORWARDED','HTTP_X_REAL_IP','HTTP_X_HTTP_METHOD_OVERRIDE','HTTP_X_METHOD_OVERRIDE','HTTP_TRANSFER_ENCODING','HTTP_CONTENT_ENCODING','CONTENT_ENCODING'],true))) { return 400; }
        }
        $peer=$server['REMOTE_ADDR']??null;
        if (!is_string($peer) || @inet_pton($peer)===false) { return 400; }
        return null;
    }

    /** The factory must be trusted, request-local and use production PDO in runtime. No fallback or retry. */
    public static function dispatch(bool $enabled, #[\SensitiveParameter] array $server,
        #[\SensitiveParameter] mixed $input, string $locale, int $now, callable $factory): IdentityWire
    {
        $status=self::rejectStatus($enabled,$server);
        if ($status!==null) { return IdentityWire::reject($status); }
        if (!is_resource($input) || get_resource_type($input)!=='stream') { return IdentityWire::reject(503); }
        if (!in_array($locale,['es','en','pt'],true) || $now<1) { return IdentityWire::reject(503); }
        try {
            $router=$factory();
            if (!$router instanceof IdentityRouter) { return IdentityWire::reject(503); }
            return $router->route($server,$input,$locale,$now);
        } catch (\Throwable) { return IdentityWire::reject(503); }
    }
}
