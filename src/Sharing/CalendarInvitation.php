<?php
declare(strict_types=1);

namespace Celebritte\Sharing;

/** Public event export only. Private calendar files need a separately authorized delivery path. */
final readonly class CalendarInvitation
{
    public function __construct(private ShareMetadata $meta, private string $eventId,
        private \DateTimeImmutable $start, private \DateTimeImmutable $end,
        private \DateTimeImmutable $updated, private int $sequence = 0, private ?string $location = null)
    {
        if (!$meta->publicEvent || preg_match('/\A[0-9a-f]{32}\z/D',$eventId)!==1 || $end <= $start || $sequence<0 || $sequence>2147483647) {
            throw new \InvalidArgumentException('Invalid public calendar event');
        }
        // RFC 5545 uses four-digit years and whole seconds. Reject dates that would be changed by export.
        foreach ([$start,$end,$updated] as $date) {
            $year=self::utc($date,'Y');
            if (preg_match('/\A[0-9]{4}\z/D',$year)!==1 || $year==='0000') throw new \InvalidArgumentException('Invalid calendar year');
        }
        if ($start->format('u')!=='000000' || $end->format('u')!=='000000') throw new \InvalidArgumentException('Whole-second event times required');
        // Location is optional and must be approved public text from the same revision, never a private address.
        if ($location!==null && ($location==='' || trim($location)!==$location || strlen($location)>1200 || preg_match('//u',$location)!==1
            || preg_match('/[\x00-\x1f\x7f-\x9f]/u',$location)===1 || preg_match_all('/./us',$location)>300)) throw new \InvalidArgumentException('Invalid public calendar location');
    }
    private static function utc(\DateTimeImmutable $date,string $format): string
    {
        return $date->setTimezone(new \DateTimeZone('UTC'))->format($format);
    }
    /** Links are only sent to providers when recipients choose to open them. */
    public function links(): array
    {
        $start=self::utc($this->start,'Ymd\THis\Z'); $end=self::utc($this->end,'Ymd\THis\Z');
        $google=['action'=>'TEMPLATE','text'=>$this->meta->title,'dates'=>$start.'/'.$end,'details'=>$this->meta->description];
        $outlook=['path'=>'/calendar/action/compose','rru'=>'addevent','subject'=>$this->meta->title,
            'startdt'=>self::utc($this->start,'Y-m-d\TH:i:s\Z'),'enddt'=>self::utc($this->end,'Y-m-d\TH:i:s\Z'),'body'=>$this->meta->description];
        if ($this->location!==null) { $google['location']=$this->location; $outlook['location']=$this->location; }
        $query=static fn(array $params):string=>http_build_query($params,'','&',PHP_QUERY_RFC3986);
        return ['google'=>'https://calendar.google.com/calendar/render?'.$query($google),
            'outlook'=>'https://outlook.live.com/calendar/0/deeplink/compose?'.$query($outlook),
            'outlook365'=>'https://outlook.office.com/calendar/0/deeplink/compose?'.$query($outlook),
            'ics'=>$this->meta->url.'/calendar.ics'];
    }
    public function emailButtons(): string
    {
        $labels=match($this->meta->locale){'en'=>['Add to calendar','Apple Calendar / .ics'],'pt'=>['Adicionar ao calendário','Apple Calendar / .ics'],default=>['Agregar al calendario','Apple Calendar / .ics']};
        $names=['google'=>'Google Calendar','outlook'=>'Outlook.com','outlook365'=>'Microsoft 365','ics'=>$labels[1]];
        $html='<p>'.ShareMetadata::escape($labels[0]).'</p>';
        foreach ($this->links() as $key=>$url) { $html.='<p><a href="'.ShareMetadata::escape($url).'">'.ShareMetadata::escape($names[$key]).'</a></p>'; }
        return $html;
    }
    private static function escapeIcs(string $s): string
    {
        return str_replace(["\\",";",",","\r\n","\r","\n"],["\\\\","\\;","\\,","\\n","\\n","\\n"],$s);
    }
    /** RFC 5545: fold at <=75 octets, never split a UTF-8 codepoint. */
    private static function fold(string $line): string
    {
        $out=''; $part='';
        foreach (preg_split('//u',$line,-1,PREG_SPLIT_NO_EMPTY) as $char) {
            if (strlen($part.$char)>75) { $out.=$part."\r\n"; $part=' '; }
            $part.=$char;
        }
        return $out.$part;
    }
    public function ics(): string
    {
        $lines=['BEGIN:VCALENDAR','VERSION:2.0','PRODID:-//Celebritte//Invitation//EN','CALSCALE:GREGORIAN','BEGIN:VEVENT',
            'UID:'.$this->eventId.'@celebritte.com','DTSTAMP:'.self::utc($this->updated,'Ymd\THis\Z'),
            'DTSTART:'.self::utc($this->start,'Ymd\THis\Z'),'DTEND:'.self::utc($this->end,'Ymd\THis\Z'),'SEQUENCE:'.$this->sequence,
            'SUMMARY:'.self::escapeIcs($this->meta->title),'DESCRIPTION:'.self::escapeIcs($this->meta->description),'URL:'.$this->meta->url];
        if ($this->location!==null) $lines[]='LOCATION:'.self::escapeIcs($this->location);
        $lines[]='END:VEVENT';$lines[]='END:VCALENDAR';
        return implode("\r\n",array_map(self::fold(...),$lines))."\r\n";
    }
}
