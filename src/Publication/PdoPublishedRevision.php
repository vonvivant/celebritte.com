<?php
declare(strict_types=1);
namespace Celebritte\Publication;

use Celebritte\Billing\PriceQuote;
use Celebritte\Studio\StudioProjectValidator;

/** Shared integrity boundary for an already-authorized immutable published revision. */
final class PdoPublishedRevision
{
    /** Caller owns a coherent transaction and must authorize the event first. */
    public static function read(\PDO $pdo,StudioProjectValidator $validator,string $workspace,string $event,string $revision,int $budget=StudioProjectValidator::MAX_BYTES):array
    {
        foreach ([$workspace,$event,$revision] as $id) PriceQuote::identifier($id);
        if (!$pdo->inTransaction()) throw new \LogicException('Published revision requires caller transaction');
        if ($budget<1||$budget>StudioProjectValidator::MAX_BYTES) throw new \InvalidArgumentException('Invalid published revision budget');
        // Bound the BLOB at SQL, and independently enforce bytes, hash and the canonical Studio contract.
        $sql='SELECT r.payload_hash,CASE WHEN OCTET_LENGTH(r.payload_json)<='.$budget.' THEN r.payload_json ELSE NULL END AS payload_json FROM event_publications p JOIN event_revisions r ON r.workspace_id=p.workspace_id AND r.event_id=p.event_id AND r.id=p.revision_id WHERE p.workspace_id=? AND p.event_id=? AND p.revision_id=? AND r.schema_version=1';
        $stmt=$pdo->prepare($sql);
        if (!$stmt->execute([hex2bin($workspace),hex2bin($event),hex2bin($revision)])) throw new \RuntimeException('Published revision unavailable');
        $row=$stmt->fetch(\PDO::FETCH_ASSOC);
        if ($row===false||!is_string($row['payload_json']??null)||!is_string($row['payload_hash']??null)||strlen($row['payload_hash'])!==32||strlen($row['payload_json'])>$budget||!hash_equals($row['payload_hash'],hash('sha256',$row['payload_json'],true))) throw new \RuntimeException('Invalid published revision');
        return ['project'=>$validator->publishedProjection($row['payload_json']),'bytes'=>strlen($row['payload_json'])];
    }
}
