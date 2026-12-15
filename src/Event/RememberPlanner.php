<?php
declare(strict_types=1);
namespace Celebritte\Event;

/** Only a valid civil occurrence whose resolved UTC year is outside the ledger range. */
final class RememberUtcRangeException extends \InvalidArgumentException {}

/** Deterministic reminder occurrence calculation, not a delivery authorization or a persisted rule. */
final class RememberPlanner
{
    public const MAX_OCCURRENCES=366;
    private const MIN_YEAR=2000;
    private const MAX_YEAR=2100;

    /** Absolute local recurrence. Invalid month days, nonexistent hours and quiet hours are skipped, never silently moved. */
    public static function recurring(string $local,string $zone,string $frequency,int $interval,int $count,string $fold='reject',?array $quiet=null):array
    {
        return self::recurrence($local,$zone,$frequency,$interval,$count,$fold,$quiet,false);
    }

    /** Validation-only repair path for previously stored absolute rules; never returns an instant. */
    public static function legacyUtcBoundary(string $local,string $zone,string $frequency,int $interval,int $count,string $fold,?array $quiet):bool
    {
        foreach (self::recurrence($local,$zone,$frequency,$interval,$count,$fold,$quiet,true) as $row) {
            if ($row['status']==='utc-out-of-range') return true;
        }
        return false;
    }

    private static function recurrence(string $local,string $zone,string $frequency,int $interval,int $count,string $fold,?array $quiet,bool $repair):array
    {
        $base=self::civil($local);$tz=self::zone($zone);self::options($fold,$quiet);
        $max=match($frequency){'once'=>1,'daily'=>366,'weekly'=>52,'monthly'=>12,'yearly'=>10,default=>throw new \InvalidArgumentException('Invalid recurrence')};
        if ($interval<1||$interval>$max||$count<1||$count>self::MAX_OCCURRENCES||($frequency==='once'&&$count!==1)) throw new \InvalidArgumentException('Invalid recurrence bounds');
        $out=[];
        for ($i=0;$i<$count;++$i) {
            $step=$i*$interval;
            if ($frequency==='monthly'||$frequency==='yearly') {
                $month=(int)$base->format('Y')*12+(int)$base->format('n')-1+$step*($frequency==='yearly'?12:1);
                $y=intdiv($month,12);$m=$month%12+1;$d=(int)$base->format('j');
                self::year($y);
                $candidate=sprintf('%04d-%02d-%02dT%s',$y,$m,$d,$base->format('H:i:s'));
                if (!checkdate($m,$d,$y)) {$out[]=self::skipped($i,$candidate,'invalid-month-day');continue;}
            } else {
                $days=$frequency==='weekly'?$step*7:$step;
                $date=$base->modify('+'.$days.' days');self::year((int)$date->format('Y'));
                $candidate=$date->format('Y-m-d\TH:i:s');
            }
            $out[]=self::resolve($i,$candidate,$tz,$fold,$quiet,$repair);
        }
        return $out;
    }

    /** Relative hours are elapsed time; relative days retain the event's local wall-clock time. */
    public static function relative(string $eventUtc,string $zone,int $offset,string $unit,string $fold='reject',?array $quiet=null):array
    {
        if (!str_ends_with($eventUtc,'Z')) throw new \InvalidArgumentException('UTC anchor required');
        $anchor=self::civil(substr($eventUtc,0,-1));$tz=self::zone($zone);self::options($fold,$quiet);
        $limit=match($unit){'days'=>366,'hours'=>8784,default=>throw new \InvalidArgumentException('Invalid relative unit')};
        if ($offset<-$limit||$offset>$limit) throw new \InvalidArgumentException('Invalid relative offset');
        if ($unit==='hours'||$offset===0) {
            $instant=$anchor->getTimestamp()+($unit==='hours'?$offset*3600:0);
            return self::resolved(0,(new \DateTimeImmutable('@'.$instant))->setTimezone($tz)->format('Y-m-d\TH:i:s'),$instant,$quiet);
        }
        $wall=$anchor->setTimezone($tz)->format('Y-m-d\TH:i:s');
        $target=self::civil($wall)->modify(sprintf('%+d days',$offset));self::year((int)$target->format('Y'));
        return self::resolve(0,$target->format('Y-m-d\TH:i:s'),$tz,$fold,$quiet);
    }

    /** Strict canonical civil time, represented temporarily in UTC to perform Gregorian arithmetic. */
    private static function civil(string $value):\DateTimeImmutable
    {
        if (preg_match('/\A[0-9]{4}-[0-9]{2}-[0-9]{2}T[0-9]{2}:[0-9]{2}:[0-9]{2}\z/D',$value)!==1) throw new \InvalidArgumentException('Invalid civil time');
        self::year((int)substr($value,0,4));
        $date=\DateTimeImmutable::createFromFormat('!Y-m-d\TH:i:s',$value,new \DateTimeZone('UTC'));
        if ($date===false||$date->format('Y-m-d\TH:i:s')!==$value) throw new \InvalidArgumentException('Invalid civil time');
        return $date;
    }
    private static function year(int $year):void
    {if ($year<self::MIN_YEAR||$year>self::MAX_YEAR) throw new \InvalidArgumentException('Reminder year outside supported range');}
    private static function zone(string $zone):\DateTimeZone
    {
        if (strlen($zone)>80||($zone!=='UTC'&&!in_array($zone,\DateTimeZone::listIdentifiers(\DateTimeZone::ALL),true))) throw new \InvalidArgumentException('Invalid IANA time zone');
        return new \DateTimeZone($zone);
    }
    private static function options(string $fold,?array $quiet):void
    {
        if (!in_array($fold,['reject','earlier','later'],true)) throw new \InvalidArgumentException('Invalid repeated-hour policy');
        if ($quiet===null) return;
        if (count($quiet)!==2||!is_string($quiet['start']??null)||!is_string($quiet['end']??null)||$quiet['start']===$quiet['end']) throw new \InvalidArgumentException('Invalid quiet hours');
        foreach ($quiet as $time) if (preg_match('/\A(?:[01][0-9]|2[0-3]):[0-5][0-9]\z/D',$time)!==1) throw new \InvalidArgumentException('Invalid quiet time');
    }

    /** Resolve every actual offset near the civil instant; roundtrip rejects DST gaps and detects folds. */
    private static function resolve(int $ordinal,string $local,\DateTimeZone $zone,string $fold,?array $quiet,bool $repair=false):array
    {
        $nominal=self::civil($local)->getTimestamp();$choices=[];
        $transitions=$zone->getTransitions($nominal-172800,$nominal+172800);
        if ($transitions===false) throw new \RuntimeException('IANA transitions unavailable');
        foreach (array_unique(array_column($transitions,'offset')) as $offset) {
            $instant=$nominal-$offset;
            if ((new \DateTimeImmutable('@'.$instant))->setTimezone($zone)->format('Y-m-d\TH:i:s')===$local) $choices[]=$instant;
        }
        sort($choices,SORT_NUMERIC);
        if ($choices===[]) return self::skipped($ordinal,$local,'nonexistent');
        if (count($choices)>1&&$fold==='reject') return self::skipped($ordinal,$local,'ambiguous');
        return self::resolved($ordinal,$local,$fold==='later'?$choices[count($choices)-1]:$choices[0],$quiet,$repair);
    }
    private static function resolved(int $ordinal,string $local,int $instant,?array $quiet,bool $repair=false):array
    {
        self::year((int)substr($local,0,4));
        // A valid civil year can cross a UTC year boundary; the ledger requires both in range.
        $year=(int)gmdate('Y',$instant);
        if ($year<self::MIN_YEAR||$year>self::MAX_YEAR) {
            if ($repair) return self::skipped($ordinal,$local,'utc-out-of-range');
            throw new RememberUtcRangeException('Reminder UTC year outside supported range');
        }
        if ($quiet!==null) {
            $time=substr($local,11,5);[$start,$end]=[$quiet['start'],$quiet['end']];
            if ($start<$end?($time>=$start&&$time<$end):($time>=$start||$time<$end)) return self::skipped($ordinal,$local,'quiet-hours');
        }
        return ['ordinal'=>$ordinal,'local'=>$local,'utc'=>gmdate('Y-m-d\TH:i:s\Z',$instant),'status'=>'planned'];
    }
    private static function skipped(int $ordinal,string $local,string $reason):array
    {return ['ordinal'=>$ordinal,'local'=>$local,'utc'=>null,'status'=>$reason];}
}
