<?php
declare(strict_types=1);
namespace Celebritte\Event;

/** Pure outbox intent; authorization, transaction, lease and delivery belong to the caller. */
final class NotificationIntent
{
    private const KINDS = ['rsvp.confirmed','rsvp.changed','message.received','wish.received','remember.due'];

    private static function id(string $value): string
    {
        if (!preg_match('/\A[A-Za-z0-9_-]{1,128}\z/D',$value)) {
            throw new \InvalidArgumentException('Invalid notification identifier');
        }
        return $value;
    }

    /** All IDs must come from trusted, authorized server state, not from a guest request. */
    public static function build(string $workspaceId,string $eventId,string $occurrenceId,string $recipientId,string $kind,string $locale): array
    {
        if (!in_array($kind,self::KINDS,true) || !in_array($locale,['es','en','pt'],true)) {
            throw new \InvalidArgumentException('Invalid notification type or locale');
        }
        $scope=[self::id($workspaceId),self::id($eventId),self::id($occurrenceId),self::id($recipientId),$kind];
        // Stable key for the durable unique constraint; locale changes must not create a second intent.
        $key=hash('sha256',implode(':',['organizer-v1',...$scope]));
        return ['key'=>$key,'workspaceId'=>$scope[0],'eventId'=>$scope[1],
            'occurrenceId'=>$scope[2],'recipientId'=>$scope[3],'kind'=>$kind,'locale'=>$locale];
    }
}
