<?php
declare(strict_types=1);

namespace Celebritte\Identity;

/** Pure owner-only draft policy over a coherent server-resolved snapshot, never request fields. */
final readonly class OwnerDraftAccess
{
    public function __construct(public string $actorId, public string $workspaceId,
        public string $ownerId, public string $eventWorkspaceId, public bool $accountActive,
        public bool $emailVerified, public bool $membershipActive, public bool $membershipOwner,
        public bool $isDraft) {}

    /** Collaborators and other lifecycle states will require separate reviewed policies. */
    public function allows(): bool
    {
        foreach ([$this->actorId,$this->workspaceId,$this->ownerId,$this->eventWorkspaceId] as $id) {
            if (preg_match('/\A[0-9a-f]{32}\z/D', $id) !== 1) { return false; }
        }
        return $this->actorId === $this->ownerId && $this->workspaceId === $this->eventWorkspaceId
            && $this->accountActive && $this->emailVerified && $this->membershipActive
            && $this->membershipOwner && $this->isDraft;
    }
}
