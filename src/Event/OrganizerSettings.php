<?php
declare(strict_types=1);
namespace Celebritte\Event;

/** Owner reporting preferences only; storing shareWishes never grants guest access. */
final class OrganizerSettings
{
    public const MAX_VERSION=999999999999999999;

    /** Validate a complete typed replacement, not an arbitrary partial update. */
    public static function values(array $fields): array
    {
        if (count($fields)!==2 || !array_key_exists('guestTarget',$fields) || !array_key_exists('shareWishes',$fields)) throw new \InvalidArgumentException('Invalid settings fields');
        $target=$fields['guestTarget']; $share=$fields['shareWishes'];
        if (($target!==null && (!is_int($target) || $target<1 || $target>1000000)) || !is_bool($share)) throw new \InvalidArgumentException('Invalid settings values');
        return [$target,(int)$share];
    }

    /** Absent row is version 0 with private defaults; a stored row has a positive version. */
    public static function projection(array $fields,int $version): array
    {
        [$target,$share]=self::values($fields);
        if ($version<0 || $version>self::MAX_VERSION || ($version===0 && ($target!==null || $share!==0))) throw new \InvalidArgumentException('Invalid settings version');
        return ['guestTarget'=>$target,'shareWishes'=>$share===1,'version'=>(string)$version];
    }
}
