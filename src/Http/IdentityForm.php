<?php
declare(strict_types=1);
namespace Celebritte\Http;

use Celebritte\Security\SessionTransport;

/** Internal GET form descriptor. It never authenticates, revokes or emits HTTP. */
final readonly class IdentityForm
{
    private function __construct(public int $status, #[\SensitiveParameter] private array $headers,
        #[\SensitiveParameter] private string $body) {}

    public function headers(): array { return $this->headers; }
    public function body(): string { return $this->body; }
    public function __debugInfo(): array { return ['status'=>$this->status,'response'=>'[redacted]']; }
    public function __serialize(): array { throw new \LogicException('Form cannot be serialized'); }

    /** Trusted direct-HTTPS server context; GET must have no body (checked by IdentityRouter; framing is a server responsibility). */
    public static function render(#[\SensitiveParameter] array $server, SessionTransport $transport,string $locale,int $now): self
    {
        if (($server['HTTPS']??null)!=='on' || ($server['HTTP_HOST']??null)!=='celebritte.com') { return self::response(403); }
        foreach ($server as $name=>$value) {
            if (is_string($name) && (str_starts_with($name,'HTTP_X_FORWARDED_') || in_array($name,['HTTP_FORWARDED','HTTP_X_REAL_IP','HTTP_X_HTTP_METHOD_OVERRIDE','HTTP_X_METHOD_OVERRIDE','HTTP_TRANSFER_ENCODING','HTTP_CONTENT_ENCODING','CONTENT_ENCODING'],true))) {
                return self::response(400);
            }
        }
        $route=$server['REQUEST_URI']??null;
        if (!in_array($route,['/auth/login','/auth/logout'],true)) { return self::response(404); }
        if (($server['REQUEST_METHOD']??null)!=='GET') { return self::response(405); }
        if (!in_array($server['CONTENT_LENGTH']??null,[null,'0'],true) || !in_array($server['CONTENT_TYPE']??null,[null,''],true)) { return self::response(400); }
        $peer=$server['REMOTE_ADDR']??null;
        if (!is_string($peer) || @inet_pton($peer)===false) { return self::response(400); }
        $site=$server['HTTP_SEC_FETCH_SITE']??null;
        $origin=$server['HTTP_ORIGIN']??null;
        if (!in_array($site,[null,'none','same-origin'],true) || !in_array($origin,[null,'https://celebritte.com'],true)) { return self::response(403); }
        $cookie=$server['HTTP_COOKIE']??'';
        if (!is_string($cookie) || strlen($cookie)>8192 || preg_match('/[\x00-\x1f\x7f,]/',$cookie)===1) { return self::response(400); }
        $copy=match($locale) {
            'es'=>['Iniciar sesión','Cerrar sesión','Correo electrónico','Contraseña','Ingresar','Cerrar sesión'],
            'en'=>['Sign in','Sign out','Email address','Password','Sign in','Sign out'],
            'pt'=>['Entrar','Sair','E-mail','Senha','Entrar','Sair'],
            default=>null,
        };
        if ($copy===null) { return self::response(400); }
        try {
            $login=$route==='/auth/login';
            $setCookie=null;
            if ($login) {
                // Reuse a valid host-only anonymous binding so another tab does not invalidate a form.
                // It is never promoted into an authenticated session; login issues an independent bearer.
                if (str_contains($cookie,SessionTransport::SESSION)) { return self::response(403); }
                $binding=SessionTransport::readCookie($cookie,SessionTransport::PREAUTH);
                if (str_contains($cookie,SessionTransport::PREAUTH) && $binding===null) { return self::response(403); }
                $binding??=SessionTransport::newPreauth();
                $token=$transport->csrf(SessionTransport::PREAUTH,$binding,'login',$now);
                $setCookie=SessionTransport::cookie(SessionTransport::PREAUTH,$binding,600);
            } else {
                // A well-formed bearer is only a CSRF binding here, not proof of live identity.
                $binding=SessionTransport::readCookie($cookie,SessionTransport::SESSION);
                if ($binding===null) { return self::response(403); }
                $token=$transport->csrf(SessionTransport::SESSION,$binding,'logout',$now);
            }
            $title=$copy[$login?0:1];
            $html='<!doctype html><html lang="'.$locale.'"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>'.$title.' | Celebritte</title></head><body><main><h1>'.$title.'</h1><form method="post" action="'.$route.'" accept-charset="UTF-8"><input type="hidden" name="csrf" value="'.$token.'">';
            if ($login) {
                $html.='<label for="email">'.$copy[2].'</label><input id="email" name="email" type="email" autocomplete="username" maxlength="254" required><label for="password">'.$copy[3].'</label><input id="password" name="password" type="password" autocomplete="current-password" maxlength="1024" required>';
            }
            $html.='<button type="submit">'.$copy[$login?4:5].'</button></form></main></body></html>';
            return self::response(200,$html,$setCookie);
        } catch (\Throwable) { return self::response(503); }
    }

    private static function response(int $status, #[\SensitiveParameter] string $body='', #[\SensitiveParameter] ?string $cookie=null): self
    {
        $headers=[['Cache-Control','no-store'],['X-Robots-Tag','noindex, nofollow'],['Referrer-Policy','no-referrer'],['X-Content-Type-Options','nosniff'],['Content-Security-Policy',"default-src 'none'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'"],['Content-Length',(string)strlen($body)]];
        if ($status===200) { $headers[]=['Content-Type','text/html; charset=UTF-8']; }
        if ($status===405) { $headers[]=['Allow','GET']; }
        if ($cookie!==null) { $headers[]=['Set-Cookie',$cookie]; }
        return new self($status,$headers,$body);
    }
}
