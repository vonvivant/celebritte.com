<?php
declare(strict_types=1);
namespace Celebritte\Billing;

interface MercadoPagoInbox
{
    /** True only after durable acceptance or identical durable replay. */
    public function accept(string $requestId,string $paymentId): bool;
    public function claim(): ?array;
    public function complete(string $key,int $attempt,string $outcome): bool;
}
interface MercadoPagoReconcileTarget
{
    /** Resolve order scope internally, then use the existing transactional reconciler. */
    public function apply(VerifiedPayment $payment): string;
}

/** Read-only provider lookup + idempotent reconciliation. Retrying a GET never creates a charge. */
final class MercadoPagoInboxWorker
{
    public function __construct(private readonly MercadoPagoInbox $inbox,private readonly MercadoPago $provider,private readonly MercadoPagoReconcileTarget $target) {}
    public function once(): string
    {
        $job=$this->inbox->claim();if($job===null)return 'IDLE';
        $key=$job['key']??null;$attempt=$job['attempt']??null;$id=$job['paymentId']??null;
        if(!is_string($key)||!preg_match('/\A[0-9a-f]{64}\z/D',$key)||!is_int($attempt)||$attempt<1||$attempt>6||!is_string($id))throw new \RuntimeException('Invalid inbox lease');
        try{
            $payment=$this->provider->payment($id);
            $outcome=$this->target->apply($payment);
            if(!preg_match('/\A[A-Z][A-Z_]{1,39}\z/D',$outcome)||$outcome==='RETRY')throw new \RuntimeException('Invalid reconciliation result');
        }catch(\Throwable){$outcome='RETRY';}
        if(!$this->inbox->complete($key,$attempt,$outcome))return 'STALE_LEASE';
        return $outcome;
    }
}
