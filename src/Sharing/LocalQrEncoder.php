<?php
declare(strict_types=1);

namespace Celebritte\Sharing;

require_once __DIR__.'/PublicEventUrl.php';

/** Optional local Endroid 6.x adapter; enable only after locked dependencies and scan QA. */
final class LocalQrEncoder implements QrPngEncoder
{
    public function encode(string $url): string
    {
        PublicEventUrl::validate($url);
        if (!extension_loaded('gd') || !class_exists(\Endroid\QrCode\QrCode::class)) {
            throw new \RuntimeException('Local QR encoder unavailable');
        }
        $code = new \Endroid\QrCode\QrCode(data:$url, errorCorrectionLevel:\Endroid\QrCode\ErrorCorrectionLevel::Medium,
            size:600, margin:120, roundBlockSizeMode:\Endroid\QrCode\RoundBlockSizeMode::Margin);
        return (new \Endroid\QrCode\Writer\PngWriter())->write($code)->getString();
    }
}
