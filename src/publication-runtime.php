<?php
declare(strict_types=1);

// Fixed declarations only: no connection, secret read, output or request dispatch.
foreach ([
    'Identity/Credentials.php','Security/AuthThrottle.php','Security/GuestThrottle.php',
    'Billing/PriceQuote.php','Billing/PaymentReconciliation.php',
    'Billing/PdoPublicationEntitlements.php',
    'Studio/StudioProjectValidator.php','Studio/PdoStudioDraftStore.php',
    'Publication/Policy.php','Publication/PdoPublicationSnapshot.php','Publication/PdoEventPublication.php',
    'Publication/PdoGuestAccess.php','Publication/PdoPublishedEventReader.php','Http/GuestEventRouter.php',
] as $publicationDeclaration) require_once __DIR__.'/'.$publicationDeclaration;
unset($publicationDeclaration);
