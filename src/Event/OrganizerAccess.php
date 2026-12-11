<?php
declare(strict_types=1);
namespace Celebritte\Event;

/** Owner-only policy over a coherent server-resolved snapshot, never client claims. */
final readonly class OrganizerAccess
{
    public function __construct(
        public string $actorId, public string $workspaceId, public string $ownerId,
        public string $eventWorkspaceId, public string $eventId, public bool $accountActive,
        public bool $emailVerified, public bool $membershipActive, public bool $membershipOwner,
        public string $lifecycle
    ) {}

    /** Deny archived/suspended events and collaborators until their policies are implemented. */
    public function allows(string $workspaceId, string $eventId): bool
    {
        foreach ([$this->actorId,$this->workspaceId,$this->ownerId,$this->eventWorkspaceId,$this->eventId,$workspaceId,$eventId] as $id) {
            if (preg_match('/\A[0-9a-f]{32}\z/D',$id)!==1) return false;
        }
        return $this->actorId===$this->ownerId && $this->workspaceId===$workspaceId
            && $this->eventWorkspaceId===$workspaceId && $this->eventId===$eventId
            && $this->accountActive && $this->emailVerified && $this->membershipActive && $this->membershipOwner
            && in_array($this->lifecycle,['DRAFT','PUBLISHED','UNPUBLISHED'],true);
    }
}
