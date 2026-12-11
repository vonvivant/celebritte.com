<?php
declare(strict_types=1);
namespace Celebritte\Event;

/** Pure wishlist projection; the caller must authorize and scope every event row. */
final class Wishlist
{
    private const MAX_ITEMS = 500;
    private const MAX_QUANTITY = 10000;

    /** Validate bounded UTF-8 plain text; the renderer must still escape it for its context. */
    private static function plain(mixed $value, int $max, bool $required): string
    {
        if (!is_string($value) || strlen($value)>$max || preg_match('//u',$value)!==1
            || preg_match('/[\x00-\x1F\x7F]/',$value) || ($required && trim($value)==='')) {
            throw new \InvalidArgumentException('Invalid wishlist text');
        }
        return $value;
    }

    /** No external URL is fetched. Only HTTPS links without credentials are projected. */
    private static function link(mixed $value): ?string
    {
        if ($value===null) return null;
        if (!is_string($value) || strlen($value)>2048 || preg_match('/[\x00-\x20\x7F\\\\]/',$value)
            || filter_var($value,FILTER_VALIDATE_URL)===false) {
            throw new \InvalidArgumentException('Invalid wishlist link');
        }
        $parts=parse_url($value);
        if ($parts===false || strtolower($parts['scheme']??'')!=='https' || empty($parts['host'])
            || isset($parts['user']) || isset($parts['pass'])) {
            throw new \InvalidArgumentException('Invalid wishlist link');
        }
        return $value;
    }

    /** Private by default; guest projections exclude internal reservation and actor metadata. */
    public static function inspect(array $rows, bool $guestView=false): array
    {
        if (count($rows)>self::MAX_ITEMS) throw new \InvalidArgumentException('Wishlist limit exceeded');
        $seen=[]; $items=[];
        foreach ($rows as $row) {
            if (!is_array($row) || !is_string($row['id']??null)
                || !preg_match('/\A[A-Za-z0-9_-]{1,128}\z/D',$row['id'])
                || !is_int($row['quantity']??null) || $row['quantity']<1 || $row['quantity']>self::MAX_QUANTITY
                || !is_int($row['priority']??null) || $row['priority']<1 || $row['priority']>5
                || !in_array($row['status']??null,['desired','reserved','received'],true)) {
                throw new \InvalidArgumentException('Invalid wishlist row');
            }
            $id=$row['id']; $key='id:'.$id;
            $visibility=array_key_exists('visibility',$row)?$row['visibility']:'private';
            if (isset($seen[$key]) || !in_array($visibility,['private','guests'],true)) {
                throw new \InvalidArgumentException('Inconsistent wishlist row');
            }
            $seen[$key]=true;
            $title=self::plain($row['title']??null,400,true);
            $description=self::plain($row['description']??'',2000,false);
            $link=self::link($row['link']??null);
            if ($guestView && $visibility!=='guests') continue;
            $items[]=['id'=>$id,'title'=>$title,'description'=>$description,'quantity'=>$row['quantity'],
                'priority'=>$row['priority'],'status'=>$row['status'],'visibility'=>$visibility,'link'=>$link];
        }
        usort($items,static fn($a,$b)=>($b['priority']<=>$a['priority']) ?: strcmp($a['id'],$b['id']));
        return $items;
    }
}
