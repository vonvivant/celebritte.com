<?php
declare(strict_types=1);
namespace Celebritte\Event;

/** Owner-only content mutations for draft schema 002. No external delivery or public dispatch. */
final class PdoOrganizerContentWriter
{
    private const MAX_VERSION = 999999999999999999;
    public function __construct(private readonly \PDO $pdo,private readonly bool $notifications=false,private readonly bool $moneyGoals=false,private readonly bool $eventTiming=false,private readonly bool $rememberRules=false,private readonly bool $rememberConsent=false)
    {
        if ($pdo->getAttribute(\PDO::ATTR_DRIVER_NAME)!=='mysql'
            || $pdo->getAttribute(\PDO::ATTR_ERRMODE)!==\PDO::ERRMODE_EXCEPTION
            || $pdo->getAttribute(\PDO::ATTR_EMULATE_PREPARES)
            || $pdo->getAttribute(\PDO::ATTR_PERSISTENT)) throw new \RuntimeException('Dedicated native MySQL PDO connection required');
    }

    /** Validate explicit fields and reuse the same domain rules as the dashboard. */
    public static function values(string $kind,string $id,string $operation,array $fields): array
    {
        if ($kind==='remember-email') {
            if (!in_array($operation,['create','update'],true)) throw new \InvalidArgumentException('Unsupported Remember consent mutation');
            return PdoRememberConsent::values($fields);
        }
        if ($kind==='remember-rule') {
            if ($operation==='delete'&&$fields===[]) return [];
            if (!in_array($operation,['create','update'],true)) throw new \InvalidArgumentException('Unsupported rule mutation');
            return RememberRule::values($fields);
        }
        if ($kind==='event-timing') {
            if (!in_array($operation,['create','update'],true)) throw new \InvalidArgumentException('Unsupported timing mutation');
            return EventTiming::values($fields);
        }
        if ($kind==='money-goals') {
            if (!in_array($operation,['create','update'],true)) throw new \InvalidArgumentException('Unsupported money goal mutation');
            return OrganizerMoneyGoals::values($fields);
        }
        if ($kind==='notifications') {
            if (!in_array($operation,['create','update'],true)) throw new \InvalidArgumentException('Unsupported notification mutation');
            return PdoOrganizerNotificationConsent::values($fields);
        }
        if ($kind==='settings') {
            if (!in_array($operation,['create','update'],true)) throw new \InvalidArgumentException('Unsupported settings mutation');
            return OrganizerSettings::values($fields);
        }
        if (!in_array($kind,['schedule','wishlist','inbox','invitation'],true) || !in_array($operation,['create','update','delete'],true)
            || ($kind==='inbox' && $operation!=='update')) throw new \InvalidArgumentException('Unsupported content mutation');
        if ($operation==='delete') {
            if ($fields!==[]) throw new \InvalidArgumentException('Unexpected delete fields');
            return [];
        }
        $expected=match($kind) {
            'schedule'=>['title','start','end','visibility'],
            'wishlist'=>['title','description','quantity','priority','status','visibility','link'],
            'inbox'=>['moderation','read','archived'],
            'invitation'=>['capacity'],
        };
        if (count($fields)!==count($expected) || array_diff($expected,array_keys($fields))) throw new \InvalidArgumentException('Unexpected content fields');
        if ($kind==='invitation') {
            if (!is_int($fields['capacity']) || $fields['capacity']<1 || $fields['capacity']>1000000) throw new \InvalidArgumentException('Invalid invitation capacity');
            return [$fields['capacity']];
        }
        if ($kind==='schedule') {
            $row=EventSchedule::inspect([['id'=>$id]+$fields])['items'][0];
            // MariaDB DATETIME starts at year 1000. Values are already canonical UTC.
            if (substr($row['start'],0,4)<'1000' || substr($row['end'],0,4)<'1000') throw new \InvalidArgumentException('Date outside database range');
            return [$row['title'],str_replace(['T','Z'],[' ',''],$row['start']),str_replace(['T','Z'],[' ',''],$row['end']),$row['visibility']];
        }
        if ($kind==='wishlist') {
            $row=Wishlist::inspect([['id'=>$id]+$fields])[0];
            return [$row['title'],$row['description'],$row['quantity'],$row['priority'],$row['status'],$row['visibility'],$row['link']];
        }
        if (!in_array($fields['moderation'],['pending','approved','rejected'],true) || !is_bool($fields['read']) || !is_bool($fields['archived'])) throw new \InvalidArgumentException('Invalid moderation fields');
        return [$fields['moderation'],(int)$fields['read'],(int)$fields['archived']];
    }

    /** Version zero is create-only; every other mutation uses a bounded compare-and-swap. */
    public function edit(#[\SensitiveParameter] string $digest,string $workspace,string $event,string $id,string $kind,string $operation,int $version,array $fields): string
    {
        if ($kind==='remember-email') {
            if (!$this->rememberConsent) throw new \RuntimeException('Remember consent unavailable');
            return (new PdoRememberConsent($this->pdo))->edit($digest,$workspace,$event,$id,$operation,$version,$fields);
        }
        if ($kind==='remember-rule') {
            if (!$this->rememberRules) throw new \RuntimeException('Remember rules unavailable');
            return (new PdoRememberRules($this->pdo,$this->eventTiming))->edit($digest,$workspace,$event,$id,$operation,$version,$fields);
        }
        if ($kind==='event-timing') {
            if (!$this->eventTiming) throw new \RuntimeException('Event timing unavailable');
            return (new PdoEventTiming($this->pdo))->edit($digest,$workspace,$event,$id,$operation,$version,$fields);
        }
        if ($kind==='money-goals') {
            if (!$this->moneyGoals) throw new \RuntimeException('Money goals unavailable');
            return (new PdoOrganizerMoneyGoals($this->pdo))->edit($digest,$workspace,$event,$id,$operation,$version,$fields);
        }
        if ($kind==='notifications') {
            if (!$this->notifications) throw new \RuntimeException('Notification preferences unavailable');
            return (new PdoOrganizerNotificationConsent($this->pdo))->edit($digest,$workspace,$event,$id,$operation,$version,$fields);
        }
        if ($kind==='settings') return (new PdoOrganizerSettingsWriter($this->pdo))->edit($digest,$workspace,$event,$id,$operation,$version,$fields);
        if (strlen($digest)!==32) throw new \InvalidArgumentException('Invalid session digest');
        foreach ([$workspace,$event,$id] as $value) if (!preg_match('/\A[0-9a-f]{32}\z/D',$value)) throw new \InvalidArgumentException('Invalid content scope');
        if ($version<0 || $version>=self::MAX_VERSION || ($operation==='create' ? $version!==0 : $version===0)) throw new \InvalidArgumentException('Invalid content version');
        $values=self::values($kind,$id,$operation,$fields);
        // All table/column names are fixed by this allowlist, never interpolated from arbitrary input.
        [$table,$columns,$assignments]=match($kind) {
            'schedule'=>['organizer_schedule','title,starts_at,ends_at,visibility','title=?,starts_at=?,ends_at=?,visibility=?'],
            'wishlist'=>['organizer_wishlist','title,description,quantity,priority,status,visibility,link','title=?,description=?,quantity=?,priority=?,status=?,visibility=?,link=?'],
            'inbox'=>['organizer_inbox','moderation,is_read,archived','moderation=?,is_read=?,archived=?'],
            'invitation'=>['organizer_invitations','capacity','capacity=?'],
        };
        if ($this->pdo->inTransaction()) throw new \LogicException('Independent mutation transaction required');
        $scope=[hex2bin($workspace),hex2bin($event)]; $keys=[...$scope,hex2bin($id)];
        try {
            if ((int)$this->pdo->query('SELECT @@autocommit')->fetchColumn()!==1 || !$this->pdo->beginTransaction()) throw new \RuntimeException('Transaction unavailable');
            // Serialize owner mutations on the event and recheck the session under the same locks.
            $authorized=$this->statement("SELECT 1 FROM events e JOIN users u ON u.id=e.owner_user_id JOIN memberships m ON m.workspace_id=e.workspace_id AND m.user_id=u.id JOIN sessions s ON s.user_id=u.id WHERE e.workspace_id=? AND e.id=? AND s.token_digest=? AND s.revoked_at IS NULL AND s.expires_at>UTC_TIMESTAMP(6) AND u.state='ACTIVE' AND u.email_verified_at IS NOT NULL AND m.state='ACTIVE' AND m.role='OWNER' AND e.lifecycle IN ('DRAFT','PUBLISHED','UNPUBLISHED') FOR UPDATE",[...$scope,$digest])->fetchColumn();
            if ($authorized!==1 && $authorized!=='1') return $this->finish('DENIED');
            if ($kind==='invitation') {
                $stored=$this->statement('SELECT version,capacity,confirmed,status FROM organizer_invitations WHERE workspace_id=? AND event_id=? AND id=? FOR UPDATE',$keys)->fetch(\PDO::FETCH_ASSOC);
                $old=$stored===false?false:$stored['version'];
                if ($stored!==false) {
                    $capacity=self::integer($stored['capacity'],1000000); $confirmed=self::integer($stored['confirmed'],1000000);
                    if ($capacity<1 || $confirmed>$capacity || !in_array($stored['status'],['pending','confirmed','declined'],true)
                        || ($stored['status']==='confirmed'?$confirmed===0:$confirmed!==0)) throw new \RuntimeException('Invalid invitation state');
                }
            } else $old=$this->statement("SELECT version FROM $table WHERE workspace_id=? AND event_id=? AND id=? FOR UPDATE",$keys)->fetchColumn();
            if ($operation==='create') {
                if ($old!==false) return $this->finish('CONFLICT');
                // The event lock serializes supported creators; external writers must obey the same contract.
                $count=$this->statement("SELECT COUNT(*) FROM $table WHERE workspace_id=? AND event_id=?",$scope)->fetchColumn();
                if (!is_int($count) && !(is_string($count) && preg_match('/\A[0-9]{1,10}\z/D',$count))) throw new \RuntimeException('Invalid count');
                if ((int)$count<0) throw new \RuntimeException('Invalid count');
                if ((int)$count>=($kind==='invitation'?5000:500)) return $this->finish('LIMIT');
                if ($kind==='invitation' && !$this->fits($scope,$values[0])) return $this->finish('LIMIT');
                $marks=implode(',',array_fill(0,count($values), '?'));
                $result=$this->statement("INSERT INTO $table (workspace_id,event_id,id,$columns,version) VALUES (?,?,?,$marks,1)",[...$keys,...$values]);
            } else {
                if ($old===false) return $this->finish('DENIED');
                if ((!is_int($old) && !is_string($old)) || !preg_match('/\A[1-9][0-9]{0,17}\z/D',(string)$old)) throw new \RuntimeException('Invalid stored version');
                if ((string)$old!==(string)$version) return $this->finish('CONFLICT');
                if ($kind==='invitation') {
                    // Keep finalized responses; no silent deletion or reduction of confirmed seats.
                    if ($operation==='delete' && $stored['status']!=='pending') return $this->finish('CONFLICT');
                    if ($operation==='update' && ($values[0]<$confirmed || !$this->fits($scope,$values[0]-$capacity))) return $this->finish('LIMIT');
                }
                $result=$operation==='delete'
                    ?$this->statement("DELETE FROM $table WHERE workspace_id=? AND event_id=? AND id=? AND version=?",[...$keys,$version])
                    :$this->statement("UPDATE $table SET $assignments,version=version+1 WHERE workspace_id=? AND event_id=? AND id=? AND version=?",[...$values,...$keys,$version]);
            }
            if ($result->rowCount()!==1) throw new \RuntimeException('Mutation not confirmed');
            return $this->finish(match($operation){'create'=>'CREATED','update'=>'UPDATED','delete'=>'DELETED'});
        } catch (\Throwable) {
            try { if ($this->pdo->inTransaction()) $this->pdo->rollBack(); } catch (\Throwable) {}
            // A lost commit reply is ambiguous. Reload instead of blindly retrying the mutation.
            throw new \RuntimeException('Content mutation not confirmed; reload before retry');
        }
    }
    /** The event row lock serializes capacity changes; total seats match RsvpSummary limits. */
    private function fits(array $scope,int $delta): bool
    {
        $total=self::integer($this->statement('SELECT COALESCE(SUM(capacity),0) FROM organizer_invitations WHERE workspace_id=? AND event_id=?',$scope)->fetchColumn(),1000000);
        return $total+$delta>=0 && $total+$delta<=1000000;
    }
    private static function integer(mixed $value,int $max): int
    {
        if (!is_int($value) && !(is_string($value) && preg_match('/\A(?:0|[1-9][0-9]{0,9})\z/D',$value))) throw new \RuntimeException('Invalid stored integer');
        if ((int)$value<0 || (int)$value>$max) throw new \RuntimeException('Invalid stored integer');
        return (int)$value;
    }
    private function statement(string $sql,#[\SensitiveParameter] array $parameters): \PDOStatement
    {
        $stmt=$this->pdo->prepare($sql);
        if (!$stmt->execute($parameters)) throw new \RuntimeException('Statement failed');
        return $stmt;
    }
    private function finish(string $result): string
    {
        if (!$this->pdo->commit()) throw new \RuntimeException('Commit not confirmed');
        return $result;
    }
}
