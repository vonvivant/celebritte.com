<?php
declare(strict_types=1);

namespace Celebritte\Publication;

enum Lifecycle: string {
    case Draft = 'DRAFT';
    case Published = 'PUBLISHED';
    case Unpublished = 'UNPUBLISHED';
    case Archived = 'ARCHIVED';
    case Suspended = 'SUSPENDED';
}

enum Visibility: string {
    case Public = 'PUBLIC';
    case Private = 'PRIVATE';
    case InviteOnly = 'INVITE_ONLY';
}

/** Snapshot from trusted persistence, never constructed from an HTTP payload. */
final readonly class EventState {
    public function __construct(
        public string $id,
        public Lifecycle $lifecycle,
        public Visibility $visibility,
        public bool $entitlementActive,
        public bool $hasPublishedRevision,
        public bool $indexOptIn = false,
        public bool $indexPolicyAllows = false,
        public ?int $policyVersion = null,
    ) {
        if (trim($id) === '') {
            throw new \InvalidArgumentException('Event identifier required');
        }
        Policy::validateVersion($policyVersion);
    }
}

/** A server-verified, event-scoped access decision; not an invitation token parser. */
final readonly class GuestGrant {
    public function __construct(
        public string $eventId,
        public Visibility $scope,
        public \DateTimeImmutable $expiresAt,
        public bool $revoked = false,
        public ?int $policyVersion = null,
    ) {
        Policy::validateVersion($policyVersion);
    }

    public function permits(EventState $event, \DateTimeImmutable $now): bool {
        return !$this->revoked && $this->eventId === $event->id
            && $this->scope === $event->visibility && $this->expiresAt > $now
            && $this->policyVersion !== null && $event->policyVersion !== null
            && $this->policyVersion === $event->policyVersion;
    }
}

/** Pure policy: persistence, identity, payment reconciliation and HTTP enforcement are separate. */
final class Policy {
    public const MAX_POLICY_VERSION = 999999999999999999;

    /** Null is a legacy/incomplete snapshot: public policy still works, private access fails closed. */
    public static function validateVersion(?int $version): void {
        if ($version !== null && ($version < 1 || $version > self::MAX_POLICY_VERSION)) {
            throw new \InvalidArgumentException('Invalid policy version');
        }
    }

    public static function isLive(EventState $event): bool {
        return $event->lifecycle === Lifecycle::Published
            && $event->entitlementActive && $event->hasPublishedRevision;
    }

    public static function guestMayRead(
        EventState $event,
        \DateTimeImmutable $now,
        ?GuestGrant $grant = null,
    ): bool {
        if (!self::isLive($event)) {
            return false;
        }
        return match ($event->visibility) {
            Visibility::Public => true,
            Visibility::Private, Visibility::InviteOnly => $grant?->permits($event, $now) ?? false,
        };
    }

    public static function mayIndex(EventState $event): bool {
        return self::isLive($event) && $event->visibility === Visibility::Public
            && $event->indexOptIn && $event->indexPolicyAllows;
    }
}
