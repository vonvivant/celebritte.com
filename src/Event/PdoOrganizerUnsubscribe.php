<?php
declare(strict_types=1);
namespace Celebritte\Event;

use Celebritte\Identity\Credentials;

interface OrganizerUnsubscribeIssuer
{
    public function issue(#[\SensitiveParameter] string $address):string;
}

interface OrganizerUnsubscribeBackend
{
    public function unsubscribe(#[\SensitiveParameter] string $token):void;
}

/** Revocation-only capability; reusable until expiry to make a lost HTTP reply harmless. */
final class PdoOrganizerUnsubscribe implements OrganizerUnsubscribeBackend,OrganizerUnsubscribeIssuer
{
    public const TTL_DAYS=90;
    private readonly PdoOrganizerMailSuppression $suppression;
    public function __construct(private readonly \PDO $pdo)
    {
        $this->suppression=new PdoOrganizerMailSuppression($pdo);
    }
    /** Trusted issuer only. No address or token may be logged; no user-controlled destination. */
    public function issue(#[\SensitiveParameter] string $address):string
    {
        $key=hex2bin(PdoOrganizerMailSuppression::digest($address));$this->independent();
        $token=Credentials::issueToken();
        $s=$this->stmt('INSERT INTO organizer_mail_unsubscribe_tokens (token_digest,email_digest,issued_at,expires_at) VALUES (?,?,UTC_TIMESTAMP(6),UTC_TIMESTAMP(6)+INTERVAL 90 DAY)',[Credentials::tokenDigest($token),$key]);
        if ($s->rowCount()!==1) throw new \RuntimeException('Unsubscribe issuance not confirmed');
        return $token;
    }
    /** Missing and expired capabilities are no-ops. The public response never reveals address or token state. */
    public function unsubscribe(#[\SensitiveParameter] string $token):void
    {
        $key=Credentials::tokenDigest($token);$this->independent();
        // A revocation cannot grant access. An already authorized lookup may finish blocking after expiry.
        $digest=$this->stmt('SELECT LOWER(HEX(email_digest)) FROM organizer_mail_unsubscribe_tokens WHERE token_digest=? AND issued_at<=UTC_TIMESTAMP(6) AND expires_at>UTC_TIMESTAMP(6)',[$key])->fetchColumn();
        if ($digest===false) return;
        if (!is_string($digest)||!preg_match('/\A[0-9a-f]{64}\z/D',$digest)) throw new \RuntimeException('Invalid unsubscribe binding');
        $this->suppression->block($digest,'unsubscribe');
    }
    /** Retention of expired capabilities, not deletion of suppression decisions. */
    public function purgeExpired(int $limit=500):int
    {
        if ($limit<1||$limit>1000) throw new \InvalidArgumentException('Invalid purge limit');
        $this->independent();
        return $this->stmt('DELETE FROM organizer_mail_unsubscribe_tokens WHERE expires_at<=UTC_TIMESTAMP(6) ORDER BY expires_at,token_digest LIMIT '.$limit,[])->rowCount();
    }
    private function independent():void
    {
        if ($this->pdo->inTransaction()||(int)$this->pdo->query('SELECT @@autocommit')->fetchColumn()!==1) throw new \LogicException('Independent unsubscribe operation required');
    }
    private function stmt(string $sql,#[\SensitiveParameter] array $p):\PDOStatement
    {
        $s=$this->pdo->prepare($sql);if (!$s->execute($p)) throw new \RuntimeException('Unsubscribe statement failed');return $s;
    }
}
