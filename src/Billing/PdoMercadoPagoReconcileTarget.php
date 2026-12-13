<?php
declare(strict_types=1);
namespace Celebritte\Billing;

/** No webhook-supplied workspace/event. Global immutable order ID resolves scope, reconciler rechecks it under lock. */
final class PdoMercadoPagoReconcileTarget implements MercadoPagoReconcileTarget
{
    private readonly PdoBillingReconciliation $reconciliation;
    public function __construct(private readonly \PDO $pdo,private readonly string $merchant,private readonly string $environment)
    {
        MercadoPago::numericId($merchant);$this->reconciliation=new PdoBillingReconciliation($pdo,$merchant,$environment,'AR','ARS');
    }
    public function apply(VerifiedPayment $payment):string
    {
        if($this->pdo->inTransaction())throw new \LogicException('Independent reconciliation required');
        if($payment->merchant!==$this->merchant||$payment->environment!==$this->environment||$payment->currency!=='ARS')return 'REVIEW_CONFIGURATION';
        if((int)$this->pdo->query('SELECT @@autocommit')->fetchColumn()!==1)throw new \RuntimeException('Lookup unavailable');
        $q=$this->pdo->prepare("SELECT LOWER(HEX(workspace_id)) AS workspace,LOWER(HEX(event_id)) AS event FROM billing_orders WHERE id=? AND merchant=? AND environment=? AND currency='ARS'");
        if(!$q->execute([hex2bin($payment->orderId),$this->merchant,$this->environment]))throw new \RuntimeException('Lookup unavailable');
        $row=$q->fetch(\PDO::FETCH_ASSOC);$q->closeCursor();
        if($row===false)return 'NOT_FOUND';
        return $this->reconciliation->apply($row['workspace'],$row['event'],$payment);
    }
}
