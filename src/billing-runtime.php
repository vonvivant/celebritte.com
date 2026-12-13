<?php
declare(strict_types=1);

// Fixed declarations only: no network, database connection, secret read or output.
foreach ([
    'Infrastructure/PhpRuntime.php','Infrastructure/DatabaseConfig.php',
    'Security/AuthThrottle.php','Security/SessionTransport.php','Security/OrganizerThrottle.php','Security/FixedWindow.php','Security/FileRateLimitStore.php',
    'Billing/PriceQuote.php','Billing/BillingQuoteSnapshot.php','Billing/PaymentReconciliation.php',
    'Billing/PdoFreeCampaignSelector.php','Billing/PdoFreePublication.php','Billing/PdoBillingCheckout.php','Billing/PdoBillingDispatch.php','Billing/PdoBillingReconciliation.php',
    'Billing/MercadoPago.php','Billing/MercadoPagoDispatch.php','Billing/PdoMercadoPagoPreferenceStore.php',
    'Billing/MercadoPagoInbox.php','Billing/PdoMercadoPagoInbox.php','Billing/PdoMercadoPagoReconcileTarget.php',
    'Billing/PdoBillingOwnerRead.php','Http/GuestEventRouter.php','Http/MercadoPagoWebhookRouter.php','Http/OwnerBillingRouter.php','Infrastructure/MercadoPagoLabConfig.php','Infrastructure/BillingLabBootstrap.php','Http/BillingLabEntry.php',
] as $billingDeclaration)require_once __DIR__.'/'.$billingDeclaration;
unset($billingDeclaration);
