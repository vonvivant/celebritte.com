<?php
declare(strict_types=1);
namespace Celebritte\Infrastructure;

use Celebritte\Http\{IdentityHttp,IdentityRouter};
use Celebritte\Identity\{PasswordSession,PasswordSessionStore,PdoPasswordSessionStore};
use Celebritte\Security\{AuthThrottle,FileRateLimitStore,IdentityGateway,SessionTransport};

/** Trusted composition only; no global request, response emission, migrations or public entry point. */
final class IdentityBootstrap
{
    /** Use a fresh dedicated connection per request; never reuse after an uncertain operation. */
    public static function production(IdentityConfig $identity,DatabaseConfig $database): IdentityRouter
    {
        return self::assemble($identity,new PdoPasswordSessionStore($database->connect()));
    }

    /** Explicit store injection for laboratory tests; runtime must use production(). */
    public static function assemble(IdentityConfig $config,PasswordSessionStore $store): IdentityRouter
    {
        $transport=new SessionTransport($config->csrfKey());
        $throttle=new AuthThrottle(new FileRateLimitStore($config->quotaDirectory()),$config->quotaKey());
        $sessions=new PasswordSession($store,$config->dummyHash());
        return new IdentityRouter($transport,new IdentityHttp(new IdentityGateway($transport,$throttle,$sessions)));
    }
}
