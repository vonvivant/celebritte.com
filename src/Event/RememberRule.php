<?php
declare(strict_types=1);
namespace Celebritte\Event;

/** A private planning rule, never a delivery instruction. Fixed string fields simplify the form contract. */
final class RememberRule
{
    public const LIMIT=100;
    public const MAX_VERSION=1000;
    public const MAX_BYTES=2048;
    public const FIELDS=['label'=>160,'mode'=>8,'zone'=>80,'fold'=>7,'quietStart'=>5,'quietEnd'=>5,'local'=>19,'frequency'=>7,'interval'=>3,'count'=>3,'anchorId'=>32,'offset'=>5,'unit'=>5];

    public static function values(array $fields):array
    {return self::validate($fields,false);}

    private static function validate(array $fields,bool $repair):array
    {
        if (count($fields)!==count(self::FIELDS)||array_diff_key(self::FIELDS,$fields)) throw new \InvalidArgumentException('Invalid reminder rule fields');
        $out=[];
        foreach (self::FIELDS as $key=>$limit) {
            $v=$fields[$key];
            if (!is_string($v)||strlen($v)>$limit||preg_match('//u',$v)!==1||preg_match('/[\p{Cc}\p{Cf}\p{Zl}\p{Zp}]/u',$v)) throw new \InvalidArgumentException('Invalid reminder rule value');
            $out[$key]=$v;
        }
        if (!preg_match('/[^\p{Z}\s]/u',$out['label'])) throw new \InvalidArgumentException('Missing rule label');
        $quiet=self::quiet($out);
        if ($out['mode']==='absolute') {
            foreach (['anchorId','offset','unit'] as $key) if ($out[$key]!=='') throw new \InvalidArgumentException('Unexpected relative fields');
            foreach (['interval','count'] as $key) if (!preg_match('/\A[1-9][0-9]{0,2}\z/D',$out[$key])) throw new \InvalidArgumentException('Invalid occurrence count');
            // The repair path validates the whole former recurrence without returning its instants.
            if ($repair) RememberPlanner::legacyUtcBoundary($out['local'],$out['zone'],$out['frequency'],(int)$out['interval'],(int)$out['count'],$out['fold'],$quiet);
            else RememberPlanner::recurring($out['local'],$out['zone'],$out['frequency'],(int)$out['interval'],(int)$out['count'],$out['fold'],$quiet);
        } elseif ($out['mode']==='relative') {
            foreach (['local','frequency','interval','count'] as $key) if ($out[$key]!=='') throw new \InvalidArgumentException('Unexpected absolute fields');
            if (($out['anchorId']!=='event'&&!preg_match('/\A[0-9a-f]{32}\z/D',$out['anchorId']))||!preg_match('/\A(?:0|-?[1-9][0-9]{0,3})\z/D',$out['offset'])) throw new \InvalidArgumentException('Invalid relative anchor or offset');
            // Validate the independent options against a fixed civil-range instant, never persist this as the anchor.
            RememberPlanner::relative('2050-06-15T12:00:00Z',$out['zone'],(int)$out['offset'],$out['unit'],$out['fold'],$quiet);
        } else throw new \InvalidArgumentException('Invalid rule mode');
        return $out;
    }

    public static function encode(array $fields):string
    {
        return self::canonical(self::values($fields));
    }
    private static function canonical(array $fields):string
    {
        $json=json_encode($fields,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
        if (strlen($json)>self::MAX_BYTES) throw new \InvalidArgumentException('Rule exceeds byte budget');
        return $json;
    }
    public static function decode(string $json):array
    {return self::decodeChecked($json,false);}

    /** Owner repair and blocked-rule detection only; never use to authorize an occurrence. */
    public static function decodeForRepair(string $json):array
    {return self::decodeChecked($json,true);}

    private static function decodeChecked(string $json,bool $repair):array
    {
        if (strlen($json)>self::MAX_BYTES) throw new \InvalidArgumentException('Rule exceeds byte budget');
        $v=json_decode($json,true,8,JSON_THROW_ON_ERROR);
        if (!is_array($v)||self::canonical(self::validate($v,$repair))!==$json) throw new \InvalidArgumentException('Noncanonical stored rule');
        return $v;
    }

    /** Recalculate against the current authorized anchor, not a cached timestamp. Null means unavailable anchor. */
    public static function occurrences(array $fields,?string $anchor=null):?array
    {
        $f=self::values($fields);$quiet=self::quiet($f);
        if ($f['mode']==='absolute') return RememberPlanner::recurring($f['local'],$f['zone'],$f['frequency'],(int)$f['interval'],(int)$f['count'],$f['fold'],$quiet);
        if ($anchor===null) return null;
        return [RememberPlanner::relative($anchor,$f['zone'],(int)$f['offset'],$f['unit'],$f['fold'],$quiet)];
    }
    private static function quiet(array $f):?array
    {return $f['quietStart']===''&&$f['quietEnd']===''?null:['start'=>$f['quietStart'],'end'=>$f['quietEnd']];}

    /** Owner projection, capped and validated; archived rows are not exposed. */
    public static function projection(array $rows):array
    {
        if (!array_is_list($rows)||count($rows)>self::LIMIT) throw new \InvalidArgumentException('Invalid rule list');
        $seen=[];$out=[];
        foreach ($rows as $row) {
            if (!is_array($row)||count($row)!==3||!is_string($row['id']??null)||!preg_match('/\A[0-9a-f]{32}\z/D',$row['id'])||isset($seen[$row['id']])||!is_string($row['version']??null)||!preg_match('/\A[1-9][0-9]{0,3}\z/D',$row['version'])||(int)$row['version']>self::MAX_VERSION||!is_array($row['fields']??null)) throw new \InvalidArgumentException('Invalid rule projection');
            $seen[$row['id']]=true;
            $out[]=['id'=>$row['id'],'version'=>$row['version'],'fields'=>self::validate($row['fields'],true)];
        }
        return $out;
    }
}
