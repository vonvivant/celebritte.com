<?php
declare(strict_types=1);
namespace Celebritte\Event;

/** Pure inbox projection for one already authorized event; no persistence or delivery. */
final class GuestInbox
{
    private const MAX_ROWS = 1000;

    /** Keep plain text, including line breaks; escape at the eventual rendering boundary. */
    private static function body(mixed $value): string
    {
        if (!is_string($value) || strlen($value)>4000 || trim($value)==='' || preg_match('//u',$value)!==1
            || preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/',$value)) {
            throw new \InvalidArgumentException('Invalid message body');
        }
        return $value;
    }

    /** Only approved, unarchived wishes appear when the host explicitly enables sharing. */
    public static function inspect(array $rows, bool $guestView=false, bool $shareWishes=false): array
    {
        if (count($rows)>self::MAX_ROWS) throw new \InvalidArgumentException('Inbox limit exceeded');
        $seen=[]; $items=[]; $unread=0;
        foreach ($rows as $row) {
            if (!is_array($row) || !is_string($row['id']??null)
                || !preg_match('/\A[A-Za-z0-9_-]{1,128}\z/D',$row['id'])
                || !in_array($row['kind']??null,['message','wish'],true)
                || !in_array($row['moderation']??null,['pending','approved','rejected'],true)
                || !is_bool($row['read']??null) || !is_bool($row['archived']??null)
                || !is_int($row['createdAt']??null) || $row['createdAt']<0 || $row['createdAt']>253402300799) {
                throw new \InvalidArgumentException('Invalid inbox row');
            }
            $id=$row['id']; $key='id:'.$id;
            if (isset($seen[$key])) throw new \InvalidArgumentException('Duplicate inbox row');
            $seen[$key]=true;
            $body=self::body($row['body']??null);
            if ($guestView) {
                if (!$shareWishes || $row['kind']!=='wish' || $row['moderation']!=='approved' || $row['archived']) continue;
                // No sender, internal ID, read state or moderation metadata in the guest view.
                $items[]=['body'=>$body,'createdAt'=>$row['createdAt']];
            } else {
                $items[]=['id'=>$id,'kind'=>$row['kind'],'body'=>$body,'moderation'=>$row['moderation'],
                    'read'=>$row['read'],'archived'=>$row['archived'],'createdAt'=>$row['createdAt']];
                if (!$row['read'] && !$row['archived']) ++$unread;
            }
        }
        usort($items,static fn($a,$b)=>$b['createdAt']<=>$a['createdAt']);
        return $guestView?['items'=>$items]:['items'=>$items,'unread'=>$unread];
    }
}
