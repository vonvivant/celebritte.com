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
            $event = new EventState('event-a', $state, $visibility, $paid, $revision, $optIn, $indexPolicy, 7);
            $live = $state === Lifecycle::Published && $paid && $revision;
            $public = $visibility === Visibility::Public;
            $label = implode('/', [$state->value, $visibility->value, (int)$paid, (int)$revision, (int)$optIn, (int)$indexPolicy]);
            expect(Policy::isLive($event), $live, "$label live");
            expect(Policy::guestMayRead($event, $now), $live && $public, "$label anonymous");
            expect(Policy::mayIndex($event), $live && $public && $optIn && $indexPolicy, "$label index");
            $valid = new GuestGrant('event-a', $visibility, $now->modify('+1 hour'), false, 7);
            expect(Policy::guestMayRead($event, $now, $valid), $live, "$label valid grant");
            $wrong = new GuestGrant('event-b', $visibility, $now->modify('+1 hour'), false, 7);
            $expired = new GuestGrant('event-a', $visibility, $now, false, 7);
            $revoked = new GuestGrant('event-a', $visibility, $now->modify('+1 hour'), true, 7);
            $wrongScope = new GuestGrant('event-a', $visibility === Visibility::Private ? Visibility::InviteOnly : Visibility::Private, $now->modify('+1 hour'), false, 7);
            $stale = new GuestGrant('event-a', $visibility, $now->modify('+1 hour'), false, 6);
            $future = new GuestGrant('event-a', $visibility, $now->modify('+1 hour'), false, 8);
            $missing = new GuestGrant('event-a', $visibility, $now->modify('+1 hour'));
            foreach (['other event'=>$wrong,'expired'=>$expired,'revoked'=>$revoked,'wrong scope'=>$wrongScope,'stale'=>$stale,'future'=>$future,'missing version'=>$missing] as $case=>$grant) {
                expect(Policy::guestMayRead($event, $now, $grant), $live && $public, "$label $case");
            }
        }
    }
}
// A change away and back cannot revive a grant with the original policy version.
$private = new EventState('event-a', Lifecycle::Published, Visibility::Private, true, true, false, false, 1);
$invite = new EventState('event-a', Lifecycle::Published, Visibility::InviteOnly, true, true, false, false, 2);
$returned = new EventState('event-a', Lifecycle::Published, Visibility::Private, true, true, false, false, 3);
$grant = new GuestGrant('event-a', Visibility::Private, $now->modify('+1 hour'), false, 1);
expect(Policy::guestMayRead($private, $now, $grant), true, 'before privacy change');
expect(Policy::guestMayRead($invite, $now, $grant), false, 'after privacy change');
expect(Policy::guestMayRead($returned, $now, $grant), false, 'after visibility returns');
expect(Policy::guestMayRead(new EventState('event-a',Lifecycle::Published,Visibility::Private,true,true), $now, $grant), false, 'missing event version');
expect(Policy::guestMayRead(new EventState('event-a',Lifecycle::Published,Visibility::Private,true,true), $now, new GuestGrant('event-a',Visibility::Private,$now->modify('+1 hour'))), false, 'both missing');
expect(Policy::guestMayRead(new EventState('event-a',Lifecycle::Published,Visibility::Public,true,true), $now), true, 'legacy public');
foreach ([0,-1,Policy::MAX_POLICY_VERSION+1] as $invalid) {
    foreach ([
        fn()=>new EventState('event-a',Lifecycle::Published,Visibility::Private,true,true,false,false,$invalid),
        fn()=>new GuestGrant('event-a',Visibility::Private,$now->modify('+1 hour'),false,$invalid),
    ] as $build) {
        $rejected=false;try{$build();}catch(InvalidArgumentException){$rejected=true;}
        expect($rejected,true,'invalid policy version');
    }
}
expect(Policy::guestMayRead(new EventState('event-a',Lifecycle::Published,Visibility::Private,true,true,false,false,Policy::MAX_POLICY_VERSION),$now,new GuestGrant('event-a',Visibility::Private,$now->modify('+1 hour'),false,Policy::MAX_POLICY_VERSION)),true,'max version');
echo "OK: $checks publication policy assertions\n";
