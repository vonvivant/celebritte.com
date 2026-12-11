<?php
declare(strict_types=1);
namespace Celebritte\Infrastructure;

use Celebritte\Event\{PdoOrganizerBackend,PdoOrganizerReadStore,PdoOrganizerRsvpWriter,PdoOrganizerContentWriter};
use Celebritte\Http\OrganizerRouter;
use Celebritte\Security\{FileRateLimitStore,OrganizerThrottle,SessionTransport};

/** Request-local assembly only. No public activation, no migration and no SMTP. */
final class OrganizerBootstrap
{
    public static function production(IdentityConfig $identity,DatabaseConfig $database): OrganizerRouter
    {
        $pdo=$database->connect();
        return self::assemble($pdo,new SessionTransport($identity->csrfKey()),new OrganizerThrottle(new FileRateLimitStore($identity->quotaDirectory()),$identity->quotaKey()));
    }

    /** One router handles one request/operation; discard this connection after an uncertain outcome. */
    public static function assemble(\PDO $pdo,SessionTransport $transport,OrganizerThrottle $throttle): OrganizerRouter
    {
        return new OrganizerRouter(new PdoOrganizerBackend(new PdoOrganizerReadStore($pdo),new PdoOrganizerRsvpWriter($pdo),new PdoOrganizerContentWriter($pdo)),$transport,$throttle);
    }
}
