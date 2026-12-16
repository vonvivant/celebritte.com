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
        require_once __DIR__.'/SchemaSecurity.php';
        require_once __DIR__.'/PdoSchemaSecurity.php';
        $pdo=$database->connect();
        if($pdo->query('SELECT DATABASE()')->fetchColumn()!==$database->database||!str_contains((string)$pdo->query('SELECT VERSION()')->fetchColumn(),'MariaDB'))throw new \RuntimeException('Identity database not confirmed');
        PdoSchemaSecurity::columnRole($pdo,'identity_login');
        return self::assemble($identity,new PdoPasswordSessionStore($pdo));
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
