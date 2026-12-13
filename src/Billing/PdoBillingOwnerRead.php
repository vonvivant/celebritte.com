<?php
declare(strict_types=1);
namespace Celebritte\Billing;

/** Current-owner dashboard read, AR/ARS sandbox only. No payment credential or customer data. */
final class PdoBillingOwnerRead
{
    public function __construct(private readonly \PDO $pdo,private readonly string $merchant)
    {
        MercadoPago::numericId($merchant);
        if($pdo->getAttribute(\PDO::ATTR_DRIVER_NAME)!=='mysql'||$pdo->getAttribute(\PDO::ATTR_ERRMODE)!==\PDO::ERRMODE_EXCEPTION||$pdo->getAttribute(\PDO::ATTR_EMULATE_PREPARES)||$pdo->getAttribute(\PDO::ATTR_PERSISTENT))throw new \InvalidArgumentException('Dedicated native PDO required');
    }
    public function read(#[\SensitiveParameter] string $digest,string $workspace,string $event):?array
    {
        PriceQuote::identifier($workspace);PriceQuote::identifier($event);if(strlen($digest)!==32)throw new \InvalidArgumentException('Invalid session digest');
        if($this->pdo->inTransaction())throw new \LogicException('Independent billing snapshot required');
        $w=hex2bin($workspace);$e=hex2bin($event);
        try{
            if((int)$this->pdo->query('SELECT @@autocommit')->fetchColumn()!==1||$this->pdo->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ, READ ONLY')===false||!$this->pdo->beginTransaction())throw new \RuntimeException('Snapshot unavailable');
            $owner=$this->q("SELECT u.id FROM events e JOIN memberships m ON m.workspace_id=e.workspace_id AND m.user_id=e.owner_user_id JOIN users u ON u.id=m.user_id JOIN sessions s ON s.user_id=u.id WHERE e.workspace_id=? AND e.id=? AND s.token_digest=? AND e.lifecycle IN ('DRAFT','PUBLISHED','UNPUBLISHED') AND m.role='OWNER' AND m.state='ACTIVE' AND u.state='ACTIVE' AND u.email_verified_at IS NOT NULL AND s.revoked_at IS NULL AND s.expires_at>UTC_TIMESTAMP(6)",[$w,$e,$digest])->fetchColumn();
            if($owner===false)return $this->finish(null);
            if(!is_string($owner)||strlen($owner)!==16)throw new \RuntimeException('Invalid owner');
            $now=self::number($this->pdo->query('SELECT UNIX_TIMESTAMP()')->fetchColumn(),253402300799);
            $rows=$this->q("SELECT LOWER(HEX(id)) AS id,plan_code,base_minor,tax_bps,duration_days,valid_from,valid_until FROM billing_price_versions WHERE market='AR' AND currency='ARS' AND enabled=1 AND valid_from<=? AND valid_until>? ORDER BY plan_code,valid_from DESC LIMIT 51",[$now,$now])->fetchAll(\PDO::FETCH_ASSOC);
            if(count($rows)>50)throw new \RuntimeException('Too many price versions');
            $plans=[];
            foreach($rows as $row){
                PriceQuote::identifier($row['id']);$addons=[];
                $lines=$this->q('SELECT code,unit_minor,max_quantity FROM billing_price_addons WHERE price_version_id=? ORDER BY code LIMIT 51',[hex2bin($row['id'])])->fetchAll(\PDO::FETCH_ASSOC);
                if(count($lines)>50)throw new \RuntimeException('Too many addons');
                foreach($lines as $line){PriceQuote::code($line['code']);if(isset($addons[$line['code']]))throw new \RuntimeException('Duplicate addon');$addons[$line['code']]=['minor'=>self::number($line['unit_minor'],PriceVersion::MAX_MINOR),'max'=>self::number($line['max_quantity'],100)];}
                $v=new PriceVersion($row['id'],$row['plan_code'],'AR','ARS',self::number($row['base_minor'],PriceVersion::MAX_MINOR),self::number($row['tax_bps'],10000),self::number($row['duration_days'],3650),self::number($row['valid_from'],253402300799),self::number($row['valid_until'],253402300799),$addons);
                $plans[]=['id'=>$v->id,'plan'=>$v->plan,'baseMinor'=>$v->baseMinor,'taxBps'=>$v->taxBps,'durationDays'=>$v->durationDays,'validUntil'=>$v->validUntil,'addons'=>array_map(static fn(string $code,array $a)=>['code'=>$code,'unitMinor'=>$a['minor'],'max'=>$a['max']],array_keys($addons),array_values($addons))];
            }
            // Always include every open order, even if it is older than the recent terminal history.
            $open=$this->q("SELECT LOWER(HEX(id)) AS id,state,total_minor,quote_expires_at,created_at FROM billing_orders WHERE workspace_id=? AND event_id=? AND owner_user_id=? AND merchant=? AND environment='sandbox' AND currency='ARS' AND state IN ('DRAFT_ORDER','PENDING','REVIEW') ORDER BY created_at DESC,id DESC LIMIT 2",[$w,$e,$owner,$this->merchant])->fetchAll(\PDO::FETCH_ASSOC);
            if(count($open)>1)throw new \RuntimeException('Ambiguous open orders');
            $closed=$this->q("SELECT LOWER(HEX(id)) AS id,state,total_minor,quote_expires_at,created_at FROM billing_orders WHERE workspace_id=? AND event_id=? AND owner_user_id=? AND merchant=? AND environment='sandbox' AND currency='ARS' AND state NOT IN ('DRAFT_ORDER','PENDING','REVIEW') ORDER BY created_at DESC,id DESC LIMIT 50",[$w,$e,$owner,$this->merchant])->fetchAll(\PDO::FETCH_ASSOC);
            $orders=[];
            foreach([...$open,...$closed] as $row){
                PriceQuote::identifier($row['id']);
                if(!in_array($row['state'],['DRAFT_ORDER','PENDING','APPROVED','FREE_GRANTED','REJECTED','CANCELLED','EXPIRED','REFUNDED','CHARGEBACK','REVIEW'],true))throw new \RuntimeException('Invalid order state');
                $right=null;
                if(in_array($row['state'],['APPROVED','FREE_GRANTED'],true)){
                    $ent=$this->q('SELECT granted_at,expires_at,revoked_at FROM billing_entitlements WHERE order_id=? AND workspace_id=? AND event_id=?',[hex2bin($row['id']),$w,$e])->fetch(\PDO::FETCH_ASSOC);
                    if($ent===false)throw new \RuntimeException('Missing historical right');
                    $right=['grantedAt'=>self::number($ent['granted_at'],253402300799),'expiresAt'=>self::number($ent['expires_at'],253402300799),'revokedAt'=>$ent['revoked_at']===null?null:self::number($ent['revoked_at'],253402300799)];
                    if($right['grantedAt']<1||$right['expiresAt']<=$right['grantedAt']||($right['revokedAt']!==null&&$right['revokedAt']<$right['grantedAt']))throw new \RuntimeException('Invalid historical right');
                }
                $orders[]=['id'=>$row['id'],'state'=>$row['state'],'right'=>$right,'totalMinor'=>self::number($row['total_minor'],PriceVersion::MAX_MINOR),'expiresAt'=>self::number($row['quote_expires_at'],253402300799),'createdAt'=>self::number($row['created_at'],253402300799)];
            }
            return $this->finish(['currency'=>'ARS','asOf'=>$now,'plans'=>$plans,'orders'=>$orders]);
        }catch(\Throwable){try{if($this->pdo->inTransaction())$this->pdo->rollBack();}catch(\Throwable){}throw new \RuntimeException('Billing snapshot unavailable');}
    }
    private static function number(mixed $v,int $max):int{if((!is_int($v)&&!is_string($v))||!preg_match('/\A(?:0|[1-9][0-9]{0,12})\z/D',(string)$v)||(int)$v>$max)throw new \RuntimeException('Invalid billing number');return (int)$v;}
    private function q(string $sql,#[\SensitiveParameter] array $params):\PDOStatement{$s=$this->pdo->prepare($sql);if(!$s->execute($params))throw new \RuntimeException('Billing query failed');return $s;}
    private function finish(?array $out):?array{if(!$this->pdo->commit())throw new \RuntimeException('Billing snapshot unconfirmed');return $out;}
}
