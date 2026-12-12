<?php
declare(strict_types=1);
namespace Celebritte\Event;

/** Private owner export of an already authorized snapshot. No contacts, text, tokens or internal versions. */
final class OrganizerRsvpCsv
{
    public const MAX_ROWS = 5000;
    public const MAX_BYTES = 524288;

    public static function render(#[\SensitiveParameter] array $rows): string
    {
        if (!array_is_list($rows) || count($rows)>self::MAX_ROWS) throw new \InvalidArgumentException('Invalid RSVP export snapshot');
        RsvpSummary::summarize($rows);
        // Fixed ASCII columns; prefix IDs to prevent formula evaluation and numeric coercion by spreadsheets.
        $body="invitation_id,status,capacity,confirmed,declined,pending\r\n";
        foreach ($rows as $row) {
            if (!preg_match('/\A[0-9a-f]{32}\z/D',$row['id'])) throw new \InvalidArgumentException('Invalid invitation identifier');
            $pending=$row['status']==='pending'?$row['capacity']:0;
            $declined=$row['status']==='pending'?0:$row['capacity']-$row['confirmed'];
            $body.=implode(',', ['id:'.$row['id'],$row['status'],$row['capacity'],$row['confirmed'],$declined,$pending])."\r\n";
        }
        if (strlen($body)>self::MAX_BYTES) throw new \RuntimeException('RSVP export exceeds budget');
        return $body;
    }
}
