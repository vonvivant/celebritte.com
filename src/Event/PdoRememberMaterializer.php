<?php
declare(strict_types=1);
namespace Celebritte\Event;

/** Explicit, single-event planning materialization; no SMTP, delivery state or automatic scheduler. */
final class PdoRememberMaterializer
{
    public function __construct(private readonly \PDO $pdo,private readonly bool $eventTiming=false)
    {
        if ($pdo->getAttribute(\PDO::ATTR_DRIVER_NAME)!=='mysql'||$pdo->getAttribute(\PDO::ATTR_ERRMODE)!==\PDO::ERRMODE_EXCEPTION||$pdo->getAttribute(\PDO::ATTR_EMULATE_PREPARES)||$pdo->getAttribute(\PDO::ATTR_PERSISTENT)) throw new \RuntimeException('Dedicated native MySQL PDO required');
    }

    public function materializeEvent(string $workspace,string $event):array
    {
        $scope=[OwnerEvents::id($workspace),OwnerEvents::id($event)];
        if ($this->pdo->inTransaction()) throw new \LogicException('Independent materialization required');
        $result=['authorized'=>false,'rules'=>0,'blocked'=>0,'due'=>0,'created'=>0,'existing'=>0];
        try {
            if ((int)$this->pdo->query('SELECT @@autocommit')->fetchColumn()!==1||!$this->pdo->beginTransaction()) throw new \RuntimeException('Transaction unavailable');
            // Event lock serializes rules, anchor changes, consent and supported materializers.
            $owner=$this->stmt("SELECT LOWER(HEX(u.id)) AS recipientId,c.version,DATE_FORMAT(c.enabled_at,'%Y-%m-%d %H:%i:%s.%f') AS enabledAt FROM events e JOIN users u ON u.id=e.owner_user_id JOIN memberships m ON m.workspace_id=e.workspace_id AND m.user_id=u.id JOIN organizer_remember_consent c ON c.workspace_id=e.workspace_id AND c.event_id=e.id AND c.recipient_id=u.id WHERE e.workspace_id=? AND e.id=? AND e.lifecycle IN ('DRAFT','PUBLISHED','UNPUBLISHED') AND u.state='ACTIVE' AND u.email_verified_at IS NOT NULL AND m.state='ACTIVE' AND m.role='OWNER' AND c.enabled=1 AND c.email_digest=UNHEX(SHA2(u.email_key,256)) AND c.verified_at=u.email_verified_at FOR UPDATE",$scope)->fetch(\PDO::FETCH_ASSOC);
            if ($owner===false) return $this->finish($result);
            $recipient=OwnerEvents::id($owner['recipientId']);$consent=OwnerEvents::version($owner['version']);$enabled=$owner['enabledAt'];
            if (!is_string($enabled)) throw new \RuntimeException('Invalid consent clock');
            $now=$this->pdo->query("SELECT DATE_FORMAT(UTC_TIMESTAMP(6),'%Y-%m-%d %H:%i:%s.%f')")->fetchColumn();
            if (!is_string($now)||RememberOccurrence::clock($enabled)>RememberOccurrence::clock($now)) throw new \RuntimeException('Invalid materialization clock');
            $result['authorized']=true;
            $rows=$this->stmt("SELECT LOWER(HEX(r.rule_id)) AS id,r.version,r.rule_json,DATE_FORMAT(r.created_at,'%Y-%m-%d %H:%i:%s.%f') AS createdAt FROM organizer_remember_rule_revisions r JOIN (SELECT rule_id,MAX(version) AS version FROM organizer_remember_rule_revisions WHERE workspace_id=? AND event_id=? GROUP BY rule_id) latest ON latest.rule_id=r.rule_id AND latest.version=r.version WHERE r.workspace_id=? AND r.event_id=? ORDER BY r.rule_id LIMIT 101",[...$scope,...$scope])->fetchAll(\PDO::FETCH_ASSOC);
            if (count($rows)>RememberRule::LIMIT) throw new \RuntimeException('Rule limit exceeded');
            $resolver=new PdoRememberRules($this->pdo,$this->eventTiming);$seen=[];
            foreach ($rows as $row) {
                $id=$row['id'];$rule=OwnerEvents::id($id);$version=OwnerEvents::version($row['version']);
                if (isset($seen[$id])||$version>RememberRule::MAX_VERSION||!array_key_exists('rule_json',$row)) throw new \RuntimeException('Invalid rule snapshot');
                $seen[$id]=true;
                if ($row['rule_json']===null) continue;
                if (!is_string($row['rule_json'])||!is_string($row['createdAt']??null)) throw new \RuntimeException('Invalid rule revision');
                $fields=RememberRule::decodeForRepair($row['rule_json']);++$result['rules'];
                $anchor=$fields['mode']==='relative'?$resolver->resolveCurrentAnchor($workspace,$event,$fields):null;
                // Missing or changed anchor is expected. Malformed stored rules/clocks are not.
                RememberOccurrence::clock($row['createdAt']);
                if ($row['createdAt']>$now||$version>=RememberRule::MAX_VERSION) throw new \RuntimeException('Invalid current rule revision');
                try {$due=RememberOccurrence::due($workspace,$event,$id,$version,$fields,$anchor,$row['createdAt'],$enabled,$now);}
                catch (RememberUtcRangeException) {$due=null;}
                catch (\InvalidArgumentException $e) {
                    if ($fields['mode']!=='relative') throw $e;
                    $due=null;
                }
                if ($due===null) {++$result['blocked'];continue;}
                foreach ($due as $occurrence) {
                    if (++$result['due']>1000) throw new \RuntimeException('Occurrence budget exceeded');
                    $key=[...$scope,$rule,$occurrence['ordinal']];
                    $old=$this->stmt('SELECT LOWER(HEX(occurrence_id)) FROM organizer_remember_occurrences WHERE workspace_id=? AND event_id=? AND rule_id=? AND ordinal=? FOR UPDATE',$key)->fetchColumn();
                    if ($old!==false) {
                        if (!is_string($old)||!hash_equals($occurrence['id'],$old)) throw new \RuntimeException('Invalid occurrence identity');
                        ++$result['existing'];continue;
                    }
                    $anchorSql=$anchor===null?null:str_replace(['T','Z'],[' ',''],$anchor);
                    $changed=$this->stmt('INSERT INTO organizer_remember_occurrences (workspace_id,event_id,rule_id,ordinal,occurrence_id,rule_version,recipient_id,consent_version,planned_at,anchor_at,created_at) VALUES (?,?,?,?,?,?,?,?,?,?,?)',[...$key,hex2bin($occurrence['id']),$version,$recipient,$consent,$occurrence['plannedAt'],$anchorSql,$now]);
                    if ($changed->rowCount()!==1) throw new \RuntimeException('Occurrence not confirmed');
                    ++$result['created'];
                }
            }
            return $this->finish($result);
        } catch (\Throwable) {
            try {if ($this->pdo->inTransaction()) $this->pdo->rollBack();}catch(\Throwable){}
            throw new \RuntimeException('Remember materialization not confirmed; inspect before retry');
        }
    }
    private function stmt(string $sql,#[\SensitiveParameter] array $params):\PDOStatement
    {
        $s=$this->pdo->prepare($sql);if (!$s->execute($params)) throw new \RuntimeException('Statement failed');return $s;
    }
    private function finish(array $v):array {if (!$this->pdo->commit()) throw new \RuntimeException('Commit not confirmed');return $v;}
}
