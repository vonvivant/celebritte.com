<?php
declare(strict_types=1);
namespace Celebritte\Billing;

/** Receipt table in draft 011; separate from accepted payment evidence. No entitlement mutations. */
final class PdoMercadoPagoPreferenceStore implements MercadoPagoPreferenceStore
{
    public function __construct(private readonly \PDO $pdo,private readonly string $merchant,private readonly string $environment)
    {
        MercadoPago::numericId($merchant);
        if(!in_array($environment,['sandbox','production'],true)||$pdo->getAttribute(\PDO::ATTR_DRIVER_NAME)!=='mysql'||$pdo->getAttribute(\PDO::ATTR_ERRMODE)!==\PDO::ERRMODE_EXCEPTION||$pdo->getAttribute(\PDO::ATTR_EMULATE_PREPARES)||$pdo->getAttribute(\PDO::ATTR_PERSISTENT))throw new \InvalidArgumentException('Invalid preference store configuration');
    }
    public function record(string $workspace,string $event,string $order,array $preference):void
    {
        [$w,$e,$o]=$this->scope($workspace,$event,$order);
        if (($preference['orderId']??null)!==$order||!is_string($preference['preferenceId']??null)||!preg_match('/\A[A-Za-z0-9_-]{1,128}\z/D',$preference['preferenceId']))throw new \InvalidArgumentException('Invalid preference receipt');
        $id=$preference['preferenceId'];$url=MercadoPago::checkoutUrl($preference['checkoutUrl']??null);
        try {
            $this->begin(false);
            if($this->q('SELECT id FROM events WHERE workspace_id=? AND id=? FOR UPDATE',[$w,$e])->fetchColumn()!==$e)throw new \RuntimeException('Order event unavailable');
            // Persist even after revocation or a racing webhook: an observed provider object must not be lost.
            $state=$this->q('SELECT state FROM billing_orders WHERE workspace_id=? AND event_id=? AND id=? AND merchant=? AND environment=? AND currency=? AND total_minor>0 FOR UPDATE',[$w,$e,$o,$this->merchant,$this->environment,'ARS'])->fetchColumn();
            if(!in_array($state,['PENDING','APPROVED','REJECTED','CANCELLED','EXPIRED','REFUNDED','CHARGEBACK','REVIEW'],true))throw new \RuntimeException('Unclaimed preference order');
            $prior=$this->q('SELECT preference_id,checkout_url FROM billing_provider_preferences WHERE order_id=? FOR UPDATE',[$o])->fetch(\PDO::FETCH_ASSOC);
            if($prior!==false){if($prior['preference_id']!==$id||$prior['checkout_url']!==$url)throw new \RuntimeException('Conflicting preference receipt');}
            else if($this->q('INSERT INTO billing_provider_preferences(order_id,merchant,environment,preference_id,checkout_url,recorded_at) VALUES(?,?,?,?,?,UNIX_TIMESTAMP())',[$o,$this->merchant,$this->environment,$id,$url])->rowCount()!==1)throw new \RuntimeException('Preference receipt not confirmed');
            $this->finish();
        }catch(\Throwable){$this->fail();}
    }
    public function read(#[\SensitiveParameter] string $digest,string $workspace,string $event,string $order):?array
    {
        [$w,$e,$o]=$this->scope($workspace,$event,$order);if(strlen($digest)!==32)throw new \InvalidArgumentException('Invalid session digest');
        try{
            $this->begin(true);
            $row=$this->q("SELECT p.preference_id,p.checkout_url FROM billing_orders b JOIN billing_provider_preferences p ON p.order_id=b.id AND p.merchant=b.merchant AND p.environment=b.environment JOIN events e ON e.workspace_id=b.workspace_id AND e.id=b.event_id AND e.owner_user_id=b.owner_user_id JOIN memberships m ON m.workspace_id=e.workspace_id AND m.user_id=e.owner_user_id JOIN users u ON u.id=m.user_id JOIN sessions s ON s.user_id=u.id WHERE b.workspace_id=? AND b.event_id=? AND b.id=? AND b.merchant=? AND b.environment=? AND b.currency='ARS' AND b.state='PENDING' AND b.quote_expires_at>UNIX_TIMESTAMP() AND e.lifecycle IN ('DRAFT','PUBLISHED','UNPUBLISHED') AND m.role='OWNER' AND m.state='ACTIVE' AND u.state='ACTIVE' AND u.email_verified_at IS NOT NULL AND s.token_digest=? AND s.revoked_at IS NULL AND s.expires_at>UTC_TIMESTAMP(6)",[$w,$e,$o,$this->merchant,$this->environment,$digest])->fetch(\PDO::FETCH_ASSOC);
            $out=null;
            if($row!==false){
                if(!is_string($row['preference_id'])||!preg_match('/\A[A-Za-z0-9_-]{1,128}\z/D',$row['preference_id']))throw new \RuntimeException('Invalid preference receipt');
                $out=['orderId'=>$order,'preferenceId'=>$row['preference_id'],'checkoutUrl'=>MercadoPago::checkoutUrl($row['checkout_url'])];
            }
            $this->finish();return $out;
        }catch(\Throwable){$this->fail();}
    }
    private function scope(string $workspace,string $event,string $order):array
    {foreach([$workspace,$event,$order] as $id)PriceQuote::identifier($id);if($this->pdo->inTransaction())throw new \LogicException('Independent preference transaction required');return array_map(hex2bin(...),[$workspace,$event,$order]);}
    private function begin(bool $read):void
    {if((int)$this->pdo->query('SELECT @@autocommit')->fetchColumn()!==1||($read&&$this->pdo->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ, READ ONLY')===false)||!$this->pdo->beginTransaction())throw new \RuntimeException('Preference transaction unavailable');}
    private function q(string $sql,#[\SensitiveParameter] array $params):\PDOStatement
    {$s=$this->pdo->prepare($sql);if(!$s->execute($params))throw new \RuntimeException('Preference query unavailable');return $s;}
    private function finish():void{if(!$this->pdo->commit())throw new \RuntimeException('Preference commit unconfirmed');}
    private function fail():never{try{if($this->pdo->inTransaction())$this->pdo->rollBack();}catch(\Throwable){}throw new \RuntimeException('Preference receipt unconfirmed; reconcile before retry');}
}
