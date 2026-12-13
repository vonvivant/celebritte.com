<?php
declare(strict_types=1);
namespace Celebritte\Sharing;

use Celebritte\Event\EventSchedule;

/** One-time guest agenda export. No private activities, raw IDs, credentials or feed URL. */
final class GuestAgendaCalendar
{
    public const MAX_BYTES=524288;

    public static function render(string $workspace,string $event,#[\SensitiveParameter] array $rows,int $now):?string
    {
        foreach ([$workspace,$event] as $id) if (!preg_match('/\A[0-9a-f]{32}\z/D',$id)) throw new \InvalidArgumentException('Invalid agenda scope');
        if (!array_is_list($rows)||$now<1||$now>253402300799) throw new \InvalidArgumentException('Invalid agenda snapshot');
        $items=EventSchedule::inspect($rows,true)['items'];
        if ($items===[]) return null;
        $stamp=gmdate('Ymd\THis\Z',$now);
        $lines=['BEGIN:VCALENDAR','VERSION:2.0','PRODID:-//Celebritte//Guest Agenda//EN','CALSCALE:GREGORIAN'];
        foreach ($items as $item) {
            if (!preg_match('/\A[0-9a-f]{32}\z/D',$item['id'])) throw new \InvalidArgumentException('Invalid agenda activity');
            // Stable within the guest export, separate from owner export UIDs.
            $uid=hash('sha256',"celebritte-guest-agenda-v1\0".$workspace.$event.$item['id']).'@celebritte.com';
            $lines[]='BEGIN:VEVENT';$lines[]='UID:'.$uid;$lines[]='DTSTAMP:'.$stamp;
            $lines[]='DTSTART:'.str_replace(['-',':'],'',$item['start']);$lines[]='DTEND:'.str_replace(['-',':'],'',$item['end']);
            $lines[]='CLASS:PRIVATE';$lines[]='SUMMARY:'.str_replace(['\\',';',','],['\\\\','\\;','\\,'],$item['title']);
            $lines[]='END:VEVENT';
        }
        $lines[]='END:VCALENDAR';
        $body=implode("\r\n",array_map(self::fold(...),$lines))."\r\n";
        if (strlen($body)>self::MAX_BYTES) throw new \RuntimeException('Agenda budget exceeded');
        return $body;
    }

    private static function fold(string $line):string
    {
        $parts=[];$part='';
        foreach (preg_split('//u',$line,-1,PREG_SPLIT_NO_EMPTY) as $char) {
            if (strlen($part.$char)>75) {$parts[]=$part;$part=' ';}
            $part.=$char;
        }
        $parts[]=$part;return implode("\r\n",$parts);
    }
}
