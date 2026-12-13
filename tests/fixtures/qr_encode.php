<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli'||$argc!==2) exit(2);
require __DIR__.'/../../src/Identity/ProfileSlug.php';
require __DIR__.'/../../src/Sharing/InvitationCard.php';
require __DIR__.'/../../src/Sharing/LocalQrEncoder.php';
try {echo (new \Celebritte\Sharing\LocalQrEncoder())->encode($argv[1]);} catch (Throwable) {exit(1);}
