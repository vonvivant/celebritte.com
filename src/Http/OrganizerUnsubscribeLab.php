<?php
declare(strict_types=1);
namespace Celebritte\Http;

use Celebritte\Event\OrganizerUnsubscribeBackend;
use Celebritte\Security\UnsubscribeThrottle;

/** Fixed no-cookie laboratory route. GET never resolves a capability or changes consent. */
final class OrganizerUnsubscribeLab
{
    public const PATH='/mail-preferences-lab';
    public static function link(#[\SensitiveParameter] string $token):string
    {
        if (!preg_match('/\A[0-9a-f]{64}\z/D',$token)) throw new \InvalidArgumentException('Invalid capability');
        return 'https://celebritte.com'.self::PATH.'#'.$token;
    }
    public static function dispatch(bool $enabled,#[\SensitiveParameter] array $server,#[\SensitiveParameter] mixed $input,UnsubscribeThrottle $quota,callable $factory):GuestEventResponse
    {
        if (!$enabled) return GuestEventResponse::error(503);
        try {
            if (($server['HTTPS']??null)!=='on'||($server['HTTP_HOST']??null)!=='celebritte.com') return GuestEventResponse::error(403);
            foreach ($server as $k=>$v) if (is_string($k)&&(str_starts_with($k,'HTTP_X_FORWARDED_')||in_array($k,['HTTP_FORWARDED','HTTP_X_REAL_IP','HTTP_X_HTTP_METHOD_OVERRIDE','HTTP_X_METHOD_OVERRIDE','HTTP_TRANSFER_ENCODING','HTTP_CONTENT_ENCODING','CONTENT_ENCODING','TRANSFER_ENCODING'],true))) return GuestEventResponse::error(400);
            if (($server['REQUEST_URI']??null)!==self::PATH) return GuestEventResponse::error(404);
            $method=$server['REQUEST_METHOD']??null;
            if (!in_array($method,['GET','POST'],true)) return GuestEventResponse::error(405,'GET, POST');
            $peer=$server['REMOTE_ADDR']??null;
            if (!is_string($peer)||@inet_pton($peer)===false) return GuestEventResponse::error(400);
            if (!is_resource($input)||get_resource_type($input)!=='stream') return GuestEventResponse::error(503);
            if ($method==='GET') {
                $byte=@fread($input,1);
                if ($byte===false||($byte===''&&!feof($input))) return GuestEventResponse::error(503);
                if ($byte!==''||!in_array($server['CONTENT_LENGTH']??'0',['','0'],true)) return GuestEventResponse::error(400);
                return GuestEventResponse::page(self::page());
            }
            if (($server['HTTP_ORIGIN']??null)!=='https://celebritte.com'||!in_array($server['HTTP_SEC_FETCH_SITE']??'same-origin',['same-origin'],true)) return GuestEventResponse::error(403);
            if (($server['CONTENT_TYPE']??null)!=='application/x-www-form-urlencoded') return GuestEventResponse::error(415);
            if (!array_key_exists('CONTENT_LENGTH',$server)) return GuestEventResponse::error(411);
            $length=$server['CONTENT_LENGTH'];
            if (!is_string($length)||!preg_match('/\A(?:0|[1-9][0-9]{0,9})\z/D',$length)) return GuestEventResponse::error(400);
            if ((int)$length>70) return GuestEventResponse::error(413);
            $body=@stream_get_contents($input,71);
            if ($body===false) return GuestEventResponse::error(503);
            if (strlen($body)>70) return GuestEventResponse::error(413);
            if ($length!=='70'||!preg_match('/\Atoken=([0-9a-f]{64})\z/D',$body,$m)) return GuestEventResponse::error(400);
            if (!$quota->allow($peer)) return GuestEventResponse::error(429);
            $backend=$factory();if (!$backend instanceof OrganizerUnsubscribeBackend) return GuestEventResponse::error(503);
            $backend->unsubscribe($m[1]);
            // Identical response for valid, expired and unknown capability; never confirms membership.
            return GuestEventResponse::project(['processed'=>true]);
        } catch (\Throwable) {return GuestEventResponse::error(503);}
    }
    private static function page():string
    {
        return <<<'HTML'
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Celebritte · Preferencias de correo</title><style>body{font:1rem system-ui,sans-serif;max-width:42rem;margin:3rem auto;padding:0 1.25rem;color:#25212a;background:#faf8fc}button{font:inherit;padding:.8rem 1.2rem;cursor:pointer}button:disabled{cursor:default}p{line-height:1.6}</style></head><body><main><h1>Preferencias de correo</h1><p>Podés solicitar la baja de los avisos opcionales del organizador y de Remember. No cancela tu cuenta, tu evento ni las comunicaciones esenciales de seguridad.</p><p lang="en">Stop optional organizer and Remember email. This does not cancel your account or essential security messages.</p><p lang="pt">Cancelar avisos opcionais do organizador e do Remember. Isso não cancela sua conta nem mensagens essenciais de segurança.</p><button id="confirm" type="button" disabled>Solicitar baja / Unsubscribe / Cancelar</button><p id="status" role="status" aria-live="polite">Usá el enlace recibido por correo.</p></main><script>(()=>{'use strict';const b=document.getElementById('confirm'),s=document.getElementById('status');let t=location.hash.slice(1);history.replaceState(null,'',location.pathname);if(!/^[0-9a-f]{64}$/.test(t)){t='';return}b.disabled=false;s.textContent='Confirmá la solicitud / Confirm your request / Confirme a solicitação.';b.onclick=async()=>{if(!t)return;b.disabled=true;try{const r=await fetch('/mail-preferences-lab',{method:'POST',credentials:'omit',redirect:'error',cache:'no-store',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:'token='+t});if(!r.ok||(await r.json()).processed!==true)throw Error();t='';s.textContent='Solicitud procesada. Si el enlace era válido, se aplicó la baja. / Request processed. / Solicitação processada.'}catch(e){s.textContent='No se confirmó la solicitud. Reintentá. / Retry. / Tente novamente.';b.disabled=false}}})();</script></body></html>
HTML;
    }
}
