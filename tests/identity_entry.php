<?php
declare(strict_types=1);
namespace Celebritte\Http {
    // Contract doubles only; the earlier integration suite exercises the real router separately.
    final readonly class IdentityWire {
        public function __construct(public int $status) {}
        public static function reject(int $status): self { return new self($status); }
    }
    final class IdentityRouter {
        public int $calls=0;
        public function route(array $server,mixed $input,string $locale,int $now): IdentityWire {
            ++$this->calls; return new IdentityWire(204);
        }
    }
}
namespace {
    use Celebritte\Http\{IdentityEntry,IdentityRouter};
    require __DIR__.'/../src/Http/IdentityEntry.php';
    $n=0;
    function checkEntry(bool $ok): void { global $n; ++$n; if (!$ok) { throw new RuntimeException('FAIL entry assertion '.$n); } }
    $server=['HTTPS'=>'on','HTTP_HOST'=>'celebritte.com','REQUEST_URI'=>'/auth/login','REQUEST_METHOD'=>'GET','REMOTE_ADDR'=>'192.0.2.1'];
    $f=fopen('php://temp','w+b'); $calls=0; $router=new IdentityRouter();
    $factory=function() use (&$calls,$router) { ++$calls; return $router; };
    try {
        foreach ([$server,[],array_replace($server,['HTTP_X_FORWARDED_PROTO'=>'https','CELEBRITTE_ENABLED'=>'1'])] as $s) {
            checkEntry(IdentityEntry::dispatch(false,$s,$f,'es',1700000000,$factory)->status===503);
        }
        foreach (['HTTPS'=>['off',403],'HTTP_HOST'=>['evil.example',403],'REQUEST_URI'=>['/auth/login?x=1',404],'REQUEST_METHOD'=>['PUT',405],'REMOTE_ADDR'=>['bad',400],'HTTP_FORWARDED'=>['for=192.0.2.1',400],'HTTP_X_FORWARDED_PROTO'=>['https',400],'HTTP_TRANSFER_ENCODING'=>['chunked',400],'HTTP_X_METHOD_OVERRIDE'=>['POST',400]] as $key=>[$bad,$status]) {
            checkEntry(IdentityEntry::dispatch(true,array_replace($server,[$key=>$bad]),$f,'es',1700000000,$factory)->status===$status);
        }
        checkEntry(IdentityEntry::dispatch(true,$server,null,'es',1700000000,$factory)->status===503);
        checkEntry(IdentityEntry::dispatch(true,$server,$f,'invalid',1700000000,$factory)->status===503);
        checkEntry(IdentityEntry::dispatch(true,$server,$f,'es',0,$factory)->status===503);
        checkEntry($calls===0 && $router->calls===0);
        foreach (['/auth/login','/auth/logout'] as $route) foreach (['GET','POST'] as $method) {
            checkEntry(IdentityEntry::dispatch(true,array_replace($server,['REQUEST_URI'=>$route,'REQUEST_METHOD'=>$method]),$f,'pt',1700000000,$factory)->status===204);
        }
        checkEntry($calls===4 && $router->calls===4);
        $fail=function() use (&$calls) { ++$calls; throw new RuntimeException('private'); };
        checkEntry(IdentityEntry::dispatch(true,$server,$f,'es',1700000000,$fail)->status===503 && $calls===5);
        checkEntry(IdentityEntry::dispatch(true,$server,$f,'es',1700000000,fn()=>null)->status===503);
    } finally { fclose($f); }
    echo "OK: $n entry assertions (contract doubles)\n";
}
