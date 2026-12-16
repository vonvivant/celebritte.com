<?php
declare(strict_types=1);
require_once __DIR__.'/identity-runtime.php';
foreach(['Identity/ProfileSlug.php','Identity/EmailVerification.php','Identity/PdoEmailVerificationStore.php','Identity/PasswordReset.php','Identity/PdoPasswordResetStore.php','Identity/IdentityMailVault.php','Identity/PdoIdentityMailIssue.php','Identity/PdoIdentityMailActivation.php','Event/OrganizerOutboxWorker.php','Identity/PdoIdentityMailWorker.php','Http/IdentityMailLabRouter.php','Infrastructure/IdentityMailLabBootstrap.php','Infrastructure/IdentityMailKeyConfig.php'] as $identityMailDeclaration)require_once __DIR__.'/'.$identityMailDeclaration;
unset($identityMailDeclaration);
