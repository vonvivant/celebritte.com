<?php
declare(strict_types=1);
namespace Celebritte\Infrastructure;

use Celebritte\Event\{PdoOrganizerBackend,PdoOrganizerReadStore,PdoOrganizerRsvpWriter,PdoOrganizerContentWriter,PdoOwnerEvents};
use Celebritte\Http\OrganizerRouter;
use Celebritte\Security\{FileRateLimitStore,OrganizerThrottle,SessionTransport};

/** Request-local assembly only. No public activation, no migration and no SMTP. */
final class OrganizerBootstrap
{
    /** No public activation. The runtime factory rejects a single broad credential. */
    public static function production(IdentityConfig $identity,DatabaseConfig $database,?DatabaseConfig $rsvpDatabase=null,?DatabaseConfig $contentDatabase=null,?DatabaseConfig $ownerDatabase=null): OrganizerRouter
    {
        if($rsvpDatabase===null||$contentDatabase===null)throw new \RuntimeException('Independent organizer configurations required');
        foreach(array_filter([$rsvpDatabase,$contentDatabase,$ownerDatabase]) as $other)
            if($other->host!==$database->host||$other->port!==$database->port||$other->database!==$database->database)throw new \RuntimeException('Organizer connections must target the same database');
        return self::assembleRestricted($database->connect(),$rsvpDatabase->connect(),$contentDatabase->connect(),new SessionTransport($identity->csrfKey()),new OrganizerThrottle(new FileRateLimitStore($identity->quotaDirectory()),$identity->quotaKey()),$ownerDatabase?->connect());
    }

    /** Separate request-local, exact-grant credentials. Feature flags match the permitted SQL columns. */
    public static function assembleRestricted(\PDO $reader,\PDO $rsvp,\PDO $content,SessionTransport $transport,OrganizerThrottle $throttle,?\PDO $owner=null,bool $notifications=false,bool $moneyGoals=false,bool $rememberPreview=false,bool $eventTiming=false,bool $rememberRules=false,bool $rememberConsent=false,bool $rememberHistory=false,bool $mailSuppression=false):OrganizerRouter
    {
        require_once __DIR__.'/SchemaSecurity.php';require_once __DIR__.'/PdoSchemaSecurity.php';
        $db=$reader->query('SELECT DATABASE()')->fetchColumn();
        if(!is_string($db))throw new \RuntimeException('Organizer database unavailable');
        foreach(array_filter([$rsvp,$content,$owner]) as $pdo)if($pdo->query('SELECT DATABASE()')->fetchColumn()!==$db)throw new \RuntimeException('Organizer database mismatch');
        PdoSchemaSecurity::columnRole($reader,SchemaSecurity::organizerReadRole($notifications,$moneyGoals,$eventTiming,$rememberRules,$rememberConsent,$rememberHistory,$mailSuppression));
        PdoSchemaSecurity::columnRole($rsvp,'organizer_rsvp');
        PdoSchemaSecurity::columnRole($content,SchemaSecurity::organizerContentRole($notifications,$moneyGoals,$eventTiming,$rememberRules,$rememberConsent));
        if($owner!==null)PdoSchemaSecurity::columnRole($owner,'owner_events');
        return new OrganizerRouter(new PdoOrganizerBackend(new PdoOrganizerReadStore($reader,$notifications,$moneyGoals,$eventTiming,$rememberRules,$rememberConsent,$rememberHistory,$mailSuppression),new PdoOrganizerRsvpWriter($rsvp),new PdoOrganizerContentWriter($content,$notifications,$moneyGoals,$eventTiming,$rememberRules,$rememberConsent)),$transport,$throttle,$owner===null?null:new PdoOwnerEvents($owner),$rememberPreview);
    }

    /** Isolated fixture assembly only; does not audit broad test credentials. One request/operation; discard after uncertainty. Opt in to draft 003, draft 004, owner events, Remember preview and drafts 018/019/020 and history 021/022 and suppression 024 independently in an explicitly prepared lab. */
    public static function assemble(\PDO $pdo,SessionTransport $transport,OrganizerThrottle $throttle,bool $notifications=false,bool $moneyGoals=false,bool $ownerEvents=false,bool $rememberPreview=false,bool $eventTiming=false,bool $rememberRules=false,bool $rememberConsent=false,bool $rememberHistory=false,bool $mailSuppression=false): OrganizerRouter
    {
        return new OrganizerRouter(new PdoOrganizerBackend(new PdoOrganizerReadStore($pdo,$notifications,$moneyGoals,$eventTiming,$rememberRules,$rememberConsent,$rememberHistory,$mailSuppression),new PdoOrganizerRsvpWriter($pdo),new PdoOrganizerContentWriter($pdo,$notifications,$moneyGoals,$eventTiming,$rememberRules,$rememberConsent)),$transport,$throttle,$ownerEvents?new PdoOwnerEvents($pdo):null,$rememberPreview);
    }
}
