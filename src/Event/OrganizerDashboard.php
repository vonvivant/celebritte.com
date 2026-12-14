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
            if (!is_int($row['version']??null) || $row['version']<1 || $row['version']>999999999999999999) throw new \InvalidArgumentException('Invalid invitation version');
            $invitations[]=['id'=>$row['id'],'capacity'=>$row['capacity'],'confirmed'=>$row['confirmed'],'status'=>$row['status'],'version'=>(string)$row['version']];
        }
        $schedule=EventSchedule::inspect($snapshot['schedule']);
        $inbox=GuestInbox::inspect($snapshot['inbox']);
        $schedule['items']=self::versions($schedule['items'],$snapshot['schedule']);
        $inbox['items']=self::versions($inbox['items'],$snapshot['inbox']);
        $dashboard=['rsvp'=>$rsvp,'invitations'=>$invitations,'guestGoal'=>GoalProgress::guests($target,$rsvp['confirmed']),
             'schedule'=>$schedule,
            'wishlist'=>self::versions(Wishlist::inspect($snapshot['wishlist']),$snapshot['wishlist']),
            'inbox'=>$inbox];
        if (array_key_exists('settings',$snapshot)) {
            $settings=$snapshot['settings'];
            if (!is_array($settings) || count($settings)!==3 || !array_key_exists('guestTarget',$settings)
                || !array_key_exists('shareWishes',$settings) || !is_int($settings['version']??null)
                || $settings['guestTarget']!==$target) throw new \InvalidArgumentException('Invalid settings snapshot');
            $dashboard['settings']=OrganizerSettings::projection(['guestTarget'=>$target,'shareWishes'=>$settings['shareWishes']],$settings['version']);
        }
        foreach (['notifications','rememberConsent'] as $consentKey) if (array_key_exists($consentKey,$snapshot)) {
            $n=$snapshot[$consentKey];
            if (!is_array($n) || count($n)!==2 || !is_bool($n['enabled']??null) || !is_string($n['version']??null)
                || !preg_match('/\A(?:0|[1-9][0-9]{0,17})\z/D',$n['version']) || ($n['version']==='0' && $n['enabled'])) throw new \InvalidArgumentException('Invalid notification snapshot');
            $dashboard[$consentKey]=['enabled'=>$n['enabled'],'version'=>$n['version']];
        }
        if (array_key_exists('mailSuppressed',$snapshot)) {
            if (!is_bool($snapshot['mailSuppressed'])) throw new \InvalidArgumentException('Invalid mail suppression state');
            $dashboard['mailSuppressed']=$snapshot['mailSuppressed'];
        }
        if (array_key_exists('rememberHistory',$snapshot)) {
            if (!is_array($snapshot['rememberHistory'])) throw new \InvalidArgumentException('Invalid reminder history');
            $dashboard['rememberHistory']=RememberHistory::project($workspaceId,$eventId,$access->ownerId,$snapshot['rememberHistory']);
        }
        if (array_key_exists('rememberRules',$snapshot)) {
            if (!is_array($snapshot['rememberRules'])) throw new \InvalidArgumentException('Invalid reminder rules');
            $dashboard['rememberRules']=RememberRule::projection($snapshot['rememberRules']);
        }
        if (array_key_exists('eventTiming',$snapshot)) {
            if (!is_array($snapshot['eventTiming'])) throw new \InvalidArgumentException('Invalid timing snapshot');
            $dashboard['eventTiming']=EventTiming::normalize($snapshot['eventTiming']);
            [, $dashboard['eventTitle']]=OwnerEvents::values(['slug'=>'event','title'=>$snapshot['eventTitle']??null]);
        }
        if (array_key_exists('moneyGoals',$snapshot)) {
            $g=$snapshot['moneyGoals'];
            if (!is_array($g) || !is_string($g['version']??null) || !preg_match('/\A(?:0|[1-9][0-9]{0,4})\z/D',$g['version']) || !array_key_exists('fields',$g) || ($g['fields']!==null && !is_array($g['fields']))) throw new \InvalidArgumentException('Invalid money goals snapshot');
            $dashboard['moneyGoals']=OrganizerMoneyGoals::projection($g['fields'],(int)$g['version']);
        }
        return $dashboard;
    }

    /** Attach versions only to the authorized owner projection; guest views stay unchanged. */
    private static function versions(array $items,array $rows): array
    {
        $versions=[];
        foreach ($rows as $row) {
            if (!is_int($row['version']??null) || $row['version']<1 || $row['version']>999999999999999999) throw new \InvalidArgumentException('Invalid content version');
            $versions['id:'.$row['id']]=(string)$row['version'];
        }
        foreach ($items as &$item) $item['version']=$versions['id:'.$item['id']];
        unset($item);
        return $items;
    }
}
