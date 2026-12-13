<?php
declare(strict_types=1);
namespace Celebritte\Admin;

use Celebritte\Billing\{PriceQuote,CouponTerms};

final readonly class AdminCoupon
{
    public function __construct(public string $id,public string $price,public string $kind,public int $value,public int $expiresAt,public int $maxUses)
    {
        new CouponTerms($id,$price,$kind,$value,$expiresAt);
        if($maxUses<1||$maxUses>1000000)throw new \InvalidArgumentException('Invalid coupon quota');
    }
}
final readonly class AdminFreeCampaign
{
    public function __construct(public string $id,public string $price,public int $validFrom,public int $validUntil,public int $maxGrants,public int $maxPerWorkspace)
    {
        PriceQuote::identifier($id);PriceQuote::identifier($price);
        if($validFrom<1||$validUntil<=$validFrom||$validUntil>253402300799||$maxGrants<1||$maxGrants>1000000||$maxPerWorkspace<1||$maxPerWorkspace>$maxGrants)throw new \InvalidArgumentException('Invalid free campaign');
    }
}
final class AdminOfferTerms
{
    public static function version(string $v):int
    {if(!preg_match('/\A[1-9][0-9]{0,17}\z/D',$v))throw new \InvalidArgumentException('Invalid offer version');return (int)$v;}
    public static function reason(string $v):void
    {if(strlen($v)<3||strlen($v)>240||trim($v)!==$v||preg_match('//u',$v)!==1||preg_match('/[\x00-\x1f\x7f]/',$v))throw new \InvalidArgumentException('Invalid audit reason');}
    public static function within(int $from,int $until,int $priceFrom,int $priceUntil):bool
    {return $from>=$priceFrom&&$until<=$priceUntil&&$from<$until;}
    public static function overlaps(int $a,int $b,int $c,int $d):bool{return $a<$d&&$b>$c;}
}
