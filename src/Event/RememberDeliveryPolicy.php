<?php
declare(strict_types=1);
namespace Celebritte\Event;

/** Recheck a materialized occurrence against current trusted state, never a browser projection. */
final class RememberDeliveryPolicy
{
    public const MARGIN_SECONDS=50;

    /** Current consent/version and rule/version are checked by the caller's scoped locked SQL. */
    public static function permits(array $occ,array $fields,?array $anchor,string $ruleCreated,string $consentEnabled,string $now):bool
    {
        foreach (['workspaceId','eventId','ruleId','occurrenceId'] as $k) OwnerEvents::id($occ[$k]??'');
        $ordinal=$occ['ordinal']??null;$version=$occ['ruleVersion']??null;
        if (!is_int($ordinal)||!is_int($version)||$version<1||$version>=RememberRule::MAX_VERSION
            ||!hash_equals(RememberOccurrence::id($occ['workspaceId'],$occ['eventId'],$occ['ruleId'],$ordinal),$occ['occurrenceId'])) throw new \InvalidArgumentException('Invalid materialized occurrence');
        foreach (['plannedAt','createdAt'] as $k) RememberOccurrence::clock($occ[$k]??'');
        RememberOccurrence::clock($ruleCreated);RememberOccurrence::clock($consentEnabled);$clock=RememberOccurrence::clock($now);
        if ($occ['createdAt']>$now||$ruleCreated>$now||$consentEnabled>$now||$occ['plannedAt']>$occ['createdAt']) throw new \InvalidArgumentException('Invalid occurrence chronology');
        $f=RememberRule::values($fields);
        $instant=null;
        if ($f['mode']==='relative') {
            if ($anchor===null) return false;
            if (!is_string($anchor['utc']??null)||!is_string($anchor['changedAt']??null)) throw new \InvalidArgumentException('Invalid current anchor');
            RememberOccurrence::clock($anchor['changedAt']);
            if ($anchor['changedAt']>$now) throw new \InvalidArgumentException('Future anchor mutation');
            $instant=$anchor['utc'];
            // Even an edit back to the old date invalidates an occurrence if the edit followed its due instant.
            if ($anchor['changedAt']>$occ['plannedAt']||$occ['anchorAt']!==$instant) return false;
        } elseif ($occ['anchorAt']!==null||$anchor!==null) return false;
        $future=$clock->modify('+'.self::MARGIN_SECONDS.' seconds')->format('Y-m-d H:i:s.u');
        $due=RememberOccurrence::due($occ['workspaceId'],$occ['eventId'],$occ['ruleId'],$version,$f,$instant,$ruleCreated,$consentEnabled,$future);
        foreach ($due??[] as $row) if ($row['ordinal']===$ordinal&&$row['plannedAt']===$occ['plannedAt']&&$occ['plannedAt']<=$now) return true;
        return false;
    }
}
