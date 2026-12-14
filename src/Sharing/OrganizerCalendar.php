<?php
declare(strict_types=1);
namespace Celebritte\Sharing;

use Celebritte\Event\{EventSchedule,EventTiming,OwnerEvents};

/** Private one-time agenda export. The caller must obtain an authorized scoped owner snapshot. */
final class OrganizerCalendar
{
    public const MAX_BYTES=524288;

    public static function render(string $workspace,string $event,#[\SensitiveParameter] array $rows,int $now): string
    {
        foreach ([$workspace,$event] as $id) if (!preg_match('/\A[0-9a-f]{32}\z/D',$id)) throw new \InvalidArgumentException('Invalid calendar scope');
        if (!array_is_list($rows) || $rows===[] || $now<1 || $now>253402300799) throw new \InvalidArgumentException('Invalid calendar snapshot');
        $items=EventSchedule::inspect($rows)['items'];
        $stamp=gmdate('Ymd\THis\Z',$now);
        $lines=['BEGIN:VCALENDAR','VERSION:2.0','PRODID:-//Celebritte//Private Agenda//EN','CALSCALE:GREGORIAN'];
        foreach ($items as $item) {
            if (!preg_match('/\A[0-9a-f]{32}\z/D',$item['id'])) throw new \InvalidArgumentException('Invalid calendar activity');
            // Deterministic within one event, without placing raw scope or item IDs in UID.
            $uid=hash('sha256',"celebritte-private-agenda-v1\0".$workspace.$event.$item['id']).'@celebritte.com';
            $lines[]='BEGIN:VEVENT';
            $lines[]='UID:'.$uid;
            $lines[]='DTSTAMP:'.$stamp;
            $lines[]='DTSTART:'.str_replace(['-',':'],'',$item['start']);
            $lines[]='DTEND:'.str_replace(['-',':'],'',$item['end']);
            $lines[]='CLASS:PRIVATE';
            $lines[]='SUMMARY:'.str_replace(['\\',';',','],['\\\\','\\;','\\,'],$item['title']);
            $lines[]='END:VEVENT';
        }
        $lines[]='END:VCALENDAR';
        $body=implode("\r\n",array_map(self::fold(...),$lines))."\r\n";
        if (strlen($body)>self::MAX_BYTES) throw new \RuntimeException('Calendar budget exceeded');
        return $body;
    }

    /** One-time owner export of the main event date; independent UID and version from agenda items. */
    public static function renderEvent(string $workspace,string $event,string $title,array $timing,int $now):string
    {
        foreach ([$workspace,$event] as $id) OwnerEvents::id($id);
        OwnerEvents::values(['slug'=>'event','title'=>$title]);
        $timing=EventTiming::normalize($timing);$f=$timing['fields'];
        if ($f===null||$now<1||$now>253402300799) throw new \InvalidArgumentException('Invalid main event calendar');
        $uid=hash('sha256',"celebritte-private-event-v1\0".$workspace.$event).'@celebritte.com';
        $lines=['BEGIN:VCALENDAR','VERSION:2.0','PRODID:-//Celebritte//Private Event//EN','CALSCALE:GREGORIAN','BEGIN:VEVENT',
            'UID:'.$uid,'DTSTAMP:'.gmdate('Ymd\THis\Z',$now),'DTSTART:'.str_replace(['-',':'],'',$f['start']),
            'DTEND:'.str_replace(['-',':'],'',$f['end']),'SEQUENCE:'.$timing['version'],'CLASS:PRIVATE',
            'SUMMARY:'.str_replace(['\\',';',','],['\\\\','\\;','\\,'],$title),'END:VEVENT','END:VCALENDAR'];
        $body=implode("\r\n",array_map(self::fold(...),$lines))."\r\n";
        if (strlen($body)>self::MAX_BYTES) throw new \RuntimeException('Calendar budget exceeded');
        return $body;
    }

    /** RFC 5545 physical lines <=75 octets; continuations begin with one space. */
    private static function fold(string $line): string
    {
        $parts=[];$part='';
        foreach (preg_split('//u',$line,-1,PREG_SPLIT_NO_EMPTY) as $char) {
            if (strlen($part.$char)>75) {$parts[]=$part;$part=' ';}
            $part.=$char;
        }
        $parts[]=$part;
        return implode("\r\n",$parts);
    }
}
