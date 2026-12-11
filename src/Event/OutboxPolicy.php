<?php
declare(strict_types=1);
namespace Celebritte\Event;

/** Pure delivery decisions. A persistent store must enforce atomic leases and compare-and-swap. */
final class OutboxPolicy
{
    private const DELAYS = [60, 300, 1800, 7200, 21600];
    private const MAX_TIME = 253402300799;

    /** A known failure can retry; an uncertain SMTP outcome must never retry automatically. */
    public static function outcome(int $attempt, int $now, string $result): array
    {
        if ($attempt < 1 || $attempt > count(self::DELAYS) + 1 || $now < 0 || $now > self::MAX_TIME) {
            throw new \InvalidArgumentException('Invalid delivery attempt');
        }
        return match ($result) {
            'accepted' => ['state'=>'SENT','availableAt'=>null],
            'uncertain' => ['state'=>'AMBIGUOUS','availableAt'=>null],
            'permanent_failure' => ['state'=>'FAILED','availableAt'=>null],
            'transient_failure' => $attempt > count(self::DELAYS) || $now > self::MAX_TIME - self::DELAYS[$attempt-1]
                ? ['state'=>'FAILED','availableAt'=>null]
                : ['state'=>'PENDING','availableAt'=>$now + self::DELAYS[$attempt-1]],
            default => throw new \InvalidArgumentException('Invalid delivery result'),
        };
    }

    /** An expired lease may hide a successful send; quarantine rather than resending blindly. */
    public static function expiredLease(int $leaseUntil, int $now): bool
    {
        if ($leaseUntil < 0 || $now < 0 || $leaseUntil > self::MAX_TIME || $now > self::MAX_TIME) {
            throw new \InvalidArgumentException('Invalid lease timestamp');
        }
        return $now >= $leaseUntil;
    }
}
