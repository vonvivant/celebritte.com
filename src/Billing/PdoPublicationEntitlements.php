<?php
declare(strict_types=1);
namespace Celebritte\Billing;

/** A read primitive for coherent publication/guest transactions. No order state alone grants access. */
final class PdoPublicationEntitlements
{
    public function __construct(private readonly \PDO $pdo,private readonly string $merchant,private readonly string $environment)
    {
        PaymentReconciliation::opaque($merchant);
        if (!in_array($environment,['sandbox','production'],true)) throw new \InvalidArgumentException('Invalid entitlement environment');
        if ($pdo->getAttribute(\PDO::ATTR_DRIVER_NAME)!=='mysql' || $pdo->getAttribute(\PDO::ATTR_ERRMODE)!==\PDO::ERRMODE_EXCEPTION || $pdo->getAttribute(\PDO::ATTR_EMULATE_PREPARES) || $pdo->getAttribute(\PDO::ATTR_PERSISTENT)) throw new \RuntimeException('Dedicated native MySQL PDO required');
    }

    /** Caller supplies a trusted UTC database clock and owns the consistent transaction/event lock. */
    public function activeUntil(string $workspace,string $event,int $now): ?int
    {
        PriceQuote::identifier($workspace);PriceQuote::identifier($event);
        if ($now<1 || $now>253402300799) throw new \InvalidArgumentException('Invalid entitlement clock');
        if (!$this->pdo->inTransaction()) throw new \LogicException('Entitlement read requires caller transaction');
        try {
            $sql="SELECT MAX(r.expires_at) FROM billing_entitlements r JOIN billing_orders o ON o.id=r.order_id AND o.workspace_id=r.workspace_id AND o.event_id=r.event_id WHERE r.workspace_id=? AND r.event_id=? AND o.merchant=? AND o.environment=? AND r.revoked_at IS NULL AND r.granted_at<=? AND r.expires_at>? AND ((o.state='APPROVED' AND o.total_minor>0 AND EXISTS (SELECT 1 FROM billing_payment_bindings b WHERE b.order_id=o.id AND b.merchant=o.merchant AND b.environment=o.environment AND b.observed_status='approved' AND b.refunded_minor=0)) OR (o.state='FREE_GRANTED' AND o.total_minor=0 AND EXISTS (SELECT 1 FROM billing_free_grants g WHERE g.order_id=o.id AND g.workspace_id=o.workspace_id AND g.event_id=o.event_id AND g.owner_user_id=o.owner_user_id)))";
            $s=$this->pdo->prepare($sql);
            if (!$s->execute([hex2bin($workspace),hex2bin($event),$this->merchant,$this->environment,$now,$now])) throw new \RuntimeException('Entitlement read unavailable');
            $until=$s->fetchColumn();
            if ($until===null) return null;
            if ((!is_int($until)&&!is_string($until)) || !preg_match('/\A[1-9][0-9]{0,11}\z/D',(string)$until) || (int)$until<=$now || (int)$until>253402300799) throw new \RuntimeException('Invalid entitlement expiry');
            return (int)$until;
        } catch (\Throwable) { throw new \RuntimeException('Entitlement snapshot unavailable'); }
    }
}
