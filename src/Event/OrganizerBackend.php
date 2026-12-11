<?php
declare(strict_types=1);
namespace Celebritte\Event;

/** Internal owner API. A digest is derived from trusted cookie transport, not request fields. */
interface OrganizerBackend
{
    public function dashboard(#[\SensitiveParameter] string $digest,string $workspaceId,string $eventId): ?array;
    public function rsvp(#[\SensitiveParameter] string $digest,string $workspaceId,string $eventId,string $invitationId,int $version,string $status,int $confirmed): string;
}

/** Request-local composition, using the reviewed connection configuration. No public route. */
final class PdoOrganizerBackend implements OrganizerBackend
{
    public function __construct(private readonly PdoOrganizerReadStore $reader,private readonly PdoOrganizerRsvpWriter $writer) {}
    public function dashboard(#[\SensitiveParameter] string $digest,string $workspaceId,string $eventId): ?array
    {
        $loaded=$this->reader->load($digest,$workspaceId,$eventId);
        return $loaded===null?null:OrganizerDashboard::build($loaded['access'],$workspaceId,$eventId,$loaded['snapshot']);
    }
    public function rsvp(#[\SensitiveParameter] string $digest,string $workspaceId,string $eventId,string $invitationId,int $version,string $status,int $confirmed): string
    {
        return $this->writer->update($digest,$workspaceId,$eventId,$invitationId,$version,$status,$confirmed);
    }
}
