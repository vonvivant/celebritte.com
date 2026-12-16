<?php
declare(strict_types=1);
namespace Celebritte\Infrastructure;

use Celebritte\Http\{GuestEventRouter,PdoGuestEventBackend,OwnerPublicationRouter,PdoOwnerPublicationBackend,PublicEventRouter};
use Celebritte\Publication\{PdoGuestAccess,PdoPublishedEventReader,PdoEventPublication,PdoPublishedTiming,PublicEventBackend};
use Celebritte\Event\{PdoGuestRsvp,PdoGuestInbox,PdoGuestDetails,GuestInvitationDelivery,PdoGuestInvitationDelivery,OrganizerMailTransport,PdoInvitationRecipientPolicy,PdoOrganizerMailSuppression,PdoInvitationRecipientConsent};
use Celebritte\Studio\{StudioProjectValidator,PdoStudioDraftStore};
use Celebritte\Security\{SessionTransport,GuestThrottle,OrganizerThrottle};
use Celebritte\Sharing\{ArtworkExporter,PrivateArtworkExporter};

/** Request-local, sandbox-only assembly. No migration, provider I/O or production activation. */
final readonly class PublicationLabRoutes
{
    public function __construct(public GuestEventRouter $guest,public OwnerPublicationRouter $owner,public ?PublicEventRouter $public=null) {}
}
/** Request-local lazy connection. PublicEventRouter validates and charges quota before invoking read. */
final class DeferredPublicEventBackend implements PublicEventBackend
{
    private ?PdoPublishedEventReader $reader=null;
    public function __construct(private readonly \Closure $connect,private readonly StudioProjectValidator $validator,private readonly string $merchant){}
    public function readPublicBySlug(string $profile,string $slug):?array
    {
        if($this->reader===null){
            $pdo=($this->connect)();
            if(!$pdo instanceof \PDO)throw new \RuntimeException('Public reader connection unavailable');
            require_once __DIR__.'/SchemaSecurity.php';require_once __DIR__.'/PdoSchemaSecurity.php';
            PdoSchemaSecurity::publicationReader($pdo);
            $this->reader=new PdoPublishedEventReader($pdo,$this->validator,$this->merchant,'sandbox',false);
        }
        return $this->reader->readPublicBySlug($profile,$slug);
    }
}
final class PublicationLabBootstrap
{
    /** Dedicated anonymous reader. No owner/guest mutation store or writer credential is constructed. */
    public static function assemblePublic(callable $connect,StudioProjectValidator $validator,GuestThrottle $quota,string $merchant,?ArtworkExporter $exporter=null):PublicEventRouter
    {
        return new PublicEventRouter(new DeferredPublicEventBackend(\Closure::fromCallable($connect),$validator,$merchant),$quota,$exporter);
    }
    /** Restricted guest-only mounting; no owner factory and no optional mail-consent or timing privilege. */
    public static function assembleGuestRestricted(\PDO $session,\PDO $reader,\PDO $rsvp,\PDO $inbox,\PDO $details,StudioProjectValidator $validator,SessionTransport $transport,GuestThrottle $quota,string $merchant,?PrivateArtworkExporter $exporter=null):GuestEventRouter
    {
        require_once __DIR__.'/SchemaSecurity.php';require_once __DIR__.'/PdoSchemaSecurity.php';
        $connections=['guest_session'=>$session,'guest_reader'=>$reader,'guest_rsvp'=>$rsvp,'guest_inbox'=>$inbox,'guest_details'=>$details];
        $database=$session->query('SELECT DATABASE()')->fetchColumn();
        if(!is_string($database))throw new \RuntimeException('Guest database unavailable');
        foreach($connections as $role=>$pdo){
            if($pdo->query('SELECT DATABASE()')->fetchColumn()!==$database)throw new \RuntimeException('Guest database mismatch');
            PdoSchemaSecurity::columnRole($pdo,$role);
        }
        return new GuestEventRouter(new PdoGuestEventBackend(new PdoGuestAccess($session,$merchant,'sandbox'),new PdoPublishedEventReader($reader,$validator,$merchant,'sandbox',false)),$quota,new PdoGuestRsvp($rsvp,$merchant,'sandbox'),$transport,new PdoGuestInbox($inbox,$merchant,'sandbox'),new PdoGuestDetails($details,$merchant,'sandbox'),$exporter);
    }
    /** Owner-only mount, no guest or public credentials and no optional mail/timing capability. */
    public static function assembleOwnerRestricted(\PDO $grants,\PDO $drafts,\PDO $publication,StudioProjectValidator $validator,SessionTransport $transport,OrganizerThrottle $quota,string $merchant):OwnerPublicationRouter
    {
        require_once __DIR__.'/SchemaSecurity.php';require_once __DIR__.'/PdoSchemaSecurity.php';
        $database=$grants->query('SELECT DATABASE()')->fetchColumn();
        if(!is_string($database))throw new \RuntimeException('Owner database unavailable');
        foreach(['owner_guest_grants'=>$grants,'owner_drafts'=>$drafts,'owner_publication'=>$publication] as $role=>$pdo){
            if($pdo->query('SELECT DATABASE()')->fetchColumn()!==$database)throw new \RuntimeException('Owner database mismatch');
            PdoSchemaSecurity::columnRole($pdo,$role);
        }
        $store=new PdoStudioDraftStore($drafts,$validator);
        return new OwnerPublicationRouter(new PdoOwnerPublicationBackend(new PdoGuestAccess($grants,$merchant,'sandbox'),$store,new PdoEventPublication($publication,$validator,$merchant,'sandbox')),$transport,$quota,$store);
    }
    /** Shared-credential synthetic fixture; not a production mounting boundary. */
    public static function assemble(\PDO $pdo,StudioProjectValidator $validator,SessionTransport $transport,GuestThrottle $guestQuota,OrganizerThrottle $ownerQuota,string $merchant,?ArtworkExporter $exporter=null,?PrivateArtworkExporter $privateExporter=null,?OrganizerMailTransport $invitationMail=null,bool $publishedTiming=false,bool $recipientConsent=false): PublicationLabRoutes
    {
        $access=new PdoGuestAccess($pdo,$merchant,'sandbox');
        $timing=$publishedTiming?new PdoPublishedTiming($pdo,$merchant,'sandbox'):null;
        $reader=new PdoPublishedEventReader($pdo,$validator,$merchant,'sandbox',false,$timing);
        $drafts=new PdoStudioDraftStore($pdo,$validator);$publication=new PdoEventPublication($pdo,$validator,$merchant,'sandbox');
        if ($invitationMail!==null&&!$recipientConsent) throw new \InvalidArgumentException('Invitation mail requires explicit recipient consent storage');
        $consent=$recipientConsent?new PdoInvitationRecipientConsent($pdo,$merchant,'sandbox'):null;
        $delivery=$invitationMail===null?null:new GuestInvitationDelivery(new PdoGuestInvitationDelivery($pdo,$merchant,'sandbox'),$invitationMail,new PdoInvitationRecipientPolicy(new PdoOrganizerMailSuppression($pdo)),$consent);
        return new PublicationLabRoutes(new GuestEventRouter(new PdoGuestEventBackend($access,$reader),$guestQuota,new PdoGuestRsvp($pdo,$merchant,'sandbox'),$transport,new PdoGuestInbox($pdo,$merchant,'sandbox'),new PdoGuestDetails($pdo,$merchant,'sandbox'),$privateExporter,$consent),new OwnerPublicationRouter(new PdoOwnerPublicationBackend($access,$drafts,$publication),$transport,$ownerQuota,$drafts,$delivery,$timing),new PublicEventRouter($reader,$guestQuota,$exporter));
    }
}
