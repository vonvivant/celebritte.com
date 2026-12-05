<?php
declare(strict_types=1);
require __DIR__ . '/../src/Publication/Policy.php';

use Celebritte\Publication\{EventState, GuestGrant, Lifecycle, Policy, Visibility};

$now = new DateTimeImmutable('2026-12-05T12:00:00Z');
$checks = 0;
function expect(bool $actual, bool $expected, string $label): void {
    global $checks;
    ++$checks;
    if ($actual !== $expected) {
        throw new RuntimeException('FAIL: ' . $label);
    }
}
// Exhaust the lifecycle/visibility/entitlement/revision/index flags and grant cases.
foreach (Lifecycle::cases() as $state) {
    foreach (Visibility::cases() as $visibility) {
        foreach ([false, true] as $paid) foreach ([false, true] as $revision)
        foreach ([false, true] as $optIn) foreach ([false, true] as $indexPolicy) {
            $event = new EventState('event-a', $state, $visibility, $paid, $revision, $optIn, $indexPolicy);
            $live = $state === Lifecycle::Published && $paid && $revision;
            $public = $visibility === Visibility::Public;
            $label = implode('/', [$state->value, $visibility->value, (int)$paid, (int)$revision, (int)$optIn, (int)$indexPolicy]);
            expect(Policy::isLive($event), $live, "$label live");
            expect(Policy::guestMayRead($event, $now), $live && $public, "$label anonymous");
            expect(Policy::mayIndex($event), $live && $public && $optIn && $indexPolicy, "$label index");
            $valid = new GuestGrant('event-a', $visibility, $now->modify('+1 hour'));
            expect(Policy::guestMayRead($event, $now, $valid), $live, "$label valid grant");
            $wrong = new GuestGrant('event-b', $visibility, $now->modify('+1 hour'));
            $expired = new GuestGrant('event-a', $visibility, $now);
            $revoked = new GuestGrant('event-a', $visibility, $now->modify('+1 hour'), true);
            $wrongScope = new GuestGrant('event-a', $visibility === Visibility::Private ? Visibility::InviteOnly : Visibility::Private, $now->modify('+1 hour'));
            foreach (['other event'=>$wrong,'expired'=>$expired,'revoked'=>$revoked,'wrong scope'=>$wrongScope] as $case=>$grant) {
                expect(Policy::guestMayRead($event, $now, $grant), $live && $public, "$label $case");
            }
        }
    }
}
echo "OK: $checks publication policy assertions\n";
