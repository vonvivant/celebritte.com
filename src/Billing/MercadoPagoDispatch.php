<?php
declare(strict_types=1);
namespace Celebritte\Billing;

interface MercadoPagoPreferenceStore
{
    public function record(string $workspace,string $event,string $order,array $preference): void;
    public function read(string $digest,string $workspace,string $event,string $order): ?array;
}

/** No HTTP exposure. Claim, provider I/O, commit receipt and current-owner read are separate boundaries. */
final class MercadoPagoDispatch
{
    public function __construct(private readonly BillingDispatchClaim $claims,private readonly MercadoPago $provider,private readonly MercadoPagoPreferenceStore $store) {}
    public function start(#[\SensitiveParameter] string $digest,string $workspace,string $event,string $order,int $now):array
    {
        foreach ([$workspace,$event,$order] as $id) PriceQuote::identifier($id);
        if(strlen($digest)!==32||$now<1||$now>253402300799)throw new \InvalidArgumentException('Invalid dispatch request');
        $claim=$this->claims->claim($digest,$workspace,$event,$order);
        if (($claim['result']??null)==='RECONCILE') return $this->existing($digest,$workspace,$event,$order);
        if (($claim['result']??null)!=='CLAIMED') return ['result'=>$claim['result']??'RECONCILE'];
        if (($claim['orderId']??null)!==$order||($claim['quote']['workspaceId']??null)!==$workspace||($claim['quote']['eventId']??null)!==$event)throw new \RuntimeException('Dispatch claim scope mismatch');
        try {
            $preference=$this->provider->createPreference($claim,$now);
            $this->store->record($workspace,$event,$order,$preference);
            return $this->existing($digest,$workspace,$event,$order);
        } catch (\Throwable) {return ['result'=>'RECONCILE'];}
    }
    private function existing(#[\SensitiveParameter] string $digest,string $workspace,string $event,string $order):array
    {
        // Never return an unpersisted URL, even if a provider POST was successful.
        $p=$this->store->read($digest,$workspace,$event,$order);
        if ($p===null) return ['result'=>'RECONCILE'];
        if (($p['orderId']??null)!==$order||!is_string($p['preferenceId']??null)||!preg_match('/\A[A-Za-z0-9_-]{1,128}\z/D',$p['preferenceId']))throw new \RuntimeException('Invalid preference receipt');
        return ['result'=>'READY','orderId'=>$order,'preferenceId'=>$p['preferenceId'],'checkoutUrl'=>MercadoPago::checkoutUrl($p['checkoutUrl']??null)];
    }
}
