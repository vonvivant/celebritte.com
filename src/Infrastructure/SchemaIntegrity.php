<?php
declare(strict_types=1);
namespace Celebritte\Infrastructure;

/** Read-only contract for the CHECK constraints and completed ledger of migration 001. */
final class SchemaIntegrity
{
    private const NAME='001_identity_tenancy.sql';
    private const SHA256='4468a4e35610721c22e2fa866ba0bbc98c9f58f9fdb4f19dccbe7cd3bfdd0a04';

    public static function verify(array $checks,array $ledger,array $inventory): void
    {
        // Never accept an APPLIED row for arbitrary local bytes or an unreviewed migration.
        if ($inventory!==[self::NAME=>self::SHA256]) { throw new \RuntimeException('Unreviewed migration inventory'); }
        $seen=[];
        foreach ($checks as $row) {
            $table=$row['table_name']??null; $name=$row['constraint_name']??null; $clause=$row['check_clause']??null;
            if (!in_array($table,['sessions','identity_tokens'],true) || isset($seen[$table])
                || !is_string($name) || $name==='' || strlen($name)>256 || preg_match('/[\x00-\x1f\x7f]/',$name)!==0
                || !is_string($clause) || !self::expiryClause($clause)) { throw new \RuntimeException('Unexpected CHECK metadata'); }
            $seen[$table]=true;
        }
        if (count($seen)!==2) { throw new \RuntimeException('Incomplete CHECK inventory'); }
        if (!array_is_list($ledger) || count($ledger)!==1 || !is_array($ledger[0])) { throw new \RuntimeException('Unexpected ledger inventory'); }
        $row=$ledger[0];
        if (($row['name']??null)!==self::NAME || ($row['sha256']??null)!==self::SHA256 || ($row['state']??null)!=='APPLIED'
            || !self::timestamp($row['started_at']??null) || !self::timestamp($row['finished_at']??null)
            || strcmp($row['finished_at'],$row['started_at'])<0) { throw new \RuntimeException('Migration ledger not confirmed'); }
    }

    private static function expiryClause(string $clause): bool
    {
        // Only allow whitespace, balanced outer parentheses and optional identifier quoting.
        // Do not try to normalize arbitrary SQL into an equivalent expression.
        if (strlen($clause)>256) { return false; }
        $clause=trim($clause," \t\r\n");
        while (str_starts_with($clause,'(') && str_ends_with($clause,')')) {
            $clause=trim(substr($clause,1,-1)," \t\r\n");
        }
        return preg_match('/\A(?:`expires_at`|expires_at)[ \t\r\n]*>[ \t\r\n]*(?:`created_at`|created_at)\z/D',$clause)===1;
    }

    private static function timestamp(mixed $value): bool
    {
        if (!is_string($value) || preg_match('/\A([1-9][0-9]{3})-([0-9]{2})-([0-9]{2}) ([0-9]{2}):([0-9]{2}):([0-9]{2})\.[0-9]{6}\z/D',$value,$m)!==1) { return false; }
        return checkdate((int)$m[2],(int)$m[3],(int)$m[1]) && (int)$m[4]<24 && (int)$m[5]<60 && (int)$m[6]<60;
    }
}
