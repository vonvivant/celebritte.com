<?php
declare(strict_types=1);

// Fixed declaration inventory. Loading this file must never read secrets, connect or dispatch.
require_once __DIR__.'/identity-runtime.php';
foreach ([
    'Event/OwnerEvents.php','Event/PdoOwnerEvents.php','Event/OrganizerAccess.php','Event/GoalProgress.php','Event/OrganizerMoneyGoals.php','Event/PdoOrganizerMoneyGoals.php','Event/RsvpSummary.php','Event/OrganizerRsvpCsv.php','Event/OrganizerSettings.php',
    'Event/EventSchedule.php','Event/RememberPlanner.php','Event/EventTiming.php','Event/PdoEventTiming.php','Event/RememberRule.php','Event/PdoRememberRules.php','Event/PdoRememberConsent.php','Event/RememberOccurrence.php','Event/RememberHistory.php','Event/PdoRememberMaterializer.php','Sharing/OrganizerCalendar.php','Event/Wishlist.php','Event/OrganizerWishlistCsv.php','Event/GuestInbox.php','Event/OrganizerDashboard.php',
    'Event/NotificationIntent.php','Event/OutboxPolicy.php','Event/OrganizerOutboxWorker.php','Event/PdoOrganizerMailSuppression.php','Event/PdoOrganizerUnsubscribe.php','Event/UnsubscribeLinkMailTransport.php','Event/SuppressedOrganizerRecipient.php','Event/ImplicitTlsSmtpTransport.php','Event/PdoOrganizerNotificationConsent.php','Event/PdoOrganizerReadStore.php',
    'Event/PdoOrganizerRsvpWriter.php','Event/PdoOrganizerSettingsWriter.php','Event/PdoOrganizerContentWriter.php','Event/PdoOrganizerOutbox.php','Event/RememberDeliveryPolicy.php','Event/PdoRememberDelivery.php','Event/PdoRememberScan.php',
    'Event/OrganizerBackend.php','Security/OrganizerThrottle.php','Security/UnsubscribeThrottle.php','Http/OrganizerRouter.php',
    'Infrastructure/OrganizerBootstrap.php',
] as $organizerDeclaration) require_once __DIR__.'/'.$organizerDeclaration;
unset($organizerDeclaration);
