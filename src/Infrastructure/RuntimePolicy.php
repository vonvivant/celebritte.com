<?php
declare(strict_types=1);
namespace Celebritte\Infrastructure;

/** Acceptance targets one supported PHP branch on a 64-bit runtime. */
final class RuntimePolicy
{
    public static function supports(int $versionId, int $intSize): bool
    {
        return $versionId >= 80500 && $versionId < 80600 && $intSize === 8;
    }
}
