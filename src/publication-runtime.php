<?php
declare(strict_types=1);

// Fixed declarations only: no connection, secret read, output or request dispatch.
foreach ([
    'Identity/Credentials.php','Identity/ProfileSlug.php','Security/AuthThrottle.php','Security/GuestThrottle.php','Security/SitemapThrottle.php','Security/OrganizerThrottle.php','Security/SessionTransport.php',
    'Billing/PriceQuote.php','Billing/PaymentReconciliation.php',
    'Billing/PdoPublicationEntitlements.php','Event/NotificationIntent.php','Event/PdoGuestRsvp.php','Event/GuestInbox.php','Event/PdoGuestInbox.php','Event/EventSchedule.php','Event/Wishlist.php','Event/PdoGuestDetails.php','Event/RememberPlanner.php','Event/EventTiming.php','Event/PdoEventTiming.php','Event/GuestInvitationDelivery.php','Event/PdoGuestInvitationDelivery.php','Event/PdoInvitationRecipientPolicy.php','Event/PdoInvitationRecipientConsent.php',
    'Studio/StudioProjectValidator.php','Studio/PdoStudioDraftStore.php',
    'Publication/Policy.php','Publication/PdoPublicationSnapshot.php','Publication/PdoPublishedRevision.php','Publication/PdoPublishedTiming.php','Sharing/PublishedEventCalendar.php','Publication/PdoEventPublication.php',
    'Publication/PdoGuestAccess.php','Sharing/ShareMetadata.php','Sharing/PublishedCardTheme.php','Sharing/InvitationCard.php','Sharing/LocalQrEncoder.php','Sharing/PublicCardDocument.php','Sharing/PublishedArtworkCard.php','Sharing/ArtworkExporter.php','Sharing/PublicSitemap.php','Sharing/SitemapIndex.php','Publication/PdoPublicSitemap.php','Publication/PublicEventHtml.php','Publication/PdoPublishedEventReader.php','Http/GuestEventRouter.php','Http/PublicEventRouter.php','Http/SitemapRouter.php','Http/OwnerPublicationRouter.php',
    'Infrastructure/PublicationLabBootstrap.php','Http/PublicationLabEntry.php','Http/OrganizerUnsubscribeLab.php',
] as $publicationDeclaration) require_once __DIR__.'/'.$publicationDeclaration;
unset($publicationDeclaration);
