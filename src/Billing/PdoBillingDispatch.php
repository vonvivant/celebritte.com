<?php
declare(strict_types=1);
namespace Celebritte\Billing;

interface BillingDispatchClaim
{
    public function claim(string $digest,string $workspace,string $event,string $order): array;
}

/** Internal one-shot dispatch claim. No network I/O; a PENDING order requires reconciliation, never blind retry. */
final class PdoBillingDispatch implements BillingDispatchClaim
{
    public function __construct(private readonly \PDO $pdo,private readonly string $merchant,private readonly string $environment,private readonly string $market,private readonly string $currency)
    {
        PaymentReconciliation::opaque($merchant);
        if (!in_array($environment,['sandbox','production'],true) || !preg_match('/\A[A-Z]{2}\z/D',$market) || !preg_match('/\A[A-Z]{3}\z/D',$currency)) throw new \InvalidArgumentException('Invalid dispatch configuration');
        if ($pdo->getAttribute(\PDO::ATTR_DRIVER_NAME)!=='mysql' || $pdo->getAttribute(\PDO::ATTR_ERRMODE)!==\PDO::ERRMODE_EXCEPTION || $pdo->getAttribute(\PDO::ATTR_EMULATE_PREPARES) || $pdo->getAttribute(\PDO::ATTR_PERSISTENT)) throw new \RuntimeException('Dedicated native MySQL PDO required');
    }

    /** Only CLAIMED after a confirmed commit authorizes a first attempt by a future provider adapter. */
    public function claim(#[\SensitiveParameter] string $digest,string $workspace,string $event,string $order): array
    {
        foreach ([$workspace,$event,$order] as $id) PriceQuote::identifier($id);
        if (strlen($digest)!==32) throw new \InvalidArgumentException('Invalid dispatch input');
        [$w,$e,$o]=array_map(hex2bin(...),[$workspace,$event,$order]);
        if ($this->pdo->inTransaction()) throw new \LogicException('Independent dispatch transaction required');
        try {
            if ((int)$this->pdo->query('SELECT @@autocommit')->fetchColumn()!==1 || !$this->pdo->beginTransaction()) throw new \RuntimeException('Dispatch transaction unavailable');
            // Same event/identity lock order as checkout. Never dispatch an archived or suspended event.
            $owner=$this->owner($digest,$w,$e);
            if ($owner===false) return $this->finish(['result'=>'DENIED']);
            if (!is_string($owner) || strlen($owner)!==16) throw new \RuntimeException('Invalid owner');
            $row=$this->q('SELECT state,LOWER(HEX(price_version_id)) AS price_id,LOWER(HEX(coupon_id)) AS coupon_id,total_minor,quote_json,quote_hash,created_at,quote_expires_at FROM billing_orders WHERE workspace_id=? AND event_id=? AND owner_user_id=? AND id=? AND merchant=? AND environment=? AND currency=? FOR UPDATE',[$w,$e,$owner,$o,$this->merchant,$this->environment,$this->currency])->fetch(\PDO::FETCH_ASSOC);
            if ($row===false) return $this->finish(['result'=>'DENIED']);
            if ($row['state']==='PENDING') return $this->finish(['result'=>'RECONCILE']);
            if ($row['state']!=='DRAFT_ORDER') return $this->finish(['result'=>'NOT_DISPATCHABLE']);
            $total=self::number($row['total_minor']);$issued=self::number($row['created_at']);$expires=self::number($row['quote_expires_at']);
            $quote=BillingQuoteSnapshot::decode($row['quote_json'],$row['quote_hash'],$workspace,$event,$row['price_id'],$row['coupon_id'],$this->market,$this->currency,$total,$issued,$expires);
            if ($total===0) return $this->finish(['result'=>'FREE_REQUIRES_INTERNAL_GRANT']);
            $now=self::number($this->pdo->query('SELECT UNIX_TIMESTAMP()')->fetchColumn());
            if ($now<$issued || $now>=$expires) return $this->finish(['result'=>'QUOTE_EXPIRED']);
            $change=$this->q("UPDATE billing_orders SET state='PENDING' WHERE id=? AND workspace_id=? AND event_id=? AND owner_user_id=? AND state='DRAFT_ORDER' AND quote_hash=?",[$o,$w,$e,$owner,$row['quote_hash']]);
            if ($change->rowCount()!==1) throw new \RuntimeException('Dispatch claim unconfirmed');
            $final=$this->finalClock($digest,$w,$e,$owner,$now);
            if($final===null||$final>=$expires){
                if(!$this->pdo->rollBack())throw new \RuntimeException('Dispatch rollback unconfirmed');
                return ['result'=>$final===null?'DENIED':'QUOTE_EXPIRED'];
            }
            // Stable local reference, not a claim about a specific provider's idempotency contract.
            return $this->finish(['result'=>'CLAIMED','orderId'=>$order,'idempotencyKey'=>$order,'quote'=>$quote]);
        } catch (\Throwable) {
            try {if ($this->pdo->inTransaction()) $this->pdo->rollBack();} catch (\Throwable) {}
            throw new \RuntimeException('Dispatch not confirmed; reconcile before retry');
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
        if ((!is_int($v)&&!is_string($v)) || !preg_match('/\A(?:0|[1-9][0-9]{0,12})\z/D',(string)$v)) throw new \RuntimeException('Invalid billing number');
        return (int)$v;
    }
    private function q(string $sql,#[\SensitiveParameter] array $params): \PDOStatement
    {
        $s=$this->pdo->prepare($sql);if (!$s->execute($params)) throw new \RuntimeException('Dispatch query unconfirmed');return $s;
    }
    private function finish(array $result): array
    {
        if (!$this->pdo->commit()) throw new \RuntimeException('Commit unconfirmed');return $result;
    }
}
