<?php
declare(strict_types=1);
namespace Celebritte\Infrastructure;

/** Release runtime policy; new minor versions require explicit compatibility review. */
final class PhpRuntime
{
    /** Testable version/architecture policy, independent of the host running this check. */
    public static function supports(int $versionId, int $integerBytes): bool
    {
        return $versionId >= 80500 && $versionId < 80600 && $integerBytes === 8;
    }

    public static function assertSupported(): void
    {
        if (!self::supports(PHP_VERSION_ID, PHP_INT_SIZE)) {
            throw new \RuntimeException('Celebritte requires 64-bit PHP 8.5.x');
        }
    }
}
