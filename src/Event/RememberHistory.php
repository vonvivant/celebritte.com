<?php
declare(strict_types=1);
namespace Celebritte\Event;

/** Owner-only recent history. Never exposes email addresses, queue keys, payloads or lease tokens. */
final class RememberHistory
{
    public const LIMIT=100;
    public static function project(string $workspace,string $event,string $owner,array $rows):array
    {
        foreach ([$workspace,$event,$owner] as $id) OwnerEvents::id($id);
        if (!array_is_list($rows)||count($rows)>self::LIMIT+1) throw new \InvalidArgumentException('Invalid history budget');
        $seen=[];$items=[];$previous=null;
        foreach ($rows as $row) {
            if (!is_array($row)||($row['workspaceId']??null)!==$workspace||($row['eventId']??null)!==$event||($row['recipientId']??null)!==$owner) throw new \InvalidArgumentException('History scope mismatch');
            $id=$row['occurrenceId']??'';$rule=$row['ruleId']??'';OwnerEvents::id($id);OwnerEvents::id($rule);
            $ordinal=self::integer($row['ordinal']??null,365);$version=self::integer($row['ruleVersion']??null,999);
            if ($version===0||isset($seen[$id])||!hash_equals(RememberOccurrence::id($workspace,$event,$rule,$ordinal),$id)) throw new \InvalidArgumentException('Invalid history identity');
            $seen[$id]=true;
            $time=RememberOccurrence::clock($row['plannedAt']??'');
            $sort=[$row['plannedAt'],$id];
            if ($previous!==null&&(strcmp($sort[0],$previous[0])>0||($sort[0]===$previous[0]&&strcmp($sort[1],$previous[1])>=0))) throw new \InvalidArgumentException('Invalid history ordering');
            $previous=$sort;
            $f=RememberRule::decode($row['ruleJson']??'');
            if (!array_key_exists('deliveryState',$row)||!array_key_exists('attempts',$row)) throw new \InvalidArgumentException('Incomplete delivery state');
            $state=$row['deliveryState'];
            if ($state===null) {
                if ($row['attempts']!==null) throw new \InvalidArgumentException('Unqueued occurrence with attempts');
                $state='MATERIALIZED';$attempts=0;
            } else {
                $attempts=self::integer($row['attempts'],6);
                if (!in_array($state,['PENDING','LEASED','SENT','FAILED','AMBIGUOUS','SUPPRESSED'],true)
                    ||($state==='PENDING'&&$attempts>=6)||($attempts===0&&in_array($state,['LEASED','SENT','FAILED','AMBIGUOUS'],true))) throw new \InvalidArgumentException('Invalid delivery state');
            }
            if (count($items)<self::LIMIT) $items[]=['label'=>$f['label'],'plannedAt'=>$time->format('Y-m-d\TH:i:s\Z'),'ordinal'=>$ordinal,'ruleVersion'=>(string)$version,'state'=>$state==='SENT'?'SMTP_ACCEPTED':$state,'attempts'=>$attempts];
        }
        return ['items'=>$items,'hasMore'=>count($rows)>self::LIMIT];
    }
    private static function integer(mixed $v,int $max):int
    {
        if ((!is_int($v)&&!is_string($v))||!preg_match('/\A(?:0|[1-9][0-9]{0,3})\z/D',(string)$v)||(int)$v>$max) throw new \InvalidArgumentException('Invalid history integer');
        return (int)$v;
    }
}
