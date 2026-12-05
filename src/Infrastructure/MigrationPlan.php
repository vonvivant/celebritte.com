<?php
declare(strict_types=1);

namespace Celebritte\Infrastructure;

/** Read-only inventory and ledger comparison. This class never executes DDL. */
final class MigrationPlan
{
    /** @return array<string,string> filename => lowercase SHA-256 */
    public static function inventory(string $directory): array
    {
        if (!is_dir($directory) || is_link($directory)) { throw new \RuntimeException('Invalid migration directory'); }
        $names = scandir($directory);
        if ($names === false) { throw new \RuntimeException('Cannot read migration directory'); }
        $result = [];
        $next = 1;
        foreach ($names as $name) {
            if ($name === '.' || $name === '..') { continue; }
            $path = $directory . DIRECTORY_SEPARATOR . $name;
            if (preg_match('/\A([0-9]{3})_[a-z0-9_]+\.sql\z/', $name, $match) !== 1
                || (int)$match[1] !== $next || !is_file($path) || is_link($path)) {
                throw new \RuntimeException('Invalid or noncontiguous migration inventory');
            }
            $digest = hash_file('sha256', $path);
            if ($digest === false) { throw new \RuntimeException('Cannot hash migration'); }
            $result[$name] = $digest;
            ++$next;
        }
        if (!$result) { throw new \RuntimeException('Empty migration inventory'); }
        return $result;
    }

    /** Ledger is an ordered list of rows from trusted persistence; fail on drift or incomplete DDL. */
    public static function pending(array $inventory, array $ledger): array
    {
        $names = array_keys($inventory);
        if (!$inventory || !array_is_list($ledger) || count($ledger) > count($names)) {
            throw new \RuntimeException('Invalid migration ledger');
        }
        foreach ($inventory as $name => $digest) {
            if (!is_string($name) || !is_string($digest) || preg_match('/\A[0-9a-f]{64}\z/', $digest) !== 1) {
                throw new \RuntimeException('Invalid migration digest');
            }
        }
        foreach ($ledger as $i => $row) {
            if (!is_array($row) || ($row['name'] ?? null) !== $names[$i] || ($row['state'] ?? null) !== 'APPLIED'
                || !is_string($row['sha256'] ?? null) || !hash_equals($inventory[$names[$i]], $row['sha256'])) {
                throw new \RuntimeException('Migration drift or incomplete application; manual recovery required');
            }
        }
        return array_slice($inventory, count($ledger), null, true);
    }
}
