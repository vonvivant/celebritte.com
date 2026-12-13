<?php
declare(strict_types=1);
namespace Celebritte\Event;

/** Owner-only export of an authorized wishlist projection; no URLs or reservation identities. */
final class OrganizerWishlistCsv
{
    public const MAX_BYTES=3145728;

    public static function render(#[\SensitiveParameter] array $rows): string
    {
        if (!array_is_list($rows)) throw new \InvalidArgumentException('Invalid wishlist export snapshot');
        $items=Wishlist::inspect($rows);
        $body="wishlist_id,title,description,quantity,priority,status,visibility\r\n";
        foreach ($items as $item) {
            if (preg_match('/\A[0-9a-f]{32}\z/D',$item['id'])!==1) throw new \InvalidArgumentException('Invalid wishlist identifier');
            $body.=implode(',', ['id:'.$item['id'],self::text($item['title']),self::text($item['description']),$item['quantity'],$item['priority'],$item['status'],$item['visibility']])."\r\n";
        }
        if (strlen($body)>self::MAX_BYTES) throw new \RuntimeException('Wishlist export exceeds budget');
        return $body;
    }

    /** A visible fixed prefix prevents formula evaluation even if whitespace or Unicode precedes a formula. */
    private static function text(string $value): string
    {
        return '"text:'.str_replace('"','""',$value).'"';
    }
}
