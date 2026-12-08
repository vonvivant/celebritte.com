<?php
declare(strict_types=1);
namespace Celebritte\Infrastructure;

/** Narrow contracts for the initial schema and the dedicated login/logout account. */
final class SchemaSecurity
{
    public static function objects(array $counts): void
    {
        // Visibility of metadata is a separate operator prerequisite, not inferred from zeros.
        if (array_keys($counts)!==['triggers','routines','events','views']) { throw new \RuntimeException('Incomplete object inventory'); }
        foreach ($counts as $count) {
            if (!in_array($count,[0,'0'],true)) { throw new \RuntimeException('Unexpected schema object'); }
        }
    }

    public static function session(array $checks): void
    {
        if (array_keys($checks)!==['foreign_keys','checks','unique_keys']) { throw new \RuntimeException('Incomplete session checks'); }
        foreach ($checks as $check) {
            if (!in_array($check,[1,'1'],true)) { throw new \RuntimeException('Constraint checks disabled'); }
        }
    }

    /** Strict subset of MariaDB SHOW GRANTS, with no roles or broad/column-level grants. */
    public static function loginGrants(string $database,string $account,mixed $role,#[\SensitiveParameter] array $grants): void
    {
        if (preg_match('/\A[A-Za-z0-9_]{1,64}\z/D',$database)!==1
            || preg_match('/\A([A-Za-z0-9_]{1,80})@(localhost|127\.0\.0\.1)\z/D',$account,$m)!==1
            || $role!==null || !array_is_list($grants) || count($grants)<2 || count($grants)>3) {
            throw new \RuntimeException('Login account contract differs');
        }
        $principal='`'.$m[1].'`@`'.$m[2].'`';
        $suffix=' TO '.$principal;
        $expected=['sessions'=>['INSERT','SELECT','UPDATE'],'users'=>['SELECT']];
        $actual=[]; $usage=false;
        foreach ($grants as $grant) {
            if (!is_string($grant) || strlen($grant)>1024 || preg_match('/[\x00-\x1f\x7f]/',$grant)!==0) { throw new \RuntimeException('Unexpected grant metadata'); }
            // MariaDB can include a native-password verifier in USAGE. Never retain or log it.
            $base='GRANT USAGE ON *.*'.$suffix;
            if ($grant===$base || preg_match('/\A'.preg_quote($base,'/')." IDENTIFIED BY PASSWORD '\\*[0-9A-F]{40}'\z/D",$grant)===1) {
                if ($usage) { throw new \RuntimeException('Duplicate usage grant'); }
                $usage=true; continue;
            }
            if (!str_ends_with($grant,$suffix)) { throw new \RuntimeException('Unexpected grant principal or options'); }
            $body=substr($grant,0,-strlen($suffix));
            $pattern='/\AGRANT ([A-Z]+(?:, [A-Z]+)*) ON `'.preg_quote($database,'/').'`\.`(users|sessions)`\z/D';
            if (preg_match($pattern,$body,$parts)!==1 || isset($actual[$parts[2]])) { throw new \RuntimeException('Unexpected grant scope'); }
            $privileges=explode(', ',$parts[1]); sort($privileges,SORT_STRING);
            $actual[$parts[2]]=$privileges;
        }
        ksort($actual,SORT_STRING);
        if ($actual!==$expected) { throw new \RuntimeException('Login account grants differ'); }
    }
}
