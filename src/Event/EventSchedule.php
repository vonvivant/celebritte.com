<?php
declare(strict_types=1);
namespace Celebritte\Event;

/** Pure schedule validation and conflict detection; callers must authorize and scope every row. */
final class EventSchedule
{
    private const MAX_ITEMS = 500;

    /** Canonical UTC timestamps; timezone conversion and ambiguous local times belong at the input boundary. */
    private static function instant(mixed $value): int
    {
        if (!is_string($value) || !preg_match('/\A\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z\z/D', $value)) {
            throw new \InvalidArgumentException('Invalid UTC timestamp');
        }
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d\TH:i:s\Z', $value, new \DateTimeZone('UTC'));
        if (!$date || $date->format('Y-m-d\TH:i:s\Z') !== $value || substr($value,0,4)==='0000') {
            throw new \InvalidArgumentException('Invalid UTC timestamp');
        }
        return $date->getTimestamp();
    }

    /** Return sorted safe projections and overlaps; private rows never enter a guest projection. */
    public static function inspect(array $rows, bool $guestView = false): array
    {
        if (count($rows)>self::MAX_ITEMS) throw new \InvalidArgumentException('Schedule limit exceeded');
        $seen=[]; $items=[];
        foreach ($rows as $row) {
            if (!is_array($row) || !is_string($row['id']??null)
                || !preg_match('/\A[A-Za-z0-9_-]{1,128}\z/D',$row['id'])
                || !is_string($row['title']??null) || trim($row['title'])==='' || strlen($row['title'])>400
                || preg_match('//u',$row['title'])!==1 || preg_match('/[\x00-\x1F\x7F]/',$row['title'])
                || !in_array($row['visibility']??null,['private','guests'],true)) {
                throw new \InvalidArgumentException('Invalid schedule row');
            }
            $id=$row['id']; $key='id:'.$id;
            $start=self::instant($row['start']??null); $end=self::instant($row['end']??null);
            if (isset($seen[$key]) || $end<=$start) throw new \InvalidArgumentException('Invalid schedule interval');
            $seen[$key]=true;
            if ($guestView && $row['visibility']!=='guests') continue;
            // Explicit projection prevents accidental disclosure of internal metadata.
            $items[]=['id'=>$id,'title'=>$row['title'],'start'=>$row['start'],'end'=>$row['end'],'visibility'=>$row['visibility'],'_start'=>$start,'_end'=>$end];
        }
        usort($items,static fn($a,$b)=>($a['_start']<=>$b['_start']) ?: strcmp($a['id'],$b['id']));
        $conflicts=[];
        foreach ($items as $i=>$a) {
            for ($j=$i+1,$n=count($items);$j<$n && $items[$j]['_start']<$a['_end'];++$j) {
                $conflicts[]=[$a['id'],$items[$j]['id']];
            }
        }
        foreach ($items as &$item) { unset($item['_start'],$item['_end']); }
        unset($item);
        return ['items'=>$items,'conflicts'=>$conflicts];
    }
}
