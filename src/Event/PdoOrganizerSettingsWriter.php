<?php
declare(strict_types=1);
namespace Celebritte\Event;

/** Event-scoped, owner-only settings replacement for draft schema 002. */
final class PdoOrganizerSettingsWriter
{
    public function __construct(private readonly \PDO $pdo)
    {
        if ($pdo->getAttribute(\PDO::ATTR_DRIVER_NAME)!=='mysql'
            || $pdo->getAttribute(\PDO::ATTR_ERRMODE)!==\PDO::ERRMODE_EXCEPTION
            || $pdo->getAttribute(\PDO::ATTR_EMULATE_PREPARES)
            || $pdo->getAttribute(\PDO::ATTR_PERSISTENT)) throw new \RuntimeException('Dedicated native MySQL PDO connection required');
    }

    /** One row per event; version zero means create, never upsert or delete. */
    public function edit(#[\SensitiveParameter] string $digest,string $workspace,string $event,string $id,string $operation,int $version,array $fields): string
    {
        if (strlen($digest)!==32 || $id!==$event || !preg_match('/\A[0-9a-f]{32}\z/D',$workspace) || !preg_match('/\A[0-9a-f]{32}\z/D',$event)) throw new \InvalidArgumentException('Invalid settings scope');
        if (!in_array($operation,['create','update'],true) || $version<0 || $version>=OrganizerSettings::MAX_VERSION || ($operation==='create'?$version!==0:$version===0)) throw new \InvalidArgumentException('Invalid settings mutation');
        $values=OrganizerSettings::values($fields);
        if ($this->pdo->inTransaction()) throw new \LogicException('Independent mutation transaction required');
        $scope=[hex2bin($workspace),hex2bin($event)];
        try {
            if ((int)$this->pdo->query('SELECT @@autocommit')->fetchColumn()!==1 || !$this->pdo->beginTransaction()) throw new \RuntimeException('Transaction unavailable');
            // Same owner/event lock as RSVP and content writers, with session revalidation.
            $authorized=$this->statement("SELECT 1 FROM events e JOIN users u ON u.id=e.owner_user_id JOIN memberships m ON m.workspace_id=e.workspace_id AND m.user_id=u.id JOIN sessions s ON s.user_id=u.id WHERE e.workspace_id=? AND e.id=? AND s.token_digest=? AND s.revoked_at IS NULL AND s.expires_at>UTC_TIMESTAMP(6) AND u.state='ACTIVE' AND u.email_verified_at IS NOT NULL AND m.state='ACTIVE' AND m.role='OWNER' AND e.lifecycle IN ('DRAFT','PUBLISHED','UNPUBLISHED') FOR UPDATE",[...$scope,$digest])->fetchColumn();
            if ($authorized!==1 && $authorized!=='1') return $this->finish('DENIED');
            $old=$this->statement('SELECT version FROM organizer_settings WHERE workspace_id=? AND event_id=? FOR UPDATE',$scope)->fetchColumn();
            if ($old!==false && ((!is_int($old) && !is_string($old)) || !preg_match('/\A[1-9][0-9]{0,17}\z/D',(string)$old))) throw new \RuntimeException('Invalid stored settings version');
            if ($operation==='create') {
                if ($old!==false) return $this->finish('CONFLICT');
                $result=$this->statement('INSERT INTO organizer_settings (workspace_id,event_id,guest_target,share_wishes,version) VALUES (?,?,?,?,1)',[...$scope,...$values]);
            } else {
                if ($old===false || (string)$old!==(string)$version) return $this->finish('CONFLICT');
                $result=$this->statement('UPDATE organizer_settings SET guest_target=?,share_wishes=?,version=version+1 WHERE workspace_id=? AND event_id=? AND version=?',[...$values,...$scope,$version]);
            }
            if ($result->rowCount()!==1) throw new \RuntimeException('Mutation not confirmed');
            return $this->finish($operation==='create'?'CREATED':'UPDATED');
        } catch (\Throwable) {
            try { if ($this->pdo->inTransaction()) $this->pdo->rollBack(); } catch (\Throwable) {}
            throw new \RuntimeException('Settings mutation not confirmed; reload before retry');
        }
    }

    private function statement(string $sql,#[\SensitiveParameter] array $parameters): \PDOStatement
    {
        $stmt=$this->pdo->prepare($sql);
        if (!$stmt->execute($parameters)) throw new \RuntimeException('Statement failed');
        return $stmt;
    }

    private function finish(string $result): string
    {
        if (!$this->pdo->commit()) throw new \RuntimeException('Commit not confirmed');
        return $result;
    }
}
