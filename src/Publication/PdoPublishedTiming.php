<?php
declare(strict_types=1);
namespace Celebritte\Publication;

use Celebritte\Event\{EventTiming,PdoEventTiming};
use Celebritte\Billing\PriceQuote;

interface OwnerPublishedTimingBackend
{
    public function view(#[\SensitiveParameter] string $digest,string $workspace,string $event):?array;
    public function set(#[\SensitiveParameter] string $digest,string $workspace,string $event,int $policyVersion,?string $revision,int $shareVersion,?int $timingVersion):array;
}

/** Draft 027. Explicit calendar selection, independent of private timing edits; never infer dates from free text. */
final class PdoPublishedTiming implements OwnerPublishedTimingBackend
{
    public const MAX_VERSION=2147483647;
    private readonly PdoPublicationSnapshot $publication;
    private readonly PdoEventTiming $timing;
    public function __construct(private readonly \PDO $pdo,string $merchant,string $environment)
    {
        $this->publication=new PdoPublicationSnapshot($pdo,$merchant,$environment);
        $this->timing=new PdoEventTiming($pdo);
    }

    /** A caller-owned, already authorized publication snapshot. Only the explicitly selected immutable timing is read. */
    public function readWithin(string $workspace,string $event,array $snapshot):?array
    {
        $scope=self::scope($workspace,$event);
        if (!$this->pdo->inTransaction()) throw new \LogicException('Authorized publication snapshot required');
        if ($snapshot['event']->id!==$event||!Policy::isLive($snapshot['event'])) return null;
        $revision=$snapshot['revisionId'];PriceQuote::identifier($revision);
        $row=$this->q("SELECT s.version,s.changed_at,t.version AS timing_version,DATE_FORMAT(t.starts_at,'%Y-%m-%dT%H:%i:%sZ') AS `start`,DATE_FORMAT(t.ends_at,'%Y-%m-%dT%H:%i:%sZ') AS `end`,t.time_zone AS zone FROM event_published_timing s JOIN organizer_event_timing_revisions t ON t.workspace_id=s.workspace_id AND t.event_id=s.event_id AND t.version=s.timing_version WHERE s.workspace_id=? AND s.event_id=? AND s.policy_version=? AND s.revision_id=?",[...$scope,$snapshot['event']->policyVersion,hex2bin($revision)])->fetch(\PDO::FETCH_ASSOC);
        if ($row===false) return null;
        $sequence=self::number($row['version'],self::MAX_VERSION);$stamp=self::number($row['changed_at'],253402300799);
        $timingVersion=self::number($row['timing_version'],EventTiming::MAX_VERSION);
        $fields=EventTiming::projection(['start'=>$row['start'],'end'=>$row['end'],'zone'=>$row['zone']],$timingVersion)['fields'];
        if ($fields===null||$stamp>$snapshot['asOf']) throw new \RuntimeException('Invalid published timing');
        return $fields+['sequence'=>$sequence,'updatedAt'=>$stamp];
    }

    public function view(#[\SensitiveParameter] string $digest,string $workspace,string $event):?array
    {
        $scope=self::scope($workspace,$event);self::digest($digest);
        return $this->transaction(function()use($digest,$workspace,$event,$scope):?array{
            if (!$this->owner($digest,$scope)) return null;
            $s=$this->publication->withinTransaction($workspace,$event);if ($s===null) return null;
            $selected=$this->selection($scope);$current=$this->timing->snapshot($workspace,$event);
            $shared=$this->readWithin($workspace,$event,$s);
            if (!$this->owner($digest,$scope)) return null;
            $now=$this->publication->clock();if ($now<$s['asOf']) throw new \RuntimeException('Publication clock moved backwards');
            $live=Policy::isLive($s['event'])&&$s['activeUntil']>$now;
            if (!$live) $shared=null;
            return ['shareVersion'=>(string)($selected['version']??0),'policyVersion'=>(string)$s['event']->policyVersion,'revisionId'=>$s['revisionId'],
                'current'=>$current,'shared'=>$shared===null?null:array_intersect_key($shared,array_flip(['start','end','zone'])),
                'status'=>$shared!==null?'ACTIVE':($selected===null?'NONE':($selected['revisionId']===null?'WITHDRAWN':'STALE')),
                'canShare'=>$live&&$current['fields']!==null&&($selected['version']??0)<self::MAX_VERSION-1];
        });
    }

    /** CAS of both publication and timing selection. Changing private timing later does not silently change the shared date. */
    public function set(#[\SensitiveParameter] string $digest,string $workspace,string $event,int $policyVersion,?string $revision,int $shareVersion,?int $timingVersion):array
    {
        $scope=self::scope($workspace,$event);self::digest($digest);Policy::validateVersion($policyVersion);
        if ($revision!==null) PriceQuote::identifier($revision);
        if ($shareVersion<0||$shareVersion>self::MAX_VERSION||($timingVersion!==null&&($timingVersion<1||$timingVersion>EventTiming::MAX_VERSION||$revision===null))) throw new \InvalidArgumentException('Invalid timing selection');
        return $this->transaction(function()use($digest,$workspace,$event,$scope,$policyVersion,$revision,$shareVersion,$timingVersion):array{
            if (!$this->owner($digest,$scope)) return ['result'=>'DENIED'];
            $s=$this->publication->withinTransaction($workspace,$event);if ($s===null) return ['result'=>'DENIED'];
            if ($s['event']->policyVersion!==$policyVersion||$s['revisionId']!==$revision) return ['result'=>'CONFLICT'];
            $selected=$this->selection($scope);
            if (($selected['version']??0)!==$shareVersion) return ['result'=>'CONFLICT'];
            if ($timingVersion===null&&($selected===null||$selected['revisionId']===null)) return ['result'=>'UNCHANGED'];
            if ($timingVersion!==null) {
                if (!Policy::isLive($s['event'])) return ['result'=>'RIGHT_REQUIRED'];
                $current=$this->timing->snapshot($workspace,$event);
                if ($current['version']!==(string)$timingVersion||$current['fields']===null) return ['result'=>'CONFLICT'];
            }
            if (!$this->owner($digest,$scope)) return ['result'=>'DENIED'];
            $now=$this->publication->clock();if ($now<$s['asOf']) throw new \RuntimeException('Publication clock moved backwards');
            if ($timingVersion!==null&&$s['activeUntil']<=$now) return ['result'=>'RIGHT_REQUIRED'];
            if ($timingVersion!==null&&$selected!==null&&$selected['policyVersion']===$policyVersion&&$selected['revisionId']===$revision&&$selected['timingVersion']===$timingVersion) return ['result'=>'UNCHANGED'];
            // Reserve the ceiling for a final withdrawal. Never reuse a sequence for a new opt-in.
            if ($timingVersion!==null&&$shareVersion>=self::MAX_VERSION-1) return ['result'=>'LIMIT'];
            $next=min(self::MAX_VERSION,$shareVersion+1);
            $values=$timingVersion===null?[null,null,null]:[$policyVersion,hex2bin($revision),$timingVersion];
            if ($selected===null) $this->one('INSERT INTO event_published_timing (workspace_id,event_id,version,policy_version,revision_id,timing_version,changed_at) VALUES (?,?,?,?,?,?,?)',[...$scope,$next,...$values,$now]);
            else $this->one('UPDATE event_published_timing SET version=?,policy_version=?,revision_id=?,timing_version=?,changed_at=? WHERE workspace_id=? AND event_id=? AND version=?',[$next,...$values,$now,...$scope,$shareVersion]);
            return ['result'=>$timingVersion===null?'WITHDRAWN':'SHARED','shareVersion'=>(string)$next];
        });
    }

    private function selection(array $scope):?array
    {
        $row=$this->q('SELECT version,policy_version,LOWER(HEX(revision_id)) AS revision_id,timing_version FROM event_published_timing WHERE workspace_id=? AND event_id=? FOR UPDATE',$scope)->fetch(\PDO::FETCH_ASSOC);
        if ($row===false) return null;
        $version=self::number($row['version'],self::MAX_VERSION);
        if ($row['revision_id']===null&&$row['policy_version']===null&&$row['timing_version']===null) return ['version'=>$version,'policyVersion'=>null,'revisionId'=>null,'timingVersion'=>null];
        if (!is_string($row['revision_id'])||$row['policy_version']===null||$row['timing_version']===null) throw new \RuntimeException('Invalid calendar selection');
        PriceQuote::identifier($row['revision_id']);
        return ['version'=>$version,'policyVersion'=>self::number($row['policy_version'],Policy::MAX_POLICY_VERSION),'revisionId'=>$row['revision_id'],'timingVersion'=>self::number($row['timing_version'],EventTiming::MAX_VERSION)];
    }
    private function owner(#[\SensitiveParameter] string $digest,array $scope):bool
    {
        return $this->q("SELECT e.id FROM events e JOIN memberships m ON m.workspace_id=e.workspace_id AND m.user_id=e.owner_user_id JOIN users u ON u.id=m.user_id JOIN sessions s ON s.user_id=u.id WHERE e.workspace_id=? AND e.id=? AND s.token_digest=? AND m.role='OWNER' AND m.state='ACTIVE' AND u.state='ACTIVE' AND u.email_verified_at IS NOT NULL AND s.revoked_at IS NULL AND s.expires_at>UTC_TIMESTAMP(6) FOR UPDATE",[...$scope,$digest])->fetchColumn()===$scope[1];
    }
    private static function digest(#[\SensitiveParameter] string $digest):void{if(strlen($digest)!==32)throw new \InvalidArgumentException('Invalid owner session');}
    private static function scope(string $workspace,string $event):array{PriceQuote::identifier($workspace);PriceQuote::identifier($event);return [hex2bin($workspace),hex2bin($event)];}
    private static function number(mixed $v,int $max):int
    {
        if ((!is_int($v)&&!is_string($v))||preg_match('/\A[1-9][0-9]{0,17}\z/D',(string)$v)!==1||(int)$v>$max) throw new \RuntimeException('Invalid timing number');
        return (int)$v;
    }
    private function q(string $sql,#[\SensitiveParameter] array $params):\PDOStatement{$s=$this->pdo->prepare($sql);if(!$s->execute($params))throw new \RuntimeException('Timing query unconfirmed');return $s;}
    private function one(string $sql,#[\SensitiveParameter] array $params):void{if($this->q($sql,$params)->rowCount()!==1)throw new \RuntimeException('Timing write unconfirmed');}
    private function transaction(#[\SensitiveParameter] callable $fn):mixed
    {
        if($this->pdo->inTransaction())throw new \LogicException('Independent timing operation required');
        try{if((int)$this->pdo->query('SELECT @@autocommit')->fetchColumn()!==1||!$this->pdo->beginTransaction())throw new \RuntimeException('Timing transaction unavailable');
            $out=$fn();if(!$this->pdo->commit())throw new \RuntimeException('Timing commit unconfirmed');return $out;
        }catch(\Throwable){try{if($this->pdo->inTransaction())$this->pdo->rollBack();}catch(\Throwable){}throw new \RuntimeException('Published timing operation unconfirmed');}
    }
}
