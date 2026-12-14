<?php
declare(strict_types=1);
namespace Celebritte\Sharing;

use Celebritte\Event\EventTiming;

/** Main-event snapshot only. No address, notes, event URL or access credentials in the calendar file. */
final class PublishedEventCalendar
{
    public static function projection(string $title,array $timing):array
    {
        if (strlen($title)>1200||preg_match('//u',$title)!==1||!is_int($timing['sequence']??null)||$timing['sequence']<1||$timing['sequence']>2147483647
            ||!is_int($timing['updatedAt']??null)||$timing['updatedAt']<1||$timing['updatedAt']>253402300799) throw new \InvalidArgumentException('Invalid published calendar');
        [$start,$end,$zone]=EventTiming::values(['start'=>$timing['start']??null,'end'=>$timing['end']??null,'zone'=>$timing['zone']??null]);
        if ($start===null) throw new \InvalidArgumentException('Missing published timing');
        $title=trim(preg_replace('/[\x00-\x1f\x7f-\x9f]/u',' ',$title));
        if ($title==='') $title='Celebritte';
        return ['title'=>$title,'start'=>$start,'end'=>$end,'zone'=>$zone];
    }
    public static function render(string $workspace,string $event,string $title,array $timing,bool $private):string
    {
        foreach ([$workspace,$event] as $id) if (preg_match('/\A[0-9a-f]{32}\z/D',$id)!==1) throw new \InvalidArgumentException('Invalid event calendar scope');
        $p=self::projection($title,$timing);
        $uid=hash('sha256',"celebritte-published-main-v1\0".$workspace.$event).'@celebritte.com';
        $lines=['BEGIN:VCALENDAR','VERSION:2.0','PRODID:-//Celebritte//Published Event//EN','CALSCALE:GREGORIAN','BEGIN:VEVENT',
            'UID:'.$uid,'DTSTAMP:'.gmdate('Ymd\THis\Z',$timing['updatedAt']),'SEQUENCE:'.$timing['sequence'],
            'DTSTART:'.str_replace(['-',':'],'',$p['start']),'DTEND:'.str_replace(['-',':'],'',$p['end']),
            'CLASS:'.($private?'PRIVATE':'PUBLIC'),'SUMMARY:'.str_replace(['\\',';',','],['\\\\','\\;','\\,'],$p['title']),
            'END:VEVENT','END:VCALENDAR'];
        return implode("\r\n",array_map(self::fold(...),$lines))."\r\n";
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
