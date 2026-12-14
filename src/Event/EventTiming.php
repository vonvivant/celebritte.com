<?php
declare(strict_types=1);
namespace Celebritte\Event;

/** Private event time. UTC instants are authoritative; zone is the explicit civil-time context. */
final class EventTiming
{
    public const MAX_VERSION=10000;

    public static function values(array $fields):array
    {
        if (count($fields)!==3||!is_string($fields['start']??null)||!is_string($fields['end']??null)||!is_string($fields['zone']??null)) throw new \InvalidArgumentException('Invalid event timing fields');
        [$start,$end,$zone]=[$fields['start'],$fields['end'],$fields['zone']];
        // Empty triple is an explicit cleared revision, not a synthesized event date.
        if ($start===''&&$end===''&&$zone==='') return [null,null,null];
        if ($start===''||$end===''||$zone==='') throw new \InvalidArgumentException('Incomplete event timing');
        foreach ([$start,$end] as $instant) {
            $value=RememberPlanner::relative($instant,$zone,0,'hours');
            if ($value['utc']!==$instant||$value['status']!=='planned') throw new \InvalidArgumentException('Invalid event instant');
        }
        if ($end<=$start) throw new \InvalidArgumentException('Event end must follow start');
        return [$start,$end,$zone];
    }

    public static function projection(?array $fields,int $version):array
    {
        if ($version===0&&$fields===null) return ['version'=>'0','fields'=>null];
        if ($version<1||$version>self::MAX_VERSION||$fields===null) throw new \InvalidArgumentException('Invalid event timing revision');
        [$start,$end,$zone]=self::values($fields);
        return ['version'=>(string)$version,'fields'=>$start===null?null:['start'=>$start,'end'=>$end,'zone'=>$zone]];
    }

    /** Revalidate the stored/owner projection, including a cleared nonzero revision. */
    public static function normalize(array $snapshot):array
    {
        if (count($snapshot)!==2||!is_string($snapshot['version']??null)||!preg_match('/\A(?:0|[1-9][0-9]{0,4})\z/D',$snapshot['version'])||!array_key_exists('fields',$snapshot)||($snapshot['fields']!==null&&!is_array($snapshot['fields']))) throw new \InvalidArgumentException('Invalid timing snapshot');
        $version=(int)$snapshot['version'];
        return self::projection($snapshot['fields']??($version===0?null:['start'=>'','end'=>'','zone'=>'']),$version);
    }
}
