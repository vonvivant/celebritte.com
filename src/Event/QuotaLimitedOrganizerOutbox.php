<?php
declare(strict_types=1);
namespace Celebritte\Event;

use Celebritte\Security\RateLimitStore;

/** Charge a durable global claim budget before leasing, never spend a delivery attempt on quota denial. */
final class QuotaLimitedOrganizerOutbox implements OrganizerOutboxStore
{
    private bool $limited=false;
    public function __construct(private readonly OrganizerOutboxStore $inner,private readonly RateLimitStore $quota,
        private readonly int $perMinute,private readonly int $perQuarterHour)
    {
        if ($perMinute<1 || $perMinute>20 || $perQuarterHour<$perMinute || $perQuarterHour>120) throw new \InvalidArgumentException('Invalid outbox quota');
    }
    public function claim(): ?array
    {
        if ($this->limited) return null;
        // Fixed non-PII keys; the quota directory is dedicated to this deployment/worker.
        if (!$this->quota->consume([[hash('sha256','celebritte-outbox-global-minute-v1'),$this->perMinute,60],
            [hash('sha256','celebritte-outbox-global-quarter-v1'),$this->perQuarterHour,900]])) { $this->limited=true; return null; }
        return $this->inner->claim();
    }
    public function eligible(string $key,int $generation,int $attempt): bool { return $this->inner->eligible($key,$generation,$attempt); }
    public function complete(string $key,int $generation,int $attempt,string $result): bool { return $this->inner->complete($key,$generation,$attempt,$result); }
    public function quarantineExpired(): int { return $this->inner->quarantineExpired(); }
    public function limited(): bool { return $this->limited; }
}
