<?php
declare(strict_types=1);
namespace Celebritte\Event;

/** Private manual estimates only; never payment, balances or verified collections. */
final class OrganizerMoneyGoals
{
    public const MAX_VERSION=10000;
    private const EXPONENTS=['ARS'=>2,'BRL'=>2,'CLP'=>0,'COP'=>2,'MXN'=>2,'PEN'=>2,'PYG'=>0,'USD'=>2,'UYU'=>2];
    private const KEYS=['currency','fundTarget','fundDeclared','cardUnit','cardQuantity','cardDeclared','cardBasis'];

    public static function values(array $fields): array
    {
        if (count($fields)!==count(self::KEYS) || array_diff(self::KEYS,array_keys($fields))) throw new \InvalidArgumentException('Invalid money goal fields');
        $currency=$fields['currency'];
        if (!is_string($currency) || !isset(self::EXPONENTS[$currency]) || !in_array($fields['cardBasis'],['person','card','family'],true)) throw new \InvalidArgumentException('Invalid goal currency or unit');
        foreach (['fundDeclared','cardUnit','cardQuantity','cardDeclared'] as $key) if (!is_int($fields[$key])) throw new \InvalidArgumentException('Invalid goal amount');
        if ($fields['fundTarget']!==null && !is_int($fields['fundTarget'])) throw new \InvalidArgumentException('Invalid goal target');
        GoalProgress::fundraising($currency,$fields['fundTarget'],$fields['fundDeclared']);
        GoalProgress::weddingCards($currency,$fields['cardUnit'],$fields['cardQuantity'],$fields['cardDeclared']);
        return array_map(static fn($key)=>$fields[$key],self::KEYS);
    }

    /** Canonical owner read model; recompute derived amounts, never trust client calculations. */
    public static function projection(?array $fields,int $version): array
    {
        if ($version===0 && $fields===null) return ['version'=>'0','fields'=>null,'fundraising'=>null,'cards'=>null];
        if ($version<1 || $version>self::MAX_VERSION || $fields===null) throw new \InvalidArgumentException('Invalid goal version');
        [$currency,$target,$declared,$unit,$quantity,$covered,$basis]=self::values($fields);
        return ['version'=>(string)$version,'fields'=>array_combine(self::KEYS,[$currency,$target,$declared,$unit,$quantity,$covered,$basis]),
            'fundraising'=>GoalProgress::fundraising($currency,$target,$declared),
            'cards'=>GoalProgress::weddingCards($currency,$unit,$quantity,$covered)+['basis'=>$basis]];
    }
    public static function exponent(string $currency): int
    {
        return self::EXPONENTS[$currency]??throw new \InvalidArgumentException('Unsupported goal currency');
    }
}
