<?php
declare(strict_types=1);
namespace Celebritte\Event;

/** Read model composition only. The store must resolve access and all rows in one consistent, scoped read. */
final class OrganizerDashboard
{
    /** Null means denied; never evaluate private content before checking access. */
    public static function build(OrganizerAccess $access,string $workspaceId,string $eventId,array $snapshot): ?array
    {
        if (!$access->allows($workspaceId,$eventId)) return null;
        if (($snapshot['workspaceId']??null)!==$workspaceId || ($snapshot['eventId']??null)!==$eventId) {
            throw new \InvalidArgumentException('Snapshot scope mismatch');
        }
        foreach (['invitations','schedule','wishlist','inbox'] as $key) {
            if (!is_array($snapshot[$key]??null)) throw new \InvalidArgumentException('Incomplete dashboard snapshot');
            // Each trusted query must stamp the scope on every row; reject accidental mixed-event batches.
            foreach ($snapshot[$key] as $row) {
                if (!is_array($row) || ($row['workspaceId']??null)!==$workspaceId || ($row['eventId']??null)!==$eventId) {
                    throw new \InvalidArgumentException('Dashboard row scope mismatch');
                }
            }
        }
        $target=$snapshot['guestTarget']??null;
        if ($target!==null && !is_int($target)) throw new \InvalidArgumentException('Invalid guest target');
        $rsvp=RsvpSummary::summarize($snapshot['invitations']);
        // Explicit owner projection; versions travel as decimal strings to avoid JavaScript precision loss.
        $invitations=[];
        foreach ($snapshot['invitations'] as $row) {
            if (!is_int($row['version']??null) || $row['version']<1 || $row['version']>=PHP_INT_MAX) throw new \InvalidArgumentException('Invalid invitation version');
            $invitations[]=['id'=>$row['id'],'capacity'=>$row['capacity'],'confirmed'=>$row['confirmed'],'status'=>$row['status'],'version'=>(string)$row['version']];
        }
        return ['rsvp'=>$rsvp,'invitations'=>$invitations,'guestGoal'=>GoalProgress::guests($target,$rsvp['confirmed']),
            'schedule'=>EventSchedule::inspect($snapshot['schedule']),
            'wishlist'=>Wishlist::inspect($snapshot['wishlist']),
            'inbox'=>GuestInbox::inspect($snapshot['inbox'])];
    }
}
