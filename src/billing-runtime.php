<?php
declare(strict_types=1);

// Fixed declarations only: no network, database connection, secret read or output.
foreach ([
    'Infrastructure/PhpRuntime.php','Infrastructure/DatabaseConfig.php',
    'Security/AuthThrottle.php','Security/FixedWindow.php','Security/FileRateLimitStore.php',
    'Billing/PriceQuote.php','Billing/BillingQuoteSnapshot.php','Billing/PaymentReconciliation.php',
    'Billing/PdoBillingCheckout.php','Billing/PdoBillingDispatch.php','Billing/PdoBillingReconciliation.php',
    'Billing/MercadoPago.php','Billing/MercadoPagoDispatch.php','Billing/PdoMercadoPagoPreferenceStore.php',
    'Billing/MercadoPagoInbox.php','Billing/PdoMercadoPagoInbox.php','Billing/PdoMercadoPagoReconcileTarget.php',
    'Http/MercadoPagoWebhookRouter.php','Infrastructure/MercadoPagoLabConfig.php',
] as $billingDeclaration)require_once __DIR__.'/'.$billingDeclaration;
unset($billingDeclaration);
