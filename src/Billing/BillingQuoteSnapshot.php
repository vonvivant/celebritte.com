<?php
declare(strict_types=1);
namespace Celebritte\Billing;

/** Revalidate the entire immutable quote before dispatch, not merely its stored checksum. */
final class BillingQuoteSnapshot
{
    public static function decode(#[\SensitiveParameter] string $json,#[\SensitiveParameter] string $hash,string $workspace,string $event,string $priceId,?string $couponId,string $market,string $currency,int $total,int $issued,int $expires): array
    {
        if (strlen($json)>16384 || strlen($hash)!==32 || !hash_equals($hash,hash('sha256',$json,true))) throw new \InvalidArgumentException('Invalid quote checksum');
        $q=json_decode($json,true,16,JSON_THROW_ON_ERROR);
        if (!is_array($q) || ($q['workspaceId']??null)!==$workspace || ($q['eventId']??null)!==$event || ($q['priceVersionId']??null)!==$priceId || !array_key_exists('couponId',$q) || $q['couponId']!==$couponId || ($q['market']??null)!==$market || ($q['currency']??null)!==$currency || ($q['totalMinor']??null)!==$total || ($q['issuedAt']??null)!==$issued || ($q['expiresAt']??null)!==$expires) throw new \InvalidArgumentException('Quote scope mismatch');
        foreach (['baseMinor','taxBps','durationDays'] as $key) if (!is_int($q[$key]??null)) throw new \InvalidArgumentException('Invalid quote terms');
        if (!is_string($q['plan']??null) || !is_array($q['addons']??null) || !array_is_list($q['addons']) || count($q['addons'])>50) throw new \InvalidArgumentException('Invalid quote terms');
        $addons=[];$selection=[];
        foreach ($q['addons'] as $line) {
            if (!is_array($line) || !is_string($line['code']??null) || isset($addons[$line['code']]) || !is_int($line['unitMinor']??null) || !is_int($line['quantity']??null)) throw new \InvalidArgumentException('Invalid quote line');
            $code=$line['code'];$addons[$code]=['minor'=>$line['unitMinor'],'max'=>$line['quantity']];$selection[$code]=$line['quantity'];
        }
        // Historical terms, not a fresh price lookup. The stored expiry must be achievable under the original TTL.
        $price=new PriceVersion($priceId,$q['plan'],$market,$currency,$q['baseMinor'],$q['taxBps'],$q['durationDays'],$issued,$expires,$addons);
        $coupon=null;
        if ($couponId!==null) {
            if (!is_string($q['couponKind']??null) || !is_int($q['couponValue']??null)) throw new \InvalidArgumentException('Invalid quote coupon');
            $coupon=new CouponTerms($couponId,$priceId,$q['couponKind'],$q['couponValue'],$expires);
        }
        $canonical=PriceQuote::calculate($workspace,$event,$price,$selection,$issued,$coupon,$total===0)->snapshot;
        // Exact shape, types, ordering and canonical bytes; unknown or duplicated JSON keys are rejected.
        if ($q!==$canonical || $json!==json_encode($canonical,JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES)) throw new \InvalidArgumentException('Noncanonical quote snapshot');
        return $canonical;
    }
}
