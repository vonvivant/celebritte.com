<?php
declare(strict_types=1);
namespace Celebritte\Infrastructure;

/** Guards for an explicitly disposable, offline MariaDB exercise; never a runtime gate. */
final class MariaDbLab
{
    public const TABLES=['users','identities','workspaces','memberships','profiles','events','event_members','sessions','identity_tokens'];

    public static function target(string $database): void
    {
        if (preg_match('/\Acelebritte_lab_[0-9a-f]{16}\z/D',$database)!==1) {
            throw new \RuntimeException('Disposable lab database name required');
        }
    }

    public static function emptyApplication(array $counts): void
    {
        $expected=self::TABLES; sort($expected,SORT_STRING);
        $actual=array_keys($counts); sort($actual,SORT_STRING);
        if ($actual!==$expected) { throw new \RuntimeException('Incomplete lab inventory'); }
        foreach ($counts as $count) {
            if (!in_array($count,[0,'0'],true)) { throw new \RuntimeException('Lab application must be empty'); }
        }
    }

    /** A negative SQL case must fail for the expected server reason, not merely fail. */
    public static function expectError(callable $operation,int $serverCode): void
    {
        try { $operation(); }
        catch (\PDOException $e) {
            if (in_array($e->errorInfo[1]??null,[$serverCode,(string)$serverCode],true)) { return; }
            throw new \RuntimeException('Unexpected database rejection');
        }
        throw new \RuntimeException('Expected database rejection not observed');
    }
}
