<?php
declare(strict_types=1);
namespace Celebritte\Billing;

/** Server-resolved immutable price version. Never hydrate terms from checkout input. */
final readonly class PriceVersion
{
    public const MAX_MINOR=1000000000000;
    public function __construct(public string $id,public string $plan,public string $market,public string $currency,
        public int $baseMinor,public int $taxBps,public int $durationDays,public int $validFrom,public int $validUntil,
        public array $addons=[])
    {
        PriceQuote::identifier($id);PriceQuote::code($plan);
        if (!preg_match('/\A[A-Z]{2}\z/D',$market) || !preg_match('/\A[A-Z]{3}\z/D',$currency)
            || $baseMinor<0 || $baseMinor>self::MAX_MINOR || $taxBps<0 || $taxBps>10000 || $durationDays<1 || $durationDays>3650
            || $validFrom<1 || $validUntil<=$validFrom || $validUntil>253402300799 || count($addons)>50) throw new \InvalidArgumentException('Invalid price version');
        foreach ($addons as $code=>$terms) {
            if (!is_string($code)) throw new \InvalidArgumentException('Invalid add-on code');
            PriceQuote::code($code);
            if (!is_array($terms) || count($terms)!==2 || !is_int($terms['minor']??null) || $terms['minor']<0 || $terms['minor']>self::MAX_MINOR
                || !is_int($terms['max']??null) || $terms['max']<1 || $terms['max']>100) throw new \InvalidArgumentException('Invalid add-on terms');
        }
    }
}

/** Terms already resolved and eligible under server policy. Consumption/reservation belongs to the transaction. */
final readonly class CouponTerms
{
    public function __construct(public string $id,public string $priceVersion,public string $kind,public int $value,public int $expiresAt)
    {
        PriceQuote::identifier($id);PriceQuote::identifier($priceVersion);
        if (!in_array($kind,['fixed','percent'],true) || $value<1 || $value>($kind==='percent'?10000:PriceVersion::MAX_MINOR)
            || $expiresAt<1 || $expiresAt>253402300799) throw new \InvalidArgumentException('Invalid coupon terms');
    }
}

/** An exact quote snapshot, not a payment, order, coupon reservation or publication entitlement. */
final readonly class PriceQuote
{
    private function __construct(public array $snapshot) {}

    public static function calculate(string $workspace,string $event,PriceVersion $price,array $selection,int $now,
        ?CouponTerms $coupon=null,bool $allowFree=false): self
    {
        self::identifier($workspace);self::identifier($event);
        if ($now<$price->validFrom || $now>=$price->validUntil || count($selection)>50) throw new \InvalidArgumentException('Inactive price or invalid selection');
        $subtotal=$price->baseMinor;$items=[];
        ksort($selection,SORT_STRING);
        foreach ($selection as $code=>$quantity) {
            if (!is_string($code) || !isset($price->addons[$code]) || !is_int($quantity) || $quantity<1 || $quantity>$price->addons[$code]['max']) throw new \InvalidArgumentException('Invalid add-on selection');
            $unit=$price->addons[$code]['minor'];$line=$unit*$quantity;
            $subtotal=self::bounded($subtotal+$line);
            $items[]=['code'=>$code,'quantity'=>$quantity,'unitMinor'=>$unit,'lineMinor'=>$line];
        }
        $expires=min($now+900,$price->validUntil);$discount=0;
        if ($coupon!==null) {
            if ($coupon->priceVersion!==$price->id || $coupon->expiresAt<=$now) throw new \InvalidArgumentException('Ineligible coupon');
            $expires=min($expires,$coupon->expiresAt);
            $discount=$coupon->kind==='fixed'?$coupon->value:self::basisPoints($subtotal,$coupon->value);
            if ($discount>$subtotal) throw new \InvalidArgumentException('Discount exceeds subtotal');
        }
        $net=$subtotal-$discount;$tax=self::basisPoints($net,$price->taxBps);$total=self::bounded($net+$tax);
        if ($total===0 && !$allowFree) throw new \InvalidArgumentException('Free publication not authorized');
        return new self(['workspaceId'=>$workspace,'eventId'=>$event,'priceVersionId'=>$price->id,'plan'=>$price->plan,
            'market'=>$price->market,'currency'=>$price->currency,'durationDays'=>$price->durationDays,'baseMinor'=>$price->baseMinor,
            'addons'=>$items,'subtotalMinor'=>$subtotal,'couponId'=>$coupon?->id,'couponKind'=>$coupon?->kind,'couponValue'=>$coupon?->value,
            'discountMinor'=>$discount,'netMinor'=>$net,'taxBps'=>$price->taxBps,'taxMinor'=>$tax,'totalMinor'=>$total,
            'free'=>$total===0,'issuedAt'=>$now,'expiresAt'=>$expires]);
    }

    public function isCurrent(int $now): bool {return $now>=$this->snapshot['issuedAt'] && $now<$this->snapshot['expiresAt'];}
    public static function identifier(string $id): void {if (!preg_match('/\A[0-9a-f]{32}\z/D',$id)) throw new \InvalidArgumentException('Invalid billing identifier');}
    public static function code(string $code): void {if (!preg_match('/\A[a-z][a-z0-9-]{0,47}\z/D',$code)) throw new \InvalidArgumentException('Invalid billing code');}
    private static function bounded(int $minor): int {if ($minor<0 || $minor>PriceVersion::MAX_MINOR) throw new \InvalidArgumentException('Amount exceeds budget');return $minor;}
    // Round half-up in minor units, after discount; bounded operands fit signed 64-bit integers.
    private static function basisPoints(int $minor,int $bps): int {return intdiv($minor*$bps+5000,10000);}
}
