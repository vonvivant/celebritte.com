<?php
declare(strict_types=1);
require_once __DIR__.'/identity-runtime.php';
foreach ([
    'Identity/ProfileSlug.php','Identity/OidcProvider.php','Identity/OidcJwt.php','Identity/OidcClient.php','Identity/OidcFlow.php','Identity/OidcQuota.php','Identity/PdoOidcAttempts.php','Identity/PdoFederatedAccounts.php','Identity/PdoOidcUnlink.php','Http/OidcLabRouter.php','Http/OidcLabEntry.php','Infrastructure/OidcLabConfig.php',
] as $oidcDeclaration)require_once __DIR__.'/'.$oidcDeclaration;
unset($oidcDeclaration);
