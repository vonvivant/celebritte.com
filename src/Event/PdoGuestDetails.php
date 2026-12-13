<?php
declare(strict_types=1);
namespace Celebritte\Event;

use Celebritte\Billing\PriceQuote;
use Celebritte\Publication\{PdoPublicationSnapshot,PdoGuestAccess,Policy,Visibility};
use Celebritte\Sharing\GuestAgendaCalendar;

require_once __DIR__.'/../Sharing/GuestAgendaCalendar.php';

interface GuestDetailsBackend
{
    public function read(string $workspace,string $event,#[\SensitiveParameter] ?string $session): ?array;
}

interface GuestAgendaBackend
{
    public function calendar(string $workspace,string $event,#[\SensitiveParameter] ?string $session):?string;
}

/** Current guest-visible schedule and wishlist; never query private rows or return internal IDs. */
final class PdoGuestDetails implements GuestDetailsBackend,GuestAgendaBackend
{
    private readonly PdoPublicationSnapshot $publication;
    private readonly PdoGuestAccess $guests;
    public function __construct(private readonly \PDO $pdo,string $merchant,string $environment)
    {
        $this->publication=new PdoPublicationSnapshot($pdo,$merchant,$environment);
        $this->guests=new PdoGuestAccess($pdo,$merchant,$environment);
    }

    public function read(string $workspace,string $event,#[\SensitiveParameter] ?string $session): ?array
    {
        return $this->authorized($workspace,$event,$session,function(array $scope):array {
            $schedule=$this->schedule($scope);
            $wishlist=$this->rows("SELECT LOWER(HEX(id)) AS id,title,description,quantity,priority,status,visibility,link FROM organizer_wishlist WHERE workspace_id=? AND event_id=? AND visibility='guests' ORDER BY id LIMIT 501",$scope);
            foreach ($wishlist as &$row) {
                foreach (['quantity','priority'] as $key) {
                    if ((!is_int($row[$key]??null)&&!is_string($row[$key]??null)) || !preg_match('/\A[1-9][0-9]{0,4}\z/D',(string)$row[$key])) throw new \RuntimeException('Invalid wishlist number');
                    $row[$key]=(int)$row[$key];
                }
            } unset($row);
            return self::project($schedule,$wishlist);
        });
    }

    public function calendar(string $workspace,string $event,#[\SensitiveParameter] ?string $session):?string
    {
        return $this->authorized($workspace,$event,$session,fn(array $scope,int $now):?string=>GuestAgendaCalendar::render($workspace,$event,$this->schedule($scope),$now));
    }

    /** One authorization/snapshot boundary for both representations. */
    private function authorized(string $workspace,string $event,#[\SensitiveParameter] ?string $session,callable $read):array|string|null
    {
        PriceQuote::identifier($workspace);PriceQuote::identifier($event);
        if ($this->pdo->inTransaction()) throw new \LogicException('Independent guest details transaction required');
        try {
            if ((int)$this->pdo->query('SELECT @@autocommit')->fetchColumn()!==1
                || $this->pdo->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ, READ ONLY')===false
                || !$this->pdo->beginTransaction()) throw new \RuntimeException('Guest details unavailable');
            $s=$this->publication->withinTransaction($workspace,$event);
            if ($s===null || !Policy::isLive($s['event'])) return $this->finish(null);
            $grant=$session!==null && $s['event']->visibility!==Visibility::Public?$this->guests->resolve($workspace,$event,$session,$s):null;
            if (!Policy::guestMayRead($s['event'],new \DateTimeImmutable('@'.$s['asOf']),$grant)) return $this->finish(null);
            $value=$read([hex2bin($workspace),hex2bin($event)],$s['asOf']);
            if ($value!==null&&!$this->publication->stillReadable($s,$grant)) return $this->finish(null);
            return $this->finish($value);
        } catch (\Throwable) {
            try {if ($this->pdo->inTransaction()) $this->pdo->rollBack();} catch (\Throwable) {}
            throw new \RuntimeException('Guest details unavailable');
        }
    }

    /** Explicit allowlist: no version, ID, actor, priority, private rows or conflict metadata. */
    public static function project(array $schedule,array $wishlist): array
    {
        $agenda=EventSchedule::inspect($schedule,true)['items'];
        $gifts=Wishlist::inspect($wishlist,true);
        return [
            'schedule'=>array_map(static fn(array $r)=>['title'=>$r['title'],'start'=>$r['start'],'end'=>$r['end']],$agenda),
            'wishlist'=>array_map(static fn(array $r)=>['title'=>$r['title'],'description'=>$r['description'],'quantity'=>$r['quantity'],'status'=>$r['status'],'link'=>$r['link']],$gifts),
        ];
    }
    private function schedule(array $scope):array
    {
        return $this->rows("SELECT LOWER(HEX(id)) AS id,title,DATE_FORMAT(starts_at,'%Y-%m-%dT%H:%i:%sZ') AS `start`,DATE_FORMAT(ends_at,'%Y-%m-%dT%H:%i:%sZ') AS `end`,visibility FROM organizer_schedule WHERE workspace_id=? AND event_id=? AND visibility='guests' ORDER BY id LIMIT 501",$scope);
    }
    private function rows(string $sql,#[\SensitiveParameter] array $scope): array
    {
        $s=$this->pdo->prepare($sql);
        if (!$s->execute($scope)) throw new \RuntimeException('Guest details query unavailable');
        $rows=$s->fetchAll(\PDO::FETCH_ASSOC);
        if (count($rows)>500) throw new \RuntimeException('Guest details limit exceeded');
        return $rows;
    }
    private function finish(array|string|null $value):array|string|null
    { if (!$this->pdo->commit()) throw new \RuntimeException('Commit unconfirmed');return $value; }
}
