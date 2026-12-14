<?php
declare(strict_types=1);
namespace Celebritte\Event;

/** Pure, deterministic planning ledger candidate; not a mail delivery or authorization. */
final class RememberOccurrence
{
    public const WINDOW_SECONDS=900;

    /** Database DATETIME(6) text, with an exact UTC round trip. */
    public static function clock(string $value):\DateTimeImmutable
    {
        if (!preg_match('/\A[0-9]{4}-[0-9]{2}-[0-9]{2} [0-9]{2}:[0-9]{2}:[0-9]{2}\.[0-9]{6}\z/D',$value)) throw new \InvalidArgumentException('Invalid database timestamp');
        $t=\DateTimeImmutable::createFromFormat('!Y-m-d H:i:s.u',$value,new \DateTimeZone('UTC'));
        if ($t===false||$t->format('Y-m-d H:i:s.u')!==$value||$value<'2000-01-01 00:00:00.000000'||$value>='2101-01-01 00:00:00.000000') throw new \InvalidArgumentException('Invalid database timestamp');
        return $t;
    }

    /** One lifetime identity per rule ordinal, irrespective of edits or recipient changes. */
    public static function id(string $workspace,string $event,string $rule,int $ordinal):string
    {
        foreach ([$workspace,$event,$rule] as $v) OwnerEvents::id($v);
        if ($ordinal<0||$ordinal>=RememberPlanner::MAX_OCCURRENCES) throw new \InvalidArgumentException('Invalid occurrence ordinal');
        return substr(hash('sha256',"celebritte-remember-occurrence-v1\0".$workspace.$event.$rule.pack('N',$ordinal)),0,32);
    }

    /** Only due planned instants after explicit opt-in and not before the current rule revision. */
    public static function due(string $workspace,string $event,string $rule,int $version,array $fields,?string $anchor,string $created,string $enabled,string $now):?array
    {
        foreach ([$workspace,$event,$rule] as $v) OwnerEvents::id($v);
        if ($version<1||$version>=RememberRule::MAX_VERSION) throw new \InvalidArgumentException('Invalid active rule version');
        self::clock($created);self::clock($enabled);$clock=self::clock($now);
        if ($created>$now||$enabled>$now) throw new \InvalidArgumentException('Future revision or consent');
        $lower=$clock->modify('-'.self::WINDOW_SECONDS.' seconds')->format('Y-m-d H:i:s.u');
        $rows=RememberRule::occurrences($fields,$anchor);
        if ($rows===null) return null;
        $out=[];
        foreach ($rows as $row) {
            if ($row['status']!=='planned') continue;
            $planned=str_replace(['T','Z'],[' ','.000000'],$row['utc']);
            self::clock($planned);
            if ($planned<=$lower||$planned>$now||$planned<$created||$planned<=$enabled) continue;
            $out[]=['id'=>self::id($workspace,$event,$rule,$row['ordinal']),'ordinal'=>$row['ordinal'],'plannedAt'=>$planned];
        }
        return $out;
    }
}
