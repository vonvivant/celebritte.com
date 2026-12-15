<?php
declare(strict_types=1);
namespace Celebritte\Billing;

/** Local order creation only, using draft 005. No payment, publication or public HTTP side effects. */
final class PdoBillingCheckout
{
    public function __construct(private readonly \PDO $pdo,private readonly string $merchant,private readonly string $environment,
        private readonly string $market,private readonly string $currency,private readonly bool $allowFree=false,private readonly ?PdoFreeCampaignSelector $freeCampaigns=null)
    {
        if($freeCampaigns!==null&&(!$allowFree||!$freeCampaigns->connectionIs($pdo)))throw new \InvalidArgumentException('Free selector requires shared transaction');
        PaymentReconciliation::opaque($merchant);
        if (!in_array($environment,['sandbox','production'],true) || !preg_match('/\A[A-Z]{2}\z/D',$market) || !preg_match('/\A[A-Z]{3}\z/D',$currency)) throw new \InvalidArgumentException('Invalid checkout configuration');
        if ($pdo->getAttribute(\PDO::ATTR_DRIVER_NAME)!=='mysql' || $pdo->getAttribute(\PDO::ATTR_ERRMODE)!==\PDO::ERRMODE_EXCEPTION || $pdo->getAttribute(\PDO::ATTR_EMULATE_PREPARES) || $pdo->getAttribute(\PDO::ATTR_PERSISTENT)) throw new \RuntimeException('Dedicated native MySQL PDO required');
    }

    public function create(#[\SensitiveParameter] string $digest,string $workspace,string $event,string $requestKey,string $priceId,array $selection,?string $couponId=null): array
    {
        foreach ([$workspace,$event,$requestKey,$priceId] as $id) PriceQuote::identifier($id);
        if ($couponId!==null) PriceQuote::identifier($couponId);
        if (strlen($digest)!==32 || count($selection)>50) throw new \InvalidArgumentException('Invalid checkout input');
        foreach ($selection as $code=>$qty) {
            if (!is_string($code) || !is_int($qty) || $qty<1 || $qty>100) throw new \InvalidArgumentException('Invalid add-on selection');
            PriceQuote::code($code);
        }
        ksort($selection,SORT_STRING);
        $fingerprint=hash('sha256',json_encode([$priceId,$selection,$couponId,$this->merchant,$this->environment,$this->market,$this->currency],JSON_THROW_ON_ERROR),true);
        [$w,$e,$request,$price]=array_map(hex2bin(...),[$workspace,$event,$requestKey,$priceId]);$coupon=$couponId===null?null:hex2bin($couponId);
        if ($this->pdo->inTransaction()) throw new \LogicException('Independent checkout transaction required');
        try {
            // Only this transaction uses READ COMMITTED. The locked event serializes its orders,
            // while explicit price/coupon/campaign locks and unique request keys protect shared resources.
            // Avoid next-key locks on missing order ranges of unrelated tenants under REPEATABLE READ.
            if ((int)$this->pdo->query('SELECT @@autocommit')->fetchColumn()!==1 || $this->pdo->exec('SET TRANSACTION ISOLATION LEVEL READ COMMITTED')===false || !$this->pdo->beginTransaction()) throw new \RuntimeException('Checkout transaction unavailable');
            // Lock current account, session, membership and event before any order/coupon mutation.
            $owner=$this->owner($digest,$w,$e,false);
            if ($owner===false) return $this->finish(['result'=>'DENIED']);
            if (!is_string($owner) || strlen($owner)!==16) throw new \RuntimeException('Invalid owner snapshot');
            $prior=$this->q('SELECT LOWER(HEX(id)) AS id,request_hash,quote_json,quote_hash,state FROM billing_orders WHERE workspace_id=? AND event_id=? AND owner_user_id=? AND request_key=? FOR UPDATE',[$w,$e,$owner,$request])->fetch(\PDO::FETCH_ASSOC);
            if ($prior!==false) {
                if (!is_string($prior['request_hash']) || !hash_equals($prior['request_hash'],$fingerprint)) return $this->finish(['result'=>'CONFLICT']);
                $out=$this->existing($prior,$workspace,$event);
                return $this->finishAuthorized($digest,$w,$e,$owner,false,$out);
            }
            // A distinct request key must not create a second open order. Expiry alone is not proof of no remote charge.
            if ($this->q("SELECT id FROM billing_orders WHERE workspace_id=? AND event_id=? AND state IN ('DRAFT_ORDER','PENDING','REVIEW') LIMIT 1 FOR UPDATE",[$w,$e])->fetchColumn()!==false) return $this->finish(['result'=>'OPEN_ORDER']);
            $p=$this->q('SELECT plan_code,market,currency,base_minor,tax_bps,duration_days,valid_from,valid_until,free_allowed FROM billing_price_versions WHERE id=? AND enabled=1 FOR UPDATE',[$price])->fetch(\PDO::FETCH_ASSOC);
            if ($p===false || $p['market']!==$this->market || $p['currency']!==$this->currency) return $this->finish(['result'=>'PRICE_UNAVAILABLE']);
            $addons=[];$rows=$this->q('SELECT code,unit_minor,max_quantity FROM billing_price_addons WHERE price_version_id=? ORDER BY code LIMIT 51',[$price])->fetchAll(\PDO::FETCH_ASSOC);
            if (count($rows)>50) throw new \RuntimeException('Too many price add-ons');
            foreach ($rows as $row) {
                if (!is_string($row['code']) || isset($addons[$row['code']])) throw new \RuntimeException('Invalid add-on snapshot');
                $addons[$row['code']]=['minor'=>self::number($row['unit_minor']),'max'=>self::number($row['max_quantity'])];
            }
            $v=new PriceVersion($priceId,$p['plan_code'],$p['market'],$p['currency'],self::number($p['base_minor']),self::number($p['tax_bps']),self::number($p['duration_days']),self::number($p['valid_from']),self::number($p['valid_until']),$addons);
            $terms=null;
            if ($coupon!==null) {
                $c=$this->q('SELECT kind,discount_value,expires_at,max_uses,used_slots FROM billing_coupons WHERE price_version_id=? AND id=? AND enabled=1 FOR UPDATE',[$price,$coupon])->fetch(\PDO::FETCH_ASSOC);
                if ($c===false) return $this->finish(['result'=>'COUPON_UNAVAILABLE']);
                // A locked counter avoids stale aggregate snapshots. Never release solely on quote expiry.
                $uses=self::number($c['used_slots']);
                if ($uses>=self::number($c['max_uses'])) return $this->finish(['result'=>'COUPON_UNAVAILABLE']);
                $terms=new CouponTerms($couponId,$priceId,$c['kind'],self::number($c['discount_value']),self::number($c['expires_at']));
            }
            $now=self::number($this->pdo->query('SELECT UNIX_TIMESTAMP()')->fetchColumn());
            if ($now<$v->validFrom || $now>=$v->validUntil) return $this->finish(['result'=>'PRICE_UNAVAILABLE']);
            if ($terms!==null && $terms->expiresAt<=$now) return $this->finish(['result'=>'COUPON_UNAVAILABLE']);
            try {$quote=PriceQuote::calculate($workspace,$event,$v,$selection,$now,$terms,$this->allowFree&&self::number($p['free_allowed'])===1)->snapshot;}
            catch (\InvalidArgumentException) {return $this->finish(['result'=>'INVALID_QUOTE']);}
            $campaignUntil=null;
            if($quote['totalMinor']===0&&$this->freeCampaigns!==null){
                $campaign=$this->freeCampaigns->select($price,$w,$now);
                if($campaign['result']!=='OK'||$campaign['now']>=$quote['expiresAt'])return $this->finish(['result'=>'FREE_UNAVAILABLE']);
                $campaignUntil=$campaign['rule']['valid_until'];
            }
            $json=json_encode($quote,JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES);if (strlen($json)>16384) throw new \RuntimeException('Quote exceeds budget');
            if ($coupon!==null) {
                $reservation=$this->q('UPDATE billing_coupons SET used_slots=used_slots+1 WHERE price_version_id=? AND id=? AND enabled=1 AND used_slots=? AND used_slots<max_uses',[$price,$coupon,$uses]);
                if ($reservation->rowCount()!==1) throw new \RuntimeException('Coupon reservation unconfirmed');
            }
            $id=random_bytes(16);
            $insert=$this->q("INSERT INTO billing_orders (id,workspace_id,event_id,owner_user_id,request_key,request_hash,price_version_id,coupon_id,merchant,environment,currency,total_minor,quote_json,quote_hash,state,created_at,quote_expires_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,'DRAFT_ORDER',?,?)",[$id,$w,$e,$owner,$request,$fingerprint,$price,$coupon,$this->merchant,$this->environment,$this->currency,$quote['totalMinor'],$json,hash('sha256',$json,true),$now,$quote['expiresAt']]);
            if ($insert->rowCount()!==1) throw new \RuntimeException('Order insert unconfirmed');
            $fresh=$this->owner($digest,$w,$e,false);
            $final=self::number($this->pdo->query('SELECT UNIX_TIMESTAMP()')->fetchColumn());
            if($final<$now||$final>253402300799)throw new \RuntimeException('Invalid final checkout clock');
            if($fresh!==false&&$fresh!==$owner)throw new \RuntimeException('Owner changed inside transaction');
            if($fresh===false)return $this->abort('DENIED');
            if($final>=$quote['expiresAt'])return $this->abort('QUOTE_EXPIRED');
            if($campaignUntil!==null&&$final>=$campaignUntil)return $this->abort('FREE_UNAVAILABLE');
            return $this->finish(['result'=>'CREATED','id'=>bin2hex($id),'state'=>'DRAFT_ORDER','quote'=>$quote]);
        } catch (\Throwable) {
            try {if ($this->pdo->inTransaction()) $this->pdo->rollBack();} catch (\Throwable) {}
            throw new \RuntimeException('Checkout not confirmed; reload before retry');
        }
    }

    /** Cancel a never-dispatched local order. Any future dispatcher MUST persist PENDING before contacting the provider. */
    public function cancelDraft(#[\SensitiveParameter] string $digest,string $workspace,string $event,string $orderId): array
    {
        foreach ([$workspace,$event,$orderId] as $id) PriceQuote::identifier($id);
        if (strlen($digest)!==32) throw new \InvalidArgumentException('Invalid checkout input');
        [$w,$e,$id]=array_map(hex2bin(...),[$workspace,$event,$orderId]);
        if ($this->pdo->inTransaction()) throw new \LogicException('Independent checkout transaction required');
        try {
            if ((int)$this->pdo->query('SELECT @@autocommit')->fetchColumn()!==1 || !$this->pdo->beginTransaction()) throw new \RuntimeException('Checkout transaction unavailable');
            // Allow cancellation of archived private events as well: an abandoned order must not trap a coupon.
            $owner=$this->owner($digest,$w,$e,true);
            if ($owner===false) return $this->finish(['result'=>'DENIED']);
            if (!is_string($owner) || strlen($owner)!==16) throw new \RuntimeException('Invalid owner snapshot');
            $row=$this->q('SELECT state,price_version_id,coupon_id FROM billing_orders WHERE workspace_id=? AND event_id=? AND owner_user_id=? AND id=? AND merchant=? AND environment=? AND currency=? FOR UPDATE',[$w,$e,$owner,$id,$this->merchant,$this->environment,$this->currency])->fetch(\PDO::FETCH_ASSOC);
            if ($row===false) return $this->finish(['result'=>'DENIED']);
            if ($row['state']==='CANCELLED') return $this->finish(['result'=>'ALREADY_CANCELLED']);
            if ($row['state']!=='DRAFT_ORDER') return $this->finish(['result'=>'NOT_CANCELLABLE']);
            if (!is_string($row['price_version_id']) || strlen($row['price_version_id'])!==16 || ($row['coupon_id']!==null && (!is_string($row['coupon_id']) || strlen($row['coupon_id'])!==16))) throw new \RuntimeException('Invalid coupon scope');
            $changed=$this->q("UPDATE billing_orders SET state='CANCELLED' WHERE id=? AND workspace_id=? AND event_id=? AND owner_user_id=? AND state='DRAFT_ORDER'",[$id,$w,$e,$owner]);
            if ($changed->rowCount()!==1) throw new \RuntimeException('Cancellation unconfirmed');
            if ($row['coupon_id']!==null) {
                $released=$this->q('UPDATE billing_coupons SET used_slots=used_slots-1 WHERE price_version_id=? AND id=? AND used_slots>0',[$row['price_version_id'],$row['coupon_id']]);
                if ($released->rowCount()!==1) throw new \RuntimeException('Coupon release unconfirmed');
            }
            return $this->finishAuthorized($digest,$w,$e,$owner,true,['result'=>'CANCELLED']);
        } catch (\Throwable) {
            try {if ($this->pdo->inTransaction()) $this->pdo->rollBack();} catch (\Throwable) {}
            throw new \RuntimeException('Checkout not confirmed; reload before retry');
        }
    }

    private function owner(#[\SensitiveParameter] string $digest,string $w,string $e,bool $cancel):string|false
    {
        $lifecycle=$cancel?"":" AND e.lifecycle IN ('DRAFT','PUBLISHED','UNPUBLISHED')";
        $owner=$this->q("SELECT u.id FROM events e JOIN memberships m ON m.workspace_id=e.workspace_id AND m.user_id=e.owner_user_id JOIN users u ON u.id=m.user_id JOIN sessions s ON s.user_id=u.id WHERE e.workspace_id=? AND e.id=? AND s.token_digest=?".$lifecycle." AND m.role='OWNER' AND m.state='ACTIVE' AND u.state='ACTIVE' AND u.email_verified_at IS NOT NULL AND s.revoked_at IS NULL AND s.expires_at>UTC_TIMESTAMP(6) FOR UPDATE",[$w,$e,$digest])->fetchColumn();
        if($owner!==false&&(!is_string($owner)||strlen($owner)!==16))throw new \RuntimeException('Invalid owner snapshot');
        return $owner;
    }
    /** Recheck the session after the dependent locks; a failed fence undoes the order and coupon together. */
    private function finishAuthorized(#[\SensitiveParameter] string $digest,string $w,string $e,string $owner,bool $cancel,array $out):array
    {
        $fresh=$this->owner($digest,$w,$e,$cancel);
        if($fresh===false)return $this->abort('DENIED');
        if($fresh!==$owner)throw new \RuntimeException('Owner changed inside transaction');
        return $this->finish($out);
    }
    private function abort(string $result):array
    {
        if(!$this->pdo->rollBack())throw new \RuntimeException('Checkout rollback unconfirmed');
        return ['result'=>$result];
    }
    private function existing(array $row,string $workspace,string $event): array
    {
        PriceQuote::identifier($row['id']);$json=$row['quote_json'];
        if (!is_string($json) || strlen($json)>16384 || !is_string($row['quote_hash']) || !hash_equals($row['quote_hash'],hash('sha256',$json,true))) throw new \RuntimeException('Invalid quote snapshot');
        $quote=json_decode($json,true,16,JSON_THROW_ON_ERROR);
        if (!is_array($quote) || ($quote['workspaceId']??null)!==$workspace || ($quote['eventId']??null)!==$event || !in_array($row['state'],['DRAFT_ORDER','PENDING','APPROVED','FREE_GRANTED','REJECTED','CANCELLED','EXPIRED','REFUNDED','CHARGEBACK','REVIEW'],true)) throw new \RuntimeException('Invalid order snapshot');
        return ['result'=>'EXISTING','id'=>$row['id'],'state'=>$row['state'],'quote'=>$quote];
    }
    private static function number(mixed $value): int
    {
        if ((!is_int($value)&&!is_string($value)) || !preg_match('/\A(?:0|[1-9][0-9]{0,12})\z/D',(string)$value)) throw new \RuntimeException('Invalid billing numeric snapshot');
        return (int)$value;
    }
    private function q(string $sql,#[\SensitiveParameter] array $params): \PDOStatement
    {
        $s=$this->pdo->prepare($sql);if (!$s->execute($params)) throw new \RuntimeException('Billing query unconfirmed');return $s;
    }
    private function finish(array $result): array
    {
        if (!$this->pdo->commit()) throw new \RuntimeException('Commit unconfirmed');return $result;
    }
}
