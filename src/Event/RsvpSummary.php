<?php
declare(strict_types=1);
namespace Celebritte\Event;

/** Pure summary of one event's authorized, current invitation snapshots; no persistence or authorization. */
final class RsvpSummary
{
    private const MAX_PEOPLE = 1000000;

    /** Each invitation is unique; pending and declined apply to its full reserved capacity. */
    public static function summarize(array $invitations): array
    {
        if (count($invitations) > self::MAX_PEOPLE) {
            throw new \InvalidArgumentException('Invitation limit exceeded');
        }
        $seen = [];
        $result = ['invitations'=>0,'invited'=>0,'confirmed'=>0,'declined'=>0,'pending'=>0];
        foreach ($invitations as $row) {
            if (!is_array($row) || !is_string($row['id'] ?? null) || preg_match('/\A[A-Za-z0-9_-]{1,128}\z/D', $row['id']) !== 1
                || !is_int($row['capacity'] ?? null) || !is_int($row['confirmed'] ?? null)
                || !in_array($row['status'] ?? null, ['pending','confirmed','declined'], true)) {
                throw new \InvalidArgumentException('Invalid invitation snapshot');
            }
            $id = 'id:' . $row['id'];
            $capacity = $row['capacity'];
            $confirmed = $row['confirmed'];
            $status = $row['status'];
            if (isset($seen[$id]) || $capacity < 1 || $capacity > self::MAX_PEOPLE - $result['invited']
                || $confirmed < 0 || $confirmed > $capacity || ($status === 'confirmed' ? $confirmed === 0 : $confirmed !== 0)) {
                throw new \InvalidArgumentException('Inconsistent invitation snapshot');
            }
            $seen[$id] = true;
            ++$result['invitations'];
            $result['invited'] += $capacity;
            $result['confirmed'] += $confirmed;
            // A final positive response releases unused companion slots; no unresolved seats remain.
            $result['declined'] += $status === 'pending' ? 0 : $capacity - $confirmed;
            $result['pending'] += $status === 'pending' ? $capacity : 0;
        }
        return $result;
    }
}
