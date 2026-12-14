<?php
declare(strict_types=1);
namespace Celebritte\Infrastructure;

use Celebritte\Http\{GuestEventRouter,PdoGuestEventBackend,OwnerPublicationRouter,PdoOwnerPublicationBackend,PublicEventRouter};
use Celebritte\Publication\{PdoGuestAccess,PdoPublishedEventReader,PdoEventPublication,PdoPublishedTiming};
use Celebritte\Event\{PdoGuestRsvp,PdoGuestInbox,PdoGuestDetails,GuestInvitationDelivery,PdoGuestInvitationDelivery,OrganizerMailTransport,PdoInvitationRecipientPolicy,PdoOrganizerMailSuppression};
use Celebritte\Studio\{StudioProjectValidator,PdoStudioDraftStore};
use Celebritte\Security\{SessionTransport,GuestThrottle,OrganizerThrottle};
use Celebritte\Sharing\{ArtworkExporter,PrivateArtworkExporter};

/** Request-local, sandbox-only assembly. No migration, provider I/O or production activation. */
final readonly class PublicationLabRoutes
{
    public function __construct(public GuestEventRouter $guest,public OwnerPublicationRouter $owner,public ?PublicEventRouter $public=null) {}
}
final class PublicationLabBootstrap
{
    public static function assemble(\PDO $pdo,StudioProjectValidator $validator,SessionTransport $transport,GuestThrottle $guestQuota,OrganizerThrottle $ownerQuota,string $merchant,?ArtworkExporter $exporter=null,?PrivateArtworkExporter $privateExporter=null,?OrganizerMailTransport $invitationMail=null,bool $publishedTiming=false): PublicationLabRoutes
    {
        $access=new PdoGuestAccess($pdo,$merchant,'sandbox');
        $timing=$publishedTiming?new PdoPublishedTiming($pdo,$merchant,'sandbox'):null;
        $reader=new PdoPublishedEventReader($pdo,$validator,$merchant,'sandbox',false,$timing);
        $drafts=new PdoStudioDraftStore($pdo,$validator);$publication=new PdoEventPublication($pdo,$validator,$merchant,'sandbox');
        $delivery=$invitationMail===null?null:new GuestInvitationDelivery(new PdoGuestInvitationDelivery($pdo,$merchant,'sandbox'),$invitationMail,new PdoInvitationRecipientPolicy(new PdoOrganizerMailSuppression($pdo)));
        return new PublicationLabRoutes(new GuestEventRouter(new PdoGuestEventBackend($access,$reader),$guestQuota,new PdoGuestRsvp($pdo,$merchant,'sandbox'),$transport,new PdoGuestInbox($pdo,$merchant,'sandbox'),new PdoGuestDetails($pdo,$merchant,'sandbox'),$privateExporter),new OwnerPublicationRouter(new PdoOwnerPublicationBackend($access,$drafts,$publication),$transport,$ownerQuota,$drafts,$delivery,$timing),new PublicEventRouter($reader,$guestQuota,$exporter));
    }
}
