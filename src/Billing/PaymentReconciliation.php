<?php
declare(strict_types=1);
namespace Celebritte\Billing;

/** Normalized state from a committed local order, not a browser callback. */
final readonly class BillingOrderState
{
    public function __construct(public string $id,public string $merchant,public string $environment,public string $currency,
        public int $totalMinor,public string $state='PENDING',public ?string $paymentId=null,public ?int $observedAt=null,
        public ?string $observedStatus=null,public ?int $refundedMinor=null)
    {
        PriceQuote::identifier($id);PaymentReconciliation::opaque($merchant);
        if ($paymentId!==null) PaymentReconciliation::opaque($paymentId);
        if (!in_array($environment,['sandbox','production'],true) || !preg_match('/\A[A-Z]{3}\z/D',$currency)
            || $totalMinor<1 || $totalMinor>PriceVersion::MAX_MINOR
            || !in_array($state,['PENDING','APPROVED','REJECTED','CANCELLED','EXPIRED','REFUNDED','CHARGEBACK','REVIEW'],true)
            || (($observedAt===null)!==($observedStatus===null)) || (($observedAt===null)!==($refundedMinor===null))
            || ($observedAt!==null && ($paymentId===null || $observedAt<1 || !PaymentReconciliation::known($observedStatus)
                || $refundedMinor<0 || $refundedMinor>$totalMinor))
            || (in_array($state,['APPROVED','REFUNDED','CHARGEBACK'],true) && $observedAt===null)
            || ($observedAt!==null && $state!=='REVIEW' && $observedStatus!==match($state){'EXPIRED'=>'pending',default=>strtolower($state)})
            || ($observedStatus==='refunded' && $refundedMinor!==$totalMinor)
            || (in_array($observedStatus,['pending','approved','rejected','cancelled'],true) && $refundedMinor!==0)) throw new \InvalidArgumentException('Invalid order snapshot');
    }
}

/** Only construct after authenticated provider lookup; observedAt is provider revision time, not receipt time. */
final readonly class VerifiedPayment
{
    public function __construct(public string $paymentId,public string $orderId,public string $merchant,public string $environment,
        public string $currency,public int $totalMinor,public int $refundedMinor,public string $status,public int $observedAt)
    {
        PaymentReconciliation::opaque($paymentId);PaymentReconciliation::opaque($merchant);PriceQuote::identifier($orderId);
        if (!in_array($environment,['sandbox','production'],true) || !preg_match('/\A[A-Z]{3}\z/D',$currency)
            || $totalMinor<1 || $totalMinor>PriceVersion::MAX_MINOR || $refundedMinor<0 || $refundedMinor>$totalMinor
            || !PaymentReconciliation::known($status) || $observedAt<1) throw new \InvalidArgumentException('Invalid payment snapshot');
    }
}

/** Pure decisions. REVIEW never grants rights or overwrites a committed payment by itself. */
final class PaymentReconciliation
{
    private const STATUSES=['pending','approved','rejected','cancelled','refunded','partial_refund','chargeback','unknown'];
    public static function known(?string $status): bool {return in_array($status,self::STATUSES,true);}
    public static function opaque(string $id): void {if (!preg_match('/\A[A-Za-z0-9_-]{1,128}\z/D',$id)) throw new \InvalidArgumentException('Invalid provider identifier');}

    /** Caller must lock the order and enforce provider-payment uniqueness, atomic ledger and entitlement writes. */
    public static function decide(BillingOrderState $order,VerifiedPayment $payment): string
    {
        if ($order->id!==$payment->orderId || $order->merchant!==$payment->merchant || $order->environment!==$payment->environment
            || $order->currency!==$payment->currency || $order->totalMinor!==$payment->totalMinor
            || ($order->paymentId!==null && $order->paymentId!==$payment->paymentId)) return 'REVIEW_MISMATCH';
        if ($order->observedAt!==null) {
            if ($payment->observedAt<$order->observedAt) return 'IGNORE_STALE';
            if ($payment->observedAt===$order->observedAt) return $payment->status===$order->observedStatus && $payment->refundedMinor===$order->refundedMinor?'NOOP':'REVIEW_CONFLICT';
            if ($payment->refundedMinor<$order->refundedMinor) return 'REVIEW_REGRESSION';
        }
        if ($payment->status==='unknown' || $payment->status==='partial_refund') return 'REVIEW_STATUS';
        if (($payment->status==='refunded' && $payment->refundedMinor!==$payment->totalMinor)
            || (!in_array($payment->status,['refunded','chargeback'],true) && $payment->refundedMinor!==0)) return 'REVIEW_STATUS';
        // A chargeback is terminal. A later full refund cannot silently erase it.
        if ($order->state==='CHARGEBACK') return $payment->status==='chargeback'?'OBSERVE':'REVIEW_REGRESSION';
        if ($order->state==='REFUNDED') return match($payment->status){'refunded'=>'OBSERVE','chargeback'=>'REVOKE_CHARGEBACK',default=>'REVIEW_REGRESSION'};
        if ($order->state==='REVIEW') return 'REVIEW_MANUAL';
        if ($payment->status==='chargeback') return 'REVOKE_CHARGEBACK';
        if ($payment->status==='refunded') return 'REVOKE_REFUND';
        if ($order->state==='APPROVED') return $payment->status==='approved'?'OBSERVE':'REVIEW_REGRESSION';
        if ($order->state!=='PENDING') {
            return strtolower($order->state)===$payment->status?'OBSERVE':'REVIEW_TERMINAL';
        }
        return match($payment->status){'approved'=>'GRANT_ONCE','pending'=>'KEEP_PENDING','rejected'=>'REJECT','cancelled'=>'CANCEL',default=>'REVIEW_STATUS'};
    }
}
