<?php
declare(strict_types=1);
ob_start();
require __DIR__.'/../src/publication-runtime.php';
require __DIR__.'/../src/publication-runtime.php';
if (ob_get_clean()!=='' || !class_exists('Celebritte\Http\GuestEventRouter') || !class_exists('Celebritte\Publication\PdoEventPublication') || !class_exists('Celebritte\Studio\PdoStudioDraftStore') || !class_exists('Celebritte\Publication\PdoPublicSitemap') || !class_exists('Celebritte\Sharing\LocalQrEncoder') || !class_exists('Celebritte\Sharing\PublishedArtworkCard') || !class_exists('Celebritte\Http\SitemapRouter') || !class_exists('Celebritte\Event\PdoInvitationRecipientConsent')) throw new RuntimeException('Publication declarations not isolated');
echo "1 publication runtime declaration check passed\n";
