<?php
declare(strict_types=1);
namespace Celebritte\Event;

/** Deployment-wide block for optional mail. Absence means no recorded suppression, not consent. */
final class PdoOrganizerMailSuppression
{
    public const MAX_VERSION=999999999999999999;
    public function __construct(private readonly \PDO $pdo)
    {
        if ($pdo->getAttribute(\PDO::ATTR_DRIVER_NAME)!=='mysql'||$pdo->getAttribute(\PDO::ATTR_ERRMODE)!==\PDO::ERRMODE_EXCEPTION||$pdo->getAttribute(\PDO::ATTR_EMULATE_PREPARES)||$pdo->getAttribute(\PDO::ATTR_PERSISTENT)) throw new \InvalidArgumentException('Dedicated native MySQL PDO required');
    }
    public static function digest(#[\SensitiveParameter] string $address):string
    {
        if (strlen($address)>254||preg_match('/\A[\x21-\x7e]+\z/D',$address)!==1||str_contains($address,'"')||str_contains($address,'\\')||filter_var($address,FILTER_VALIDATE_EMAIL)===false) throw new \InvalidArgumentException('Invalid mailbox');
        // Match identity's ASCII case-insensitive email key; never remove dots or plus tags.
        return hash('sha256',strtolower($address));
    }
    private static function key(#[\SensitiveParameter] string $digest):string
    {
        if (!preg_match('/\A[0-9a-f]{64}\z/D',$digest)) throw new \InvalidArgumentException('Invalid suppression key');
        return hex2bin($digest);
    }
    /** Latest committed read; cannot run against an older caller snapshot. */
    public function permits(#[\SensitiveParameter] string $address):bool
    {
        $s=$this->status(self::digest($address));
        return !$s['blocked'];
    }
    public function status(#[\SensitiveParameter] string $digest):array
    {
        $key=self::key($digest);$this->independent();
        return self::project($this->stmt('SELECT reason,blocked,version FROM organizer_mail_suppression WHERE email_digest=?',[$key])->fetch(\PDO::FETCH_ASSOC));
    }
    /** Trusted operator input only. Repeated blocks do not clear or weaken a complaint. */
    public function block(#[\SensitiveParameter] string $digest,string $reason):string
    {
        $key=self::key($digest);self::rank($reason);$this->independent();
        try {
            if (!$this->pdo->beginTransaction()) throw new \RuntimeException('Transaction unavailable');
            $row=self::project($this->stmt('SELECT reason,blocked,version FROM organizer_mail_suppression WHERE email_digest=? FOR UPDATE',[$key])->fetch(\PDO::FETCH_ASSOC));
            if ($row['blocked']&&self::rank($row['reason'])>=self::rank($reason)) return $this->finish('UNCHANGED');
            $v=(int)$row['version'];
            if ($v>=self::MAX_VERSION) throw new \RuntimeException('Suppression version exhausted');
            if ($v===0) $s=$this->stmt('INSERT INTO organizer_mail_suppression (email_digest,reason,blocked,version,changed_at) VALUES (?,?,1,1,UTC_TIMESTAMP(6))',[$key,$reason]);
            else $s=$this->stmt('UPDATE organizer_mail_suppression SET reason=?,blocked=1,version=version+1,changed_at=UTC_TIMESTAMP(6) WHERE email_digest=? AND version=?',[$reason,$key,$v]);
            if ($s->rowCount()!==1) throw new \RuntimeException('Suppression not confirmed');
            return $this->finish('BLOCKED');
        } catch (\Throwable) {$this->fail();}
    }
    /** Explicit review only, exact CAS. Complaint/hard-bounce never auto-clear or clear here. */
    public function release(#[\SensitiveParameter] string $digest,int $version):string
    {
        $key=self::key($digest);
        if ($version<1||$version>=self::MAX_VERSION-1) throw new \InvalidArgumentException('Invalid suppression version');
        $this->independent();
        try {
            if (!$this->pdo->beginTransaction()) throw new \RuntimeException('Transaction unavailable');
            $row=self::project($this->stmt('SELECT reason,blocked,version FROM organizer_mail_suppression WHERE email_digest=? FOR UPDATE',[$key])->fetch(\PDO::FETCH_ASSOC));
            if (!$row['blocked']||(int)$row['version']!==$version) return $this->finish('CONFLICT');
            if ($row['reason']!=='operator') return $this->finish('DENIED');
            $s=$this->stmt("UPDATE organizer_mail_suppression SET blocked=0,version=version+1,changed_at=UTC_TIMESTAMP(6) WHERE email_digest=? AND version=? AND blocked=1 AND reason='operator'",[$key,$version]);
            if ($s->rowCount()!==1) throw new \RuntimeException('Suppression not confirmed');
            return $this->finish('RELEASED');
        } catch (\Throwable) {$this->fail();}
    }
    private static function rank(mixed $reason):int
    {
        return match($reason){'operator'=>1,'unsubscribe'=>2,'hard_bounce'=>3,'complaint'=>4,default=>throw new \InvalidArgumentException('Invalid suppression reason')};
    }
    private static function project(mixed $row):array
    {
        if ($row===false) return ['reason'=>null,'blocked'=>false,'version'=>'0'];
        if (!is_array($row)||!in_array($row['blocked']??null,[0,1,'0','1'],true)) throw new \RuntimeException('Invalid suppression row');
        self::rank($row['reason']??null);
        $v=OwnerEvents::version($row['version']??null);
        if ((int)$row['blocked']===0&&$row['reason']!=='operator') throw new \RuntimeException('Invalid released suppression');
        return ['reason'=>$row['reason'],'blocked'=>(int)$row['blocked']===1,'version'=>(string)$v];
    }
    private function independent():void
    {
        if ($this->pdo->inTransaction()||(int)$this->pdo->query('SELECT @@autocommit')->fetchColumn()!==1) throw new \LogicException('Independent suppression operation required');
    }
    private function stmt(string $sql,#[\SensitiveParameter] array $p):\PDOStatement
    {$s=$this->pdo->prepare($sql);if (!$s->execute($p)) throw new \RuntimeException('Suppression statement failed');return $s;}
    private function finish(string $s):string
    {if (!$this->pdo->commit()) throw new \RuntimeException('Suppression commit unconfirmed');return $s;}
    private function fail():never
    {try {if ($this->pdo->inTransaction()) $this->pdo->rollBack();}catch(\Throwable){}throw new \RuntimeException('Suppression operation unconfirmed; inspect before retry');}
}
