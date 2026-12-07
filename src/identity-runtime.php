<?php
declare(strict_types=1);

// Explicit, ordered declarations for identity only. Some files define multiple symbols.
// The list is fixed in source, never derived from a class name or request parameter.
// Loading this file does not read secrets, connect to a database or dispatch HTTP.
foreach ([
    'Identity/Credentials.php',
    'Identity/Registration.php',
    'Identity/PasswordSession.php',
    'Identity/PdoPasswordSessionStore.php',
    'Infrastructure/DatabaseConfig.php',
    'Infrastructure/IdentityConfig.php',
    'Security/SessionTransport.php',
    'Security/AuthThrottle.php',
    'Security/FixedWindow.php',
    'Security/FileRateLimitStore.php',
    'Security/IdentityGateway.php',
    'Http/IdentityForm.php',
    'Http/IdentityPost.php',
    'Http/IdentityResponse.php',
    'Http/IdentityRouter.php',
    'Infrastructure/IdentityBootstrap.php',
] as $identityDeclaration) {
    require_once __DIR__.'/'.$identityDeclaration;
}
unset($identityDeclaration);
