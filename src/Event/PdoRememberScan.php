<?php
declare(strict_types=1);
namespace Celebritte\Event;

use Celebritte\Billing\PaymentReconciliation;

/** Persistent, bounded keyset sweep. Advisory lock is scoped to the single MariaDB server. */
final class PdoRememberScan
{
    private readonly string $lock;
    public const MAX_EVENTS=20;
    public function __construct(private readonly \PDO $pdo,private readonly string $merchant,private readonly string $environment)
    {
        PaymentReconciliation::opaque($merchant);
        if (!in_array($environment,['sandbox','production'],true)||$pdo->getAttribute(\PDO::ATTR_DRIVER_NAME)!=='mysql'||$pdo->getAttribute(\PDO::ATTR_ERRMODE)!==\PDO::ERRMODE_EXCEPTION||$pdo->getAttribute(\PDO::ATTR_EMULATE_PREPARES)||$pdo->getAttribute(\PDO::ATTR_PERSISTENT)) throw new \InvalidArgumentException('Invalid dedicated scheduler connection');
        $this->lock='celebr-remember-'.substr(hash('sha256',$merchant."\0".$environment),0,40);
    }

    /** Processor receives one scoped event at a time, without a DB transaction. False stops after the confirmed event. */
    public function run(callable $process,int $limit=10,int $seconds=30):array
    {
        if ($limit<1||$limit>self::MAX_EVENTS||$seconds<1||$seconds>60||$this->pdo->inTransaction()||(int)$this->pdo->query('SELECT @@autocommit')->fetchColumn()!==1) throw new \InvalidArgumentException('Invalid independent sweep');
        $scope=[$this->merchant,$this->environment];
        $held=$this->stmt('SELECT GET_LOCK(?,0)',[$this->lock])->fetchColumn();
        if ($held!==1&&$held!=='1') throw new \RuntimeException('Remember sweep already running or lock unavailable');
        $result=['visited'=>0,'wrapped'=>false,'paused'=>false];
        $deadline=hrtime(true)+$seconds*1000000000;
        try {
            $row=$this->stmt('SELECT LOWER(HEX(last_workspace_id)) AS workspaceId,LOWER(HEX(last_event_id)) AS eventId,version FROM organizer_remember_scan WHERE merchant=? AND environment=?',$scope)->fetch(\PDO::FETCH_ASSOC);
            if ($row===false) {
                $insert=$this->stmt('INSERT INTO organizer_remember_scan (merchant,environment,last_workspace_id,last_event_id,version,updated_at) VALUES (?,?,NULL,NULL,1,UTC_TIMESTAMP(6))',$scope);
                if ($insert->rowCount()!==1) throw new \RuntimeException('Scan initialization not confirmed');
                $row=['workspaceId'=>null,'eventId'=>null,'version'=>'1'];
            }
            $v=OwnerEvents::version($row['version']??null);
            $cursor=[$row['workspaceId'],$row['eventId']];
            if (($cursor[0]===null)!==($cursor[1]===null)) throw new \RuntimeException('Invalid sweep cursor');
            $params=$scope;
            $where='';
            if ($cursor[0]!==null) {
                [$w,$e]=array_map(OwnerEvents::id(...),$cursor);
                $where=' AND (c.workspace_id>? OR (c.workspace_id=? AND c.event_id>?))';array_push($params,$w,$w,$e);
            }
            // Include cancelled/archived events with outstanding queue work for recovery, not fresh materialization.
            $sql="SELECT LOWER(HEX(c.workspace_id)) AS workspaceId,LOWER(HEX(c.event_id)) AS eventId,CASE WHEN c.enabled=1 AND e.lifecycle='PUBLISHED' THEN 1 ELSE 0 END AS plan FROM organizer_remember_consent c JOIN events e ON e.workspace_id=c.workspace_id AND e.id=c.event_id WHERE ((c.enabled=1 AND e.lifecycle='PUBLISHED') OR EXISTS (SELECT 1 FROM organizer_remember_occurrences o JOIN organizer_remember_delivery d ON d.occurrence_id=o.occurrence_id WHERE o.workspace_id=c.workspace_id AND o.event_id=c.event_id AND d.merchant=? AND d.environment=? AND d.state IN ('PENDING','LEASED')))$where ORDER BY c.workspace_id,c.event_id LIMIT ".($limit+1);
            $rows=$this->stmt($sql,$params)->fetchAll(\PDO::FETCH_ASSOC);
            if (count($rows)>$limit+1) throw new \RuntimeException('Sweep budget exceeded');
            $previous=$cursor;
            foreach ($rows as $r) {
                if (count($r)!==3||!is_string($r['workspaceId']??null)||!is_string($r['eventId']??null)||!in_array($r['plan']??null,[0,1,'0','1'],true)) throw new \RuntimeException('Invalid scan row');
                OwnerEvents::id($r['workspaceId']);OwnerEvents::id($r['eventId']);
                $next=[$r['workspaceId'],$r['eventId']];
                if ($previous[0]!==null&&(strcmp($next[0],$previous[0])<0||($next[0]===$previous[0]&&strcmp($next[1],$previous[1])<=0))) throw new \RuntimeException('Invalid scan ordering');
                $previous=$next;
            }
            foreach (array_slice($rows,0,$limit) as $r) {
                if (hrtime(true)>=$deadline) {$result['paused']=true;break;}
                if ($v>=OwnerEvents::MAX_VERSION) throw new \RuntimeException('Scan version exhausted');
                $continue=$process($r['workspaceId'],$r['eventId'],(int)$r['plan']===1);
                if (!is_bool($continue)||$this->pdo->inTransaction()) throw new \RuntimeException('Unconfirmed event processing');
                $this->advance($scope,$v,OwnerEvents::id($r['workspaceId']),OwnerEvents::id($r['eventId']));++$v;++$result['visited'];
                if (!$continue) {$result['paused']=true;break;}
            }
            if (!$result['paused']&&count($rows)<=$limit) {
                if ($v>=OwnerEvents::MAX_VERSION) throw new \RuntimeException('Scan version exhausted');
                $this->advance($scope,$v,null,null);$result['wrapped']=true;
            }
            return $result;
        } finally {
            // Do not hide an uncertain worker or cursor result behind a successful unlock.
            $released=$this->stmt('SELECT RELEASE_LOCK(?)',[$this->lock])->fetchColumn();
            if ($released!==1&&$released!=='1') throw new \RuntimeException('Remember sweep lock release not confirmed');
        }
    }

    private function advance(array $scope,int $v,?string $w,?string $e):void
    {
        $s=$this->stmt('UPDATE organizer_remember_scan SET last_workspace_id=?,last_event_id=?,version=version+1,updated_at=UTC_TIMESTAMP(6) WHERE merchant=? AND environment=? AND version=?',[$w,$e,...$scope,$v]);
        if ($s->rowCount()!==1) throw new \RuntimeException('Sweep cursor not confirmed');
    }
    private function stmt(string $sql,array $params):\PDOStatement
    {$s=$this->pdo->prepare($sql);if (!$s->execute($params)) throw new \RuntimeException('Scan statement failed');return $s;}
}
