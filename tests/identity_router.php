<?php
declare(strict_types=1);
namespace Celebritte\Security {
    // Isolated doubles for the router contract; do not load production dependencies in this process.
    final class SessionTransport {}
}
namespace Celebritte\Http {
    final class IdentityResponse {
        public function __construct(public int $status,private array $cookies=[]) {}
        public static function reject(int $status): self { return new self($status); }
        public function headers(): array {
            $h=[['Cache-Control','no-store']];
            if ($this->status!==204) { $h[]=['Content-Length','0']; }
            if ($this->status===405) { $h[]=['Allow','POST']; }
            foreach ($this->cookies as $cookie) { $h[]=['Set-Cookie',$cookie]; }
            return $h;
        }
    }
    final class IdentityForm {
        public static int $calls=0;
        public int $status=200;
        public static function render(array $server,\Celebritte\Security\SessionTransport $transport,string $locale,int $now): self { ++self::$calls; return new self(); }
        public function body(): string { return '<p>synthetic form</p>'; }
        public function headers(): array { return [['Cache-Control','no-store'],['Content-Type','text/html; charset=UTF-8'],['Content-Length',(string)strlen($this->body())]]; }
    }
    final class IdentityHttp {
        public int $calls=0,$status=204;
        public function handle(array $server,mixed $stream,int $now): IdentityResponse {
            ++$this->calls;
            return new IdentityResponse($this->status,$this->status===204?['fixture_a=one; Secure; HttpOnly','fixture_b=two; Secure; HttpOnly']:[]);
        }
    }
}
namespace {
    use Celebritte\Http\{IdentityRouter,IdentityWire,IdentityEmitter,IdentityForm,IdentityHttp,IdentityResponse};
    use Celebritte\Security\SessionTransport;
    require __DIR__.'/../src/Http/IdentityRouter.php';
    $post=new IdentityHttp(); $router=new IdentityRouter(new SessionTransport(),$post);
    $s=['HTTPS'=>'on','HTTP_HOST'=>'celebritte.com','REQUEST_URI'=>'/auth/login','REQUEST_METHOD'=>'GET'];
    function runRoute(IdentityRouter $router,array $server,string $body=''): IdentityWire {
        $f=fopen('php://temp','w+b'); fwrite($f,$body); rewind($f);
        try { return $router->route($server,$f,'es',1700000000); } finally { fclose($f); }
    }
    // Lab-only server branch, never a production entry point. Cookies contain synthetic values.
    if (PHP_SAPI==='cli-server') {
        if (($_SERVER['REMOTE_ADDR']??'')!=='127.0.0.1') { http_response_code(403); exit; }
        $method=$_SERVER['REQUEST_METHOD']; $s['REQUEST_METHOD']=$method;
        if (($_SERVER['REQUEST_URI']??'')==='/bad-credentials') { $post->status=401; }
        $f=fopen('php://input','rb');
        IdentityEmitter::emit($router->route($s,$f,'es',1700000000)); fclose($f); exit;
    }
    if (PHP_SAPI!=='cli') { exit(1); }
    $n=0;
    function checkRoute(bool $ok): void { global $n; ++$n; if (!$ok) { throw new RuntimeException('FAIL router assertion '.$n); } }
    foreach (['HTTPS'=>['off',403],'HTTP_HOST'=>['evil.example',403],'REQUEST_URI'=>['/auth/login?x=1',404],'REQUEST_METHOD'=>['HEAD',405]] as $key=>[$bad,$status]) {
        $a=$s; $a[$key]=$bad; $r=runRoute($router,$a); checkRoute($r->status===$status); checkRoute($r->body()===''); checkRoute(IdentityForm::$calls===0 && $post->calls===0);
    }
    $r=runRoute($router,array_replace($s,['REQUEST_METHOD'=>'PUT'])); checkRoute(in_array(['Allow','GET, POST'],$r->headers(),true)); checkRoute(!in_array(['Allow','POST'],$r->headers(),true));
    checkRoute(runRoute($router,$s,'x')->status===400); checkRoute(IdentityForm::$calls===0);
    checkRoute($router->route($s,null,'es',1700000000)->status===503);
    foreach (['/auth/login','/auth/logout'] as $route) {
        $a=array_replace($s,['REQUEST_URI'=>$route]); $r=runRoute($router,$a); checkRoute($r->status===200 && $r->body()==='<p>synthetic form</p>');
        $a['REQUEST_METHOD']='POST'; $r=runRoute($router,$a,'synthetic'); checkRoute($r->status===204 && $r->body()==='');
        checkRoute(array_values(array_filter($r->headers(),fn($h)=>$h[0]==='Set-Cookie'))===[['Set-Cookie','fixture_a=one; Secure; HttpOnly'],['Set-Cookie','fixture_b=two; Secure; HttpOnly']]);
    }
    checkRoute(IdentityForm::$calls===2 && $post->calls===2);
    $post->status=401; $r=runRoute($router,array_replace($s,['REQUEST_METHOD'=>'POST'])); checkRoute($r->status===400 && $r->body()==='');
    $post->status=429; checkRoute(runRoute($router,array_replace($s,['REQUEST_METHOD'=>'POST']))->status===429);
    ob_start(); var_dump($r); $dump=ob_get_clean(); checkRoute(!str_contains($dump,'headers'));
    try { serialize($r); checkRoute(false); } catch (LogicException) { checkRoute(true); }
    ob_start(); try { IdentityEmitter::emit($r); checkRoute(false); } catch (RuntimeException) { checkRoute(true); } finally { ob_end_clean(); }
    echo "OK: $n router assertions (contract doubles)\n";
}
