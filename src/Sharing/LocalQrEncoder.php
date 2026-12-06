<?php
declare(strict_types=1);

namespace Celebritte\Sharing;

/** Optional local Endroid 6.x adapter; enable only after locked dependencies and scan QA. */
final class LocalQrEncoder implements QrPngEncoder
{
    public function encode(string $url): string
    {
        if (preg_match('~\Ahttps://celebritte\.com/[a-z0-9-]{3,30}/[a-z0-9-]{1,80}\z~D',$url)!==1) {
            throw new \InvalidArgumentException('Invalid public event URL');
        }
        if (!extension_loaded('gd') || !class_exists(\Endroid\QrCode\QrCode::class)) {
            throw new \RuntimeException('Local QR encoder unavailable');
        }
        $code = new \Endroid\QrCode\QrCode(data:$url, errorCorrectionLevel:\Endroid\QrCode\ErrorCorrectionLevel::Medium,
            size:600, margin:120, roundBlockSizeMode:\Endroid\QrCode\RoundBlockSizeMode::Margin);
        return (new \Endroid\QrCode\Writer\PngWriter())->write($code)->getString();
    }
}
