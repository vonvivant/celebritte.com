<?php
declare(strict_types=1);
namespace Celebritte\Infrastructure;

use Celebritte\Event\{PdoOrganizerBackend,PdoOrganizerReadStore,PdoOrganizerRsvpWriter,PdoOrganizerContentWriter,PdoOwnerEvents};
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

    /** One request/operation; discard after uncertainty. Opt in to draft 003, draft 004 owner events and Remember preview independently in an explicitly prepared lab. */
    public static function assemble(\PDO $pdo,SessionTransport $transport,OrganizerThrottle $throttle,bool $notifications=false,bool $moneyGoals=false,bool $ownerEvents=false,bool $rememberPreview=false): OrganizerRouter
    {
        return new OrganizerRouter(new PdoOrganizerBackend(new PdoOrganizerReadStore($pdo,$notifications,$moneyGoals),new PdoOrganizerRsvpWriter($pdo),new PdoOrganizerContentWriter($pdo,$notifications,$moneyGoals)),$transport,$throttle,$ownerEvents?new PdoOwnerEvents($pdo):null,$rememberPreview);
    }
}
