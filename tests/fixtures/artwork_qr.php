<?php
declare(strict_types=1);
require __DIR__.'/../../src/Identity/ProfileSlug.php';
require __DIR__.'/../../src/Sharing/InvitationCard.php';
require __DIR__.'/../../src/Sharing/LocalQrEncoder.php';
echo 'data:image/png;base64,'.base64_encode((new \Celebritte\Sharing\LocalQrEncoder())->encode('https://celebritte.com/test-user/event'))."\n";
