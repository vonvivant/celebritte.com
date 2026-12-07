<?php
declare(strict_types=1);
namespace Celebritte\Event;

/** Pure reporting math: no balances, payment orders, collections or authorization. */
final class GoalProgress
{
    private const MAX_MONEY = 1000000000000;
    private const MAX_GUESTS = 1000000;

    /** Confirmed people (including approved companions), not number of RSVP records. */
    public static function guests(?int $target, int $confirmed): array
    {
        self::bounded($confirmed,self::MAX_GUESTS);
        if ($target!==null) { self::positive($target,self::MAX_GUESTS); }
        return self::progress($target,$confirmed);
    }

    /** Monetary inputs are manually declared integer minor units in one event currency. */
    public static function fundraising(string $currency,?int $target,int $declared): array
    {
        self::currency($currency); self::bounded($declared,self::MAX_MONEY);
        if ($target!==null) { self::positive($target,self::MAX_MONEY); }
        return ['currency'=>$currency]+self::progress($target,$declared);
    }

    /** Wedding card reference amount times units; never a debt or an amount due from a guest. */
    public static function weddingCards(string $currency,int $unitAmount,int $quantity,int $declared): array
    {
        self::currency($currency); self::bounded($unitAmount,self::MAX_MONEY);
        self::bounded($quantity,self::MAX_GUESTS); self::bounded($declared,self::MAX_MONEY);
        if ($quantity!==0 && $unitAmount>intdiv(self::MAX_MONEY,$quantity)) { throw new \InvalidArgumentException('Goal amount exceeds limit'); }
        $target=$unitAmount*$quantity;
        return ['currency'=>$currency,'unitAmount'=>$unitAmount,'quantity'=>$quantity]+self::progress($target===0?null:$target,$declared);
    }

    private static function progress(?int $target,int $actual): array
    {
        // The bar is capped; preserve surplus separately and never divide by zero.
        return ['target'=>$target,'actual'=>$actual,'remaining'=>$target===null?null:max(0,$target-$actual),
            'surplus'=>$target===null?null:max(0,$actual-$target),
            'basisPoints'=>$target===null?null:intdiv(min($actual,$target)*10000,$target)];
    }
    private static function bounded(int $value,int $max): void
    {
        if ($value<0 || $value>$max) { throw new \InvalidArgumentException('Goal value outside limit'); }
    }
    private static function positive(int $value,int $max): void
    {
        self::bounded($value,$max);
        if ($value===0) { throw new \InvalidArgumentException('Goal target must be positive or disabled'); }
    }
    private static function currency(string $currency): void
    {
        // Syntax only: persistence must check supported currency and its minor-unit exponent.
        if (preg_match('/\A[A-Z]{3}\z/D',$currency)!==1) { throw new \InvalidArgumentException('Invalid currency code'); }
    }
}
