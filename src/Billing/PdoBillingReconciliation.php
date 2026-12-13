<?php
declare(strict_types=1);
namespace Celebritte\Billing;

/** Internal worker: accepts only an already authenticated provider observation. No browser or webhook input. */
final class PdoBillingReconciliation
{
    public function __construct(private readonly \PDO $pdo,private readonly string $merchant,private readonly string $environment,private readonly string $market,private readonly string $currency)
    {
        PaymentReconciliation::opaque($merchant);
        if (!in_array($environment,['sandbox','production'],true) || !preg_match('/\A[A-Z]{2}\z/D',$market) || !preg_match('/\A[A-Z]{3}\z/D',$currency)) throw new \InvalidArgumentException('Invalid reconciliation configuration');
        if ($pdo->getAttribute(\PDO::ATTR_DRIVER_NAME)!=='mysql' || $pdo->getAttribute(\PDO::ATTR_ERRMODE)!==\PDO::ERRMODE_EXCEPTION || $pdo->getAttribute(\PDO::ATTR_EMULATE_PREPARES) || $pdo->getAttribute(\PDO::ATTR_PERSISTENT)) throw new \RuntimeException('Dedicated native MySQL PDO required');
    }

    /** One committed observation, entitlement mutation and ledger entry, or no effects. */
    public function apply(string $workspace,string $event,VerifiedPayment $payment): string
    {
        PriceQuote::identifier($workspace);PriceQuote::identifier($event);
        if ($payment->observedAt>253402300799) throw new \InvalidArgumentException('Invalid observation time');
        if ($payment->merchant!==$this->merchant || $payment->environment!==$this->environment || $payment->currency!==$this->currency) return 'REVIEW_CONFIGURATION';
        [$w,$e,$o]=array_map(hex2bin(...),[$workspace,$event,$payment->orderId]);
        if ($this->pdo->inTransaction()) throw new \LogicException('Independent reconciliation transaction required');
        try {
            if ((int)$this->pdo->query('SELECT @@autocommit')->fetchColumn()!==1 || !$this->pdo->beginTransaction()) throw new \RuntimeException('Reconciliation unavailable');
            // Serialize with checkout and all entitlement mutations for this event.
            if ($this->q('SELECT id FROM events WHERE workspace_id=? AND id=? FOR UPDATE',[$w,$e])->fetchColumn()!==$e) return $this->finish('NOT_FOUND');
            $row=$this->q('SELECT state,LOWER(HEX(price_version_id)) AS price_id,LOWER(HEX(coupon_id)) AS coupon_id,total_minor,quote_json,quote_hash,created_at,quote_expires_at FROM billing_orders WHERE id=? AND workspace_id=? AND event_id=? AND merchant=? AND environment=? AND currency=? FOR UPDATE',[$o,$w,$e,$this->merchant,$this->environment,$this->currency])->fetch(\PDO::FETCH_ASSOC);
            if ($row===false) return $this->finish('NOT_FOUND');
            $total=self::number($row['total_minor']);
            if ($total===0) return $this->finish('FREE_REQUIRES_INTERNAL_GRANT');
            $quote=BillingQuoteSnapshot::decode($row['quote_json'],$row['quote_hash'],$workspace,$event,$row['price_id'],$row['coupon_id'],$this->market,$this->currency,$total,self::number($row['created_at']),self::number($row['quote_expires_at']));
            $binding=$this->q('SELECT payment_id,observed_at,observed_status,refunded_minor FROM billing_payment_bindings WHERE order_id=? FOR UPDATE',[$o])->fetch(\PDO::FETCH_ASSOC);
            $fingerprint=hash('sha256',json_encode([$payment->paymentId,$payment->orderId,$payment->merchant,$payment->environment,$payment->currency,$payment->totalMinor,$payment->refundedMinor,$payment->status,$payment->observedAt],JSON_THROW_ON_ERROR),true);
            if ($this->q('SELECT 1 FROM billing_payment_ledger WHERE order_id=? AND observation_hash=?',[$o,$fingerprint])->fetchColumn()!==false) return $this->finish('REPLAY');
            if ($row['state']==='DRAFT_ORDER' || ($row['state']==='CANCELLED' && $binding===false)) $decision='REVIEW_UNDISPATCHED';
            else {
                $state=new BillingOrderState($payment->orderId,$this->merchant,$this->environment,$this->currency,$total,$row['state'],
                    $binding===false?null:$binding['payment_id'],$binding===false?null:self::number($binding['observed_at']),$binding===false?null:$binding['observed_status'],$binding===false?null:self::number($binding['refunded_minor']));
                $decision=PaymentReconciliation::decide($state,$payment);
            }
            if (in_array($decision,['NOOP','IGNORE_STALE'],true)) return $this->finish($decision);
            // A unique provider binding is also enforced in SQL across different events and orders.
            if (!str_starts_with($decision,'REVIEW_')) {
                $other=$this->q('SELECT order_id FROM billing_payment_bindings WHERE merchant=? AND environment=? AND payment_id=? FOR UPDATE',[$this->merchant,$this->environment,$payment->paymentId])->fetchColumn();
                if ($other!==false && $other!==$o) $decision='REVIEW_PAYMENT_REUSED';
            }
            $now=self::number($this->pdo->query('SELECT UNIX_TIMESTAMP()')->fetchColumn());
            if ($now<1 || $now>253402300799) throw new \RuntimeException('Invalid database clock');
            if (str_starts_with($decision,'REVIEW_')) {
                // Do not overwrite accepted observations or revoke a paid right on ambiguous evidence.
                // A disputed pending order cannot automatically grant until manually resolved.
                if ($row['state']==='PENDING' && !in_array($decision,['REVIEW_MISMATCH','REVIEW_PAYMENT_REUSED'],true)) $this->changeState($o,'PENDING','REVIEW');
            } else {
                $next=match($decision){'GRANT_ONCE'=>'APPROVED','KEEP_PENDING'=>'PENDING','REJECT'=>'REJECTED','CANCEL'=>'CANCELLED','REVOKE_REFUND'=>'REFUNDED','REVOKE_CHARGEBACK'=>'CHARGEBACK','OBSERVE'=>$row['state'],default=>throw new \RuntimeException('Unknown decision')};
                if ($binding===false) $this->one('INSERT INTO billing_payment_bindings (order_id,merchant,environment,payment_id,observed_at,observed_status,refunded_minor) VALUES (?,?,?,?,?,?,?)',[$o,$this->merchant,$this->environment,$payment->paymentId,$payment->observedAt,$payment->status,$payment->refundedMinor]);
                else $this->one('UPDATE billing_payment_bindings SET observed_at=?,observed_status=?,refunded_minor=? WHERE order_id=? AND payment_id=? AND observed_at=?',[$payment->observedAt,$payment->status,$payment->refundedMinor,$o,$payment->paymentId,self::number($binding['observed_at'])]);
                if ($decision==='GRANT_ONCE') {
                    // Duration starts at confirmed local processing, not a browser callback or an untrusted clock.
                    $until=$now+$quote['durationDays']*86400;
                    if ($until>253402300799) throw new \RuntimeException('Entitlement time out of range');
                    $this->one('INSERT INTO billing_entitlements (order_id,workspace_id,event_id,granted_at,expires_at,revoked_at) VALUES (?,?,?,?,?,NULL)',[$o,$w,$e,$now,$until]);
                } elseif (in_array($decision,['REVOKE_REFUND','REVOKE_CHARGEBACK'],true)) {
                    $revoked=$this->q('UPDATE billing_entitlements SET revoked_at=? WHERE order_id=? AND workspace_id=? AND event_id=? AND revoked_at IS NULL',[$now,$o,$w,$e])->rowCount();
                    if ($revoked>1 || ($row['state']==='APPROVED' && $revoked!==1)) throw new \RuntimeException('Entitlement revocation unconfirmed');
                    // Fence previously issued guest grants even if another entitlement remains active.
                    if ($revoked===1) {
                        $fenced=$this->q("UPDATE events SET lifecycle=IF(policy_version>=999999999999999999,'SUSPENDED',lifecycle),index_opt_in=IF(policy_version>=999999999999999999,0,index_opt_in),policy_version=IF(policy_version<999999999999999999,policy_version+1,policy_version) WHERE workspace_id=? AND id=?",[$w,$e])->rowCount();
                        // An already suspended, exhausted event can be unchanged; still revoke the paid right.
                        if ($fenced!==1 && ($fenced!==0 || $this->q("SELECT 1 FROM events WHERE workspace_id=? AND id=? AND lifecycle='SUSPENDED' AND index_opt_in=0 AND policy_version>=999999999999999999",[$w,$e])->fetchColumn()===false)) throw new \RuntimeException('Policy fence unconfirmed');
                    }
                }
                if ($next!==$row['state']) $this->changeState($o,$row['state'],$next);
            }
            $this->one('INSERT INTO billing_payment_ledger (order_id,observation_hash,payment_id,observed_at,observed_status,total_minor,refunded_minor,decision,received_at) VALUES (?,?,?,?,?,?,?,?,?)',[$o,$fingerprint,$payment->paymentId,$payment->observedAt,$payment->status,$payment->totalMinor,$payment->refundedMinor,$decision,$now]);
            return $this->finish($decision);
        } catch (\Throwable) {
            try {if ($this->pdo->inTransaction()) $this->pdo->rollBack();} catch (\Throwable) {}
            throw new \RuntimeException('Reconciliation not confirmed; inspect before retry');
        }
    }
    private function changeState(string $id,string $old,string $next): void
    { $this->one('UPDATE billing_orders SET state=? WHERE id=? AND state=?',[$next,$id,$old]); }
    private static function number(mixed $v): int
    {
        if ((!is_int($v)&&!is_string($v)) || !preg_match('/\A(?:0|[1-9][0-9]{0,12})\z/D',(string)$v)) throw new \RuntimeException('Invalid billing number');
        return (int)$v;
    }
    private function q(string $sql,#[\SensitiveParameter] array $params): \PDOStatement
    { $s=$this->pdo->prepare($sql);if (!$s->execute($params)) throw new \RuntimeException('Billing query unconfirmed');return $s; }
    private function one(string $sql,#[\SensitiveParameter] array $params): void
    { if ($this->q($sql,$params)->rowCount()!==1) throw new \RuntimeException('Billing write unconfirmed'); }
    private function finish(string $decision): string
    { if (!$this->pdo->commit()) throw new \RuntimeException('Commit unconfirmed');return $decision; }
}
