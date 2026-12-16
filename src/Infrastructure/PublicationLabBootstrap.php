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
    public function __construct(private readonly \Closure $connect,private readonly StudioProjectValidator $validator,private readonly string $merchant,private readonly bool $publishedTiming=false){}
    public function readPublicBySlug(string $profile,string $slug):?array
    {
        if($this->reader===null){
            $pdo=($this->connect)();
            if(!$pdo instanceof \PDO)throw new \RuntimeException('Public reader connection unavailable');
            require_once __DIR__.'/SchemaSecurity.php';require_once __DIR__.'/PdoSchemaSecurity.php';
            PdoSchemaSecurity::columnRole($pdo,$this->publishedTiming?'public_timing':'public');
            $timing=$this->publishedTiming?new PdoPublishedTiming($pdo,$this->merchant,'sandbox'):null;
            $this->reader=new PdoPublishedEventReader($pdo,$this->validator,$this->merchant,'sandbox',false,$timing);
        }
        return $this->reader->readPublicBySlug($profile,$slug);
    }
}
final class PublicationLabBootstrap
{
    /** Dedicated anonymous reader. No owner/guest mutation store or writer credential is constructed. */
    public static function assemblePublic(callable $connect,StudioProjectValidator $validator,GuestThrottle $quota,string $merchant,?ArtworkExporter $exporter=null,bool $publishedTiming=false):PublicEventRouter
    {
        return new PublicEventRouter(new DeferredPublicEventBackend(\Closure::fromCallable($connect),$validator,$merchant,$publishedTiming),$quota,$exporter);
    }
    /** Restricted guest-only mounting; optional features require their exact additional roles. */
    public static function assembleGuestRestricted(\PDO $session,\PDO $reader,\PDO $rsvp,\PDO $inbox,\PDO $details,StudioProjectValidator $validator,SessionTransport $transport,GuestThrottle $quota,string $merchant,?PrivateArtworkExporter $exporter=null,bool $publishedTiming=false,?\PDO $recipientConsent=null):GuestEventRouter
    {
        require_once __DIR__.'/SchemaSecurity.php';require_once __DIR__.'/PdoSchemaSecurity.php';
        $connections=['guest_session'=>$session,($publishedTiming?'guest_reader_timing':'guest_reader')=>$reader,'guest_rsvp'=>$rsvp,'guest_inbox'=>$inbox,'guest_details'=>$details];
        if($recipientConsent!==null)$connections['guest_mail_consent']=$recipientConsent;
        $database=$session->query('SELECT DATABASE()')->fetchColumn();
        if(!is_string($database))throw new \RuntimeException('Guest database unavailable');
        foreach($connections as $role=>$pdo){
            if($pdo->query('SELECT DATABASE()')->fetchColumn()!==$database)throw new \RuntimeException('Guest database mismatch');
            PdoSchemaSecurity::columnRole($pdo,$role);
        }
        $timing=$publishedTiming?new PdoPublishedTiming($reader,$merchant,'sandbox'):null;
        $consent=$recipientConsent===null?null:new PdoInvitationRecipientConsent($recipientConsent,$merchant,'sandbox');
        return new GuestEventRouter(new PdoGuestEventBackend(new PdoGuestAccess($session,$merchant,'sandbox'),new PdoPublishedEventReader($reader,$validator,$merchant,'sandbox',false,$timing)),$quota,new PdoGuestRsvp($rsvp,$merchant,'sandbox'),$transport,new PdoGuestInbox($inbox,$merchant,'sandbox'),new PdoGuestDetails($details,$merchant,'sandbox'),$exporter,$consent);
    }
    /** Owner-only mount with independent optional timing and invitation delivery capabilities. */
    public static function assembleOwnerRestricted(\PDO $grants,\PDO $drafts,\PDO $publication,StudioProjectValidator $validator,SessionTransport $transport,OrganizerThrottle $quota,string $merchant,?\PDO $timing=null,?\PDO $mailStore=null,?\PDO $consentReader=null,?\PDO $suppression=null,?OrganizerMailTransport $mail=null):OwnerPublicationRouter
    {
        require_once __DIR__.'/SchemaSecurity.php';require_once __DIR__.'/PdoSchemaSecurity.php';
        $database=$grants->query('SELECT DATABASE()')->fetchColumn();
        if(!is_string($database))throw new \RuntimeException('Owner database unavailable');
        $connections=['owner_guest_grants'=>$grants,'owner_drafts'=>$drafts,'owner_publication'=>$publication];
        if($timing!==null)$connections['owner_timing']=$timing;
        $mailParts=[$mailStore,$consentReader,$suppression,$mail];
        $mailCount=count(array_filter($mailParts,static fn($part)=>$part!==null));
        if($mailCount!==0&&$mailCount!==4)throw new \InvalidArgumentException('Independent invitation mail services required');
        if($mailCount===4)$connections+=['owner_invitation_mail'=>$mailStore,'invitation_consent_reader'=>$consentReader,'invitation_suppression'=>$suppression];
        foreach($connections as $role=>$pdo){
            if($pdo->query('SELECT DATABASE()')->fetchColumn()!==$database)throw new \RuntimeException('Owner database mismatch');
            PdoSchemaSecurity::columnRole($pdo,$role);
        }
        $store=new PdoStudioDraftStore($drafts,$validator);
        $publishedTiming=$timing===null?null:new PdoPublishedTiming($timing,$merchant,'sandbox');
        $delivery=$mailCount===0?null:new GuestInvitationDelivery(new PdoGuestInvitationDelivery($mailStore,$merchant,'sandbox'),$mail,new PdoInvitationRecipientPolicy(new PdoOrganizerMailSuppression($suppression)),new PdoInvitationRecipientConsent($consentReader,$merchant,'sandbox'));
        return new OwnerPublicationRouter(new PdoOwnerPublicationBackend(new PdoGuestAccess($grants,$merchant,'sandbox'),$store,new PdoEventPublication($publication,$validator,$merchant,'sandbox')),$transport,$quota,$store,$delivery,$publishedTiming);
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
