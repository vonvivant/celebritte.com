<?php
declare(strict_types=1);
namespace Celebritte\Billing;

/** Internal zero-price grant. Fixed policy or current server-managed campaign, never supplied by the browser. */
final class PdoFreePublication
{
    public function __construct(private readonly \PDO $pdo,private readonly string $merchant,private readonly string $environment,private readonly string $market,private readonly string $currency,private readonly ?string $policyId,private readonly bool $enabled=false,private readonly ?PdoFreeCampaignSelector $freeCampaigns=null)
    {
        PaymentReconciliation::opaque($merchant);if($policyId!==null)PriceQuote::identifier($policyId);
        if(($policyId===null&&$enabled&&$freeCampaigns===null)||($freeCampaigns!==null&&($policyId!==null||!$freeCampaigns->connectionIs($pdo))))throw new \InvalidArgumentException('Invalid free selector');
        if (!in_array($environment,['sandbox','production'],true) || !preg_match('/\A[A-Z]{2}\z/D',$market) || !preg_match('/\A[A-Z]{3}\z/D',$currency)) throw new \InvalidArgumentException('Invalid free grant configuration');
        if ($pdo->getAttribute(\PDO::ATTR_DRIVER_NAME)!=='mysql' || $pdo->getAttribute(\PDO::ATTR_ERRMODE)!==\PDO::ERRMODE_EXCEPTION || $pdo->getAttribute(\PDO::ATTR_EMULATE_PREPARES) || $pdo->getAttribute(\PDO::ATTR_PERSISTENT)) throw new \RuntimeException('Dedicated native MySQL PDO required');
    }

    public function grant(#[\SensitiveParameter] string $digest,string $workspace,string $event,string $order): string
    {
        foreach ([$workspace,$event,$order] as $id) PriceQuote::identifier($id);
        if (strlen($digest)!==32) throw new \InvalidArgumentException('Invalid grant input');
        if (!$this->enabled) return 'DISABLED';
        [$w,$e,$o]=array_map(hex2bin(...),[$workspace,$event,$order]);$policy=$this->policyId===null?null:hex2bin($this->policyId);
        if ($this->pdo->inTransaction()) throw new \LogicException('Independent grant transaction required');
        try {
            if ((int)$this->pdo->query('SELECT @@autocommit')->fetchColumn()!==1 || !$this->pdo->beginTransaction()) throw new \RuntimeException('Grant transaction unavailable');
            $owner=$this->owner($digest,$w,$e);
            if ($owner===false) return $this->finish('DENIED');
            if (!is_string($owner) || strlen($owner)!==16) throw new \RuntimeException('Invalid owner');
            $row=$this->q('SELECT state,LOWER(HEX(price_version_id)) AS price_id,LOWER(HEX(coupon_id)) AS coupon_id,total_minor,quote_json,quote_hash,created_at,quote_expires_at FROM billing_orders WHERE workspace_id=? AND event_id=? AND owner_user_id=? AND id=? AND merchant=? AND environment=? AND currency=? FOR UPDATE',[$w,$e,$owner,$o,$this->merchant,$this->environment,$this->currency])->fetch(\PDO::FETCH_ASSOC);
            if ($row===false) return $this->finish('DENIED');
            if (self::number($row['total_minor'])!==0) return $this->finish('NOT_FREE');
            if ($row['state']==='FREE_GRANTED') {
                // Replay is not a statement that the historical right is still live.
                if ($this->q('SELECT 1 FROM billing_free_grants g JOIN billing_entitlements r ON r.order_id=g.order_id WHERE g.order_id=? AND g.workspace_id=? AND g.event_id=? AND r.workspace_id=g.workspace_id AND r.event_id=g.event_id',[$o,$w,$e])->fetchColumn()===false) throw new \RuntimeException('Free grant audit missing');
                return $this->finish('ALREADY_GRANTED');
            }
            if ($row['state']!=='DRAFT_ORDER') return $this->finish('NOT_GRANTABLE');
            $issued=self::number($row['created_at']);$expires=self::number($row['quote_expires_at']);
            $quote=BillingQuoteSnapshot::decode($row['quote_json'],$row['quote_hash'],$workspace,$event,$row['price_id'],$row['coupon_id'],$this->market,$this->currency,0,$issued,$expires);
            $price=hex2bin($row['price_id']);
            // Price authorization and the policy are current, not solely historical quote flags.
            if ($this->q('SELECT 1 FROM billing_price_versions WHERE id=? AND market=? AND currency=? AND enabled=1 AND free_allowed=1 FOR UPDATE',[$price,$this->market,$this->currency])->fetchColumn()===false) return $this->finish('POLICY_UNAVAILABLE');
            if($this->freeCampaigns===null){
                $rule=$this->q('SELECT valid_from,valid_until,max_grants,max_per_workspace,used_slots FROM billing_free_policies WHERE id=? AND price_version_id=? AND enabled=1 FOR UPDATE',[$policy,$price])->fetch(\PDO::FETCH_ASSOC);
                if($rule===false)return $this->finish('POLICY_UNAVAILABLE');
                $now=self::number($this->pdo->query('SELECT UNIX_TIMESTAMP()')->fetchColumn());
            }else{
                $now=self::number($this->pdo->query('SELECT UNIX_TIMESTAMP()')->fetchColumn());
                if($now<$issued||$now>=$expires)return $this->finish('QUOTE_EXPIRED');
                $campaign=$this->freeCampaigns->select($price,$w,$now);
                if($campaign['result']!=='OK')return $this->finish($campaign['result']);
                $policy=$campaign['policy'];$rule=$campaign['rule'];$now=$campaign['now'];
            }
            if ($now<$issued || $now>=$expires) return $this->finish('QUOTE_EXPIRED');
            if ($now<self::number($rule['valid_from']) || $now>=self::number($rule['valid_until'])) return $this->finish('POLICY_UNAVAILABLE');
            $used=self::number($rule['used_slots']);$max=self::number($rule['max_grants']);$per=self::number($rule['max_per_workspace']);
            if ($max<1 || $max>1000000 || $per<1 || $per>$max || $used>$max) throw new \RuntimeException('Invalid grant quota');
            if ($used===$max) return $this->finish('LIMIT');
            // The policy lock serializes every writer, including grants in different workspaces.
            if($this->freeCampaigns===null){
                $count=self::number($this->q('SELECT COUNT(*) FROM billing_free_grants WHERE policy_id=? AND workspace_id=?',[$policy,$w])->fetchColumn());
                if($count>=$per)return $this->finish('LIMIT');
            }
            $until=$now+$quote['durationDays']*86400;if ($until>253402300799) throw new \RuntimeException('Entitlement time out of range');
            $this->one('UPDATE billing_free_policies SET used_slots=used_slots+1 WHERE id=? AND enabled=1 AND used_slots=? AND used_slots<max_grants',[$policy,$used]);
            $this->one('INSERT INTO billing_entitlements (order_id,workspace_id,event_id,granted_at,expires_at,revoked_at) VALUES (?,?,?,?,?,NULL)',[$o,$w,$e,$now,$until]);
            $this->one('INSERT INTO billing_free_grants (order_id,policy_id,workspace_id,event_id,owner_user_id,granted_at) VALUES (?,?,?,?,?,?)',[$o,$policy,$w,$e,$owner,$now]);
            $this->one("UPDATE billing_orders SET state='FREE_GRANTED' WHERE id=? AND workspace_id=? AND event_id=? AND owner_user_id=? AND state='DRAFT_ORDER' AND total_minor=0 AND quote_hash=?",[$o,$w,$e,$owner,$row['quote_hash']]);
            $final=$this->finalClock($digest,$w,$e,$owner,$now);
            if($final===null||$final>=$expires||$final>=self::number($rule['valid_until'])){
                if(!$this->pdo->rollBack())throw new \RuntimeException('Grant rollback unconfirmed');
                return $final===null?'DENIED':($final>=$expires?'QUOTE_EXPIRED':'POLICY_UNAVAILABLE');
            }
            return $this->finish('FREE_GRANTED');
        } catch (\Throwable) {
            try {if ($this->pdo->inTransaction()) $this->pdo->rollBack();} catch (\Throwable) {}
            throw new \RuntimeException('Free grant not confirmed; inspect before retry');
        }
    }
    private function owner(#[\SensitiveParameter] string $digest,string $w,string $e):string|false
    {
        $owner=$this->q("SELECT u.id FROM events e JOIN memberships m ON m.workspace_id=e.workspace_id AND m.user_id=e.owner_user_id JOIN users u ON u.id=m.user_id JOIN sessions s ON s.user_id=u.id WHERE e.workspace_id=? AND e.id=? AND s.token_digest=? AND e.lifecycle IN ('DRAFT','PUBLISHED','UNPUBLISHED') AND m.role='OWNER' AND m.state='ACTIVE' AND u.state='ACTIVE' AND u.email_verified_at IS NOT NULL AND s.revoked_at IS NULL AND s.expires_at>UTC_TIMESTAMP(6) FOR UPDATE",[$w,$e,$digest])->fetchColumn();
        if($owner!==false&&(!is_string($owner)||strlen($owner)!==16))throw new \RuntimeException('Invalid owner');
        return $owner;
    }
    /** Never confirm a write authorized only by an expired session or quote.
     * The caller still holds every row lock; rollback includes all associated counters and audit rows.
     */
    private function finalClock(#[\SensitiveParameter] string $digest,string $w,string $e,string $owner,int $initial):?int
    {
        $fresh=$this->owner($digest,$w,$e);
        $now=self::number($this->pdo->query('SELECT UNIX_TIMESTAMP()')->fetchColumn());
        if($now<$initial||$now>253402300799)throw new \RuntimeException('Invalid final billing clock');
        if($fresh===false)return null;
        if($fresh!==$owner)throw new \RuntimeException('Owner changed inside transaction');
        return $now;
    }
    private static function number(mixed $v): int
    {
        if ((!is_int($v)&&!is_string($v)) || !preg_match('/\A(?:0|[1-9][0-9]{0,12})\z/D',(string)$v)) throw new \RuntimeException('Invalid grant number');
        return (int)$v;
    }
    private function q(string $sql,#[\SensitiveParameter] array $params): \PDOStatement
    { $s=$this->pdo->prepare($sql);if (!$s->execute($params)) throw new \RuntimeException('Grant query unconfirmed');return $s; }
    private function one(string $sql,#[\SensitiveParameter] array $params): void
    { if ($this->q($sql,$params)->rowCount()!==1) throw new \RuntimeException('Grant write unconfirmed'); }
    private function finish(string $result): string
    { if (!$this->pdo->commit()) throw new \RuntimeException('Commit unconfirmed');return $result; }
}
