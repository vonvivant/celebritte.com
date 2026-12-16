<?php
declare(strict_types=1);
// Fixed declarations only. Never include from the release-locked public index.
foreach(['identity-runtime.php','identity-mail-runtime.php','oidc-runtime.php','organizer-runtime.php','publication-runtime.php','admin-runtime.php','billing-runtime.php','Http/IdentityEntry.php','Http/PrivateLabDispatcher.php'] as $privateLabDeclaration)require_once __DIR__.'/'.$privateLabDeclaration;
unset($privateLabDeclaration);
