<?php
declare(strict_types=1);
namespace Celebritte\Billing;

/** Dedicated native PDO, immutable notification identity and fenced six-attempt leases. */
final class PdoMercadoPagoInbox implements MercadoPagoInbox
{
    public function __construct(private readonly \PDO $pdo,private readonly string $merchant,private readonly string $environment)
    {
        MercadoPago::numericId($merchant);
        if(!in_array($environment,['sandbox','production'],true)||$pdo->getAttribute(\PDO::ATTR_DRIVER_NAME)!=='mysql'||$pdo->getAttribute(\PDO::ATTR_ERRMODE)!==\PDO::ERRMODE_EXCEPTION||$pdo->getAttribute(\PDO::ATTR_EMULATE_PREPARES)||$pdo->getAttribute(\PDO::ATTR_PERSISTENT))throw new \InvalidArgumentException('Invalid inbox configuration');
    }
    public function accept(string $requestId,string $paymentId):bool
    {
        if(!preg_match('/\A[A-Za-z0-9_-]{1,128}\z/D',$requestId))throw new \InvalidArgumentException('Invalid request ID');
        MercadoPago::numericId($paymentId);$key=hash('sha256',$requestId,true);
        $this->independent();
        try{
            $this->begin();
            // The receiver must never have UPDATE on an immutable receipt identity.
            // A duplicate PK is the only tolerated statement failure; the locked read below proves replay.
            try{
                $insert=$this->q("INSERT INTO billing_provider_inbox(merchant,environment,receipt_key,payment_id,received_at,available_at) VALUES(?,?,?,?,UNIX_TIMESTAMP(),UNIX_TIMESTAMP())",[$this->merchant,$this->environment,$key,$paymentId]);
                if($insert->rowCount()!==1)throw new \RuntimeException('Receipt insert unconfirmed');
            }catch(\PDOException $duplicate){
                if((int)($duplicate->errorInfo[1]??0)!==1062||!$this->pdo->inTransaction())throw $duplicate;
            }
            $stored=$this->q('SELECT payment_id FROM billing_provider_inbox WHERE merchant=? AND environment=? AND receipt_key=? FOR UPDATE',[$this->merchant,$this->environment,$key])->fetchColumn();
            if(!is_string($stored))throw new \RuntimeException('Missing receipt');
            $this->commit();return hash_equals($stored,$paymentId);
        }catch(\Throwable){$this->fail();}
    }
    public function claim():?array
    {
        $this->independent();
        try{
            $this->begin();
            // Expired GET/reconciliation leases may retry; no non-idempotent provider POST occurs in this worker.
            $this->q("UPDATE billing_provider_inbox SET state='DEAD',outcome='ATTEMPTS_EXHAUSTED',lease_until=NULL WHERE merchant=? AND environment=? AND state='LEASED' AND attempts=6 AND lease_until<=UNIX_TIMESTAMP() ORDER BY lease_until LIMIT 100",[$this->merchant,$this->environment]);
            $this->q("UPDATE billing_provider_inbox SET state='PENDING',available_at=UNIX_TIMESTAMP(),lease_until=NULL WHERE merchant=? AND environment=? AND state='LEASED' AND attempts<6 AND lease_until<=UNIX_TIMESTAMP() ORDER BY lease_until LIMIT 100",[$this->merchant,$this->environment]);
            $row=$this->q("SELECT LOWER(HEX(receipt_key)) AS receipt,payment_id,attempts FROM billing_provider_inbox WHERE merchant=? AND environment=? AND state='PENDING' AND attempts<6 AND available_at<=UNIX_TIMESTAMP() ORDER BY available_at,receipt_key LIMIT 1 FOR UPDATE",[$this->merchant,$this->environment])->fetch(\PDO::FETCH_ASSOC);
            if($row===false){$this->commit();return null;}
            $key=$row['receipt'];$id=MercadoPago::numericId($row['payment_id']);$attempt=$row['attempts'];
            if(!is_string($key)||!preg_match('/\A[0-9a-f]{64}\z/D',$key)||(!is_int($attempt)&&!is_string($attempt))||!preg_match('/\A[0-5]\z/D',(string)$attempt))throw new \RuntimeException('Invalid inbox row');
            if($this->q("UPDATE billing_provider_inbox SET state='LEASED',attempts=attempts+1,available_at=NULL,lease_until=UNIX_TIMESTAMP()+120 WHERE merchant=? AND environment=? AND receipt_key=? AND state='PENDING' AND attempts=?",[$this->merchant,$this->environment,hex2bin($key),(int)$attempt])->rowCount()!==1)throw new \RuntimeException('Inbox claim unconfirmed');
            $this->commit();return ['key'=>$key,'paymentId'=>$id,'attempt'=>(int)$attempt+1];
        }catch(\Throwable){$this->fail();}
    }
    public function complete(string $key,int $attempt,string $outcome):bool
    {
        if(!preg_match('/\A[0-9a-f]{64}\z/D',$key)||$attempt<1||$attempt>6||!preg_match('/\A[A-Z][A-Z_]{1,39}\z/D',$outcome))throw new \InvalidArgumentException('Invalid completion');
        $this->independent();$retry=$outcome==='RETRY'&&$attempt<6;
        $state=$retry?'PENDING':($outcome==='RETRY'?'DEAD':'DONE');$saved=$retry?null:($outcome==='RETRY'?'ATTEMPTS_EXHAUSTED':$outcome);$delay=$retry?min(3600,30*(2**($attempt-1))):null;
        try{
            $this->begin();
            $changed=$this->q("UPDATE billing_provider_inbox SET state=?,outcome=?,available_at=UNIX_TIMESTAMP()+?,lease_until=NULL WHERE merchant=? AND environment=? AND receipt_key=? AND state='LEASED' AND attempts=? AND lease_until>UNIX_TIMESTAMP()",[$state,$saved,$delay,$this->merchant,$this->environment,hex2bin($key),$attempt])->rowCount();
            if($changed>1)throw new \RuntimeException('Invalid inbox completion');$this->commit();return $changed===1;
        }catch(\Throwable){$this->fail();}
    }
    private function independent():void{if($this->pdo->inTransaction())throw new \LogicException('Independent inbox transaction required');}
    private function begin():void{if((int)$this->pdo->query('SELECT @@autocommit')->fetchColumn()!==1||!$this->pdo->beginTransaction())throw new \RuntimeException('Inbox transaction unavailable');}
    private function q(string $sql,#[\SensitiveParameter] array $params):\PDOStatement{$s=$this->pdo->prepare($sql);if(!$s->execute($params))throw new \RuntimeException('Inbox query unavailable');return $s;}
    private function commit():void{if(!$this->pdo->commit())throw new \RuntimeException('Inbox commit unconfirmed');}
    private function fail():never{try{if($this->pdo->inTransaction())$this->pdo->rollBack();}catch(\Throwable){}throw new \RuntimeException('Inbox operation not confirmed');}
}
