<?php
declare(strict_types=1);
namespace Celebritte\Admin;

use Celebritte\Billing\PriceQuote;

/** Coupon and free campaign terms are immutable; admin availability versions never reset usage. */
final class PdoAdminOffers
{
    public function __construct(private readonly \PDO $pdo,private readonly PdoAdminAccess $access)
    {if(!$access->connectionIs($pdo))throw new \InvalidArgumentException('Shared transaction required');}
    public function createCoupon(string $admin,string $base,AdminCoupon $v,string $reason):array
    {
        return $this->write($admin,$base,$reason,function(array $actor)use($v,$reason):array{
            $p=$this->price($v->price);if($p===false)return ['result'=>'NOT_FOUND'];
            if($v->expiresAt<=$actor['now']||$v->expiresAt>(int)$p['valid_until']||$v->expiresAt<=(int)$p['valid_from'])return ['result'=>'INVALID_TERMS'];
            $price=hex2bin($v->price);$id=hex2bin($v->id);
            if((int)$this->q('SELECT COUNT(*) FROM billing_coupons WHERE price_version_id=?',[$price])->fetchColumn()>=100)return ['result'=>'LIMIT'];
            if($this->q('SELECT 1 FROM billing_coupons WHERE price_version_id=? AND id=?',[$price,$id])->fetchColumn()!==false)return ['result'=>'CONFLICT'];
            $this->one('INSERT INTO billing_coupons(price_version_id,id,kind,discount_value,expires_at,max_uses) VALUES(?,?,?,?,?,?)',[$price,$id,$v->kind,$v->value,$v->expiresAt,$v->maxUses]);
            $this->audit($actor,'coupons.create',$id,$reason,['price'=>$v->price,'kind'=>$v->kind,'value'=>$v->value,'expiresAt'=>$v->expiresAt,'maxUses'=>$v->maxUses]);
            return ['result'=>'CREATED','id'=>$v->id,'version'=>'1'];
        });
    }
    public function createCampaign(string $admin,string $base,AdminFreeCampaign $v,string $reason):array
    {
        return $this->write($admin,$base,$reason,function(array $actor)use($v,$reason):array{
            $p=$this->price($v->price);if($p===false)return ['result'=>'NOT_FOUND'];
            if(!self::flag($p['free_allowed'])||$v->validUntil<=$actor['now']||!AdminOfferTerms::within($v->validFrom,$v->validUntil,(int)$p['valid_from'],(int)$p['valid_until']))return ['result'=>'INVALID_TERMS'];
            $price=hex2bin($v->price);$id=hex2bin($v->id);
            if((int)$this->q('SELECT COUNT(*) FROM billing_free_policies WHERE price_version_id=?',[$price])->fetchColumn()>=100)return ['result'=>'LIMIT'];
            if($this->q('SELECT 1 FROM billing_free_policies WHERE id=?',[$id])->fetchColumn()!==false)return ['result'=>'CONFLICT'];
            $this->one('INSERT INTO billing_free_policies(id,price_version_id,valid_from,valid_until,max_grants,max_per_workspace) VALUES(?,?,?,?,?,?)',[$id,$price,$v->validFrom,$v->validUntil,$v->maxGrants,$v->maxPerWorkspace]);
            $this->audit($actor,'free.create',$id,$reason,['price'=>$v->price,'validFrom'=>$v->validFrom,'validUntil'=>$v->validUntil,'maxGrants'=>$v->maxGrants,'maxPerWorkspace'=>$v->maxPerWorkspace]);
            return ['result'=>'CREATED','id'=>$v->id,'version'=>'1'];
        });
    }
    public function availability(string $admin,string $base,string $kind,string $price,string $id,string $version,bool $expected,bool $enabled,string $reason):array
    {
        if(!in_array($kind,['coupon','campaign'],true))throw new \InvalidArgumentException('Invalid offer type');
        PriceQuote::identifier($id);PriceQuote::identifier($price);$v=AdminOfferTerms::version($version);
        return $this->write($admin,$base,$reason,function(array $actor)use($kind,$price,$id,$v,$version,$expected,$enabled,$reason):array{
            $p=$this->price($price);if($p===false)return ['result'=>'NOT_FOUND'];$pb=hex2bin($price);$ib=hex2bin($id);
            $table=$kind==='coupon'?'billing_coupons':'billing_free_policies';
            $columns=$kind==='coupon'?'expires_at,max_uses':'valid_from,valid_until,max_grants';
            $row=$this->q("SELECT enabled,admin_version,used_slots,$columns FROM $table WHERE price_version_id=? AND id=? FOR UPDATE",[$pb,$ib])->fetch(\PDO::FETCH_ASSOC);
            if($row===false)return ['result'=>'NOT_FOUND'];
            if((string)$row['admin_version']!==$version||self::flag($row['enabled'])!==$expected)return ['result'=>'CONFLICT'];
            if($expected===$enabled)return ['result'=>'UNCHANGED','id'=>$id,'version'=>$version];
            if($v===999999999999999999)return ['result'=>'LIMIT'];
            if($enabled){
                if($kind==='coupon'&&((int)$row['expires_at']<=$actor['now']||(int)$row['used_slots']>=(int)$row['max_uses']))return ['result'=>'INVALID_TERMS'];
                if($kind==='campaign'){
                    if(!self::flag($p['free_allowed'])||(int)$row['valid_until']<=$actor['now']||(int)$row['used_slots']>=(int)$row['max_grants'])return ['result'=>'INVALID_TERMS'];
                    if($this->q('SELECT 1 FROM billing_free_policies WHERE price_version_id=? AND id<>? AND enabled=1 AND valid_from<? AND valid_until>? LIMIT 1',[$pb,$ib,$row['valid_until'],$row['valid_from']])->fetchColumn()!==false)return ['result'=>'OVERLAP'];
                }
            }
            $this->one("UPDATE $table SET enabled=?,admin_version=admin_version+1 WHERE price_version_id=? AND id=? AND admin_version=? AND enabled=?",[(int)$enabled,$pb,$ib,$v,(int)$expected]);
            $this->audit($actor,$kind.'.availability',$ib,$reason,['price'=>$price,'before'=>$expected,'after'=>$enabled,'versionBefore'=>$version,'versionAfter'=>(string)($v+1)]);
            return ['result'=>'SAVED','id'=>$id,'version'=>(string)($v+1)];
        });
    }
    public function globalFree(string $admin,string $base,string $version,bool $expected,bool $enabled,string $reason):array
    {
        $v=AdminOfferTerms::version($version);
        return $this->write($admin,$base,$reason,function(array $actor)use($version,$v,$expected,$enabled,$reason):array{
            $row=$this->q('SELECT enabled,admin_version FROM billing_free_switch WHERE id=1 FOR UPDATE',[])->fetch(\PDO::FETCH_ASSOC);
            if($row===false)throw new \RuntimeException('Global free switch unavailable');
            if((string)$row['admin_version']!==$version||self::flag($row['enabled'])!==$expected)return ['result'=>'CONFLICT'];
            if($expected===$enabled)return ['result'=>'UNCHANGED','version'=>$version];
            if($v===999999999999999999)return ['result'=>'LIMIT'];
            $this->one('UPDATE billing_free_switch SET enabled=?,admin_version=admin_version+1 WHERE id=1 AND enabled=? AND admin_version=?',[(int)$enabled,(int)$expected,$v]);
            $this->audit($actor,'free.global',str_repeat("\0",16),$reason,['before'=>$expected,'after'=>$enabled,'versionBefore'=>$version,'versionAfter'=>(string)($v+1)]);
            return ['result'=>'SAVED','version'=>(string)($v+1)];
        });
    }
    public function list(string $admin,string $base,string $price):?array
    {
        PriceQuote::identifier($price);$this->independent();
        try{
            $this->begin();if($this->access->actorWithin($admin,$base,'prices.read',false)===null){$this->finish([]);return null;}
            $p=$this->price($price);if($p===false){$this->finish([]);return null;}$pb=hex2bin($price);
            $switch=$this->q('SELECT enabled,admin_version FROM billing_free_switch WHERE id=1',[])->fetch(\PDO::FETCH_ASSOC);if($switch===false)throw new \RuntimeException('Missing free switch');
            $coupons=$this->q('SELECT LOWER(HEX(id)) AS id,kind,discount_value,expires_at,max_uses,used_slots,enabled,admin_version FROM billing_coupons WHERE price_version_id=? ORDER BY id LIMIT 101',[$pb])->fetchAll(\PDO::FETCH_ASSOC);
            $campaigns=$this->q('SELECT LOWER(HEX(id)) AS id,valid_from,valid_until,max_grants,max_per_workspace,used_slots,enabled,admin_version FROM billing_free_policies WHERE price_version_id=? ORDER BY id LIMIT 101',[$pb])->fetchAll(\PDO::FETCH_ASSOC);
            if(count($coupons)>100||count($campaigns)>100)throw new \RuntimeException('Offer budget exceeded');
            $c=[];$g=[];
            foreach($coupons as $row){$v=new AdminCoupon($row['id'],$price,$row['kind'],(int)$row['discount_value'],(int)$row['expires_at'],(int)$row['max_uses']);$used=(int)$row['used_slots'];if($used<0||$used>$v->maxUses)throw new \RuntimeException('Invalid coupon usage');$c[]=['id'=>$v->id,'kind'=>$v->kind,'value'=>$v->value,'expiresAt'=>$v->expiresAt,'maxUses'=>$v->maxUses,'used'=>$used,'enabled'=>self::flag($row['enabled']),'version'=>self::version($row['admin_version'])];}
            foreach($campaigns as $row){$v=new AdminFreeCampaign($row['id'],$price,(int)$row['valid_from'],(int)$row['valid_until'],(int)$row['max_grants'],(int)$row['max_per_workspace']);$used=(int)$row['used_slots'];if($used<0||$used>$v->maxGrants)throw new \RuntimeException('Invalid campaign usage');$g[]=['id'=>$v->id,'validFrom'=>$v->validFrom,'validUntil'=>$v->validUntil,'maxGrants'=>$v->maxGrants,'maxPerWorkspace'=>$v->maxPerWorkspace,'used'=>$used,'enabled'=>self::flag($row['enabled']),'version'=>self::version($row['admin_version'])];}
            return $this->finish(['price'=>$price,'freeAllowed'=>self::flag($p['free_allowed']),'global'=>['enabled'=>self::flag($switch['enabled']),'version'=>self::version($switch['admin_version'])],'coupons'=>$c,'campaigns'=>$g]);
        }catch(AdminStepUpRequired $expired){if($this->pdo->inTransaction())$this->pdo->rollBack();throw $expired;}catch(\Throwable){$this->fail();}
    }
    private function write(string $admin,string $base,string $reason,callable $operation):array
    {
        AdminOfferTerms::reason($reason);$this->independent();
        try{
            $this->begin();$actor=$this->access->actorWithin($admin,$base,'prices.write',true);if($actor===null)return $this->finish(['result'=>'DENIED']);
            if(!in_array($this->q('SELECT id FROM admin_catalog_mutex WHERE id=1 FOR UPDATE',[])->fetchColumn(),[1,'1'],true))throw new \RuntimeException('Catalog lock missing');
            $actor['now']=$this->access->freshNow($actor);return $this->finish($operation($actor));
        }catch(AdminStepUpRequired $expired){if($this->pdo->inTransaction())$this->pdo->rollBack();throw $expired;}catch(\Throwable){$this->fail();}
    }
    private function price(string $price):array|false
    {return $this->q("SELECT valid_from,valid_until,free_allowed FROM billing_price_versions WHERE id=? AND market='AR' AND currency='ARS' FOR UPDATE",[hex2bin($price)])->fetch(\PDO::FETCH_ASSOC);}
    private function audit(array $actor,string $op,string $id,string $reason,array $data):void
    {$this->access->auditWithin(hex2bin($actor['id']),$op,$id,$reason,$data,$this->access->freshNow($actor));}
    private static function flag(mixed $v):bool{if(!in_array($v,[0,1,'0','1'],true))throw new \RuntimeException('Invalid offer flag');return (int)$v===1;}
    private static function version(mixed $v):string{if(!is_int($v)&&!is_string($v))throw new \RuntimeException('Invalid version');return (string)AdminOfferTerms::version((string)$v);}
    private function independent():void{if($this->pdo->inTransaction()||(int)$this->pdo->query('SELECT @@autocommit')->fetchColumn()!==1)throw new \LogicException('Independent offer transaction required');}
    private function begin():void{if(!$this->pdo->beginTransaction())throw new \RuntimeException('Offer transaction unavailable');}
    private function q(string $sql,#[\SensitiveParameter] array $params):\PDOStatement{$s=$this->pdo->prepare($sql);if(!$s->execute($params))throw new \RuntimeException('Offer query not confirmed');return $s;}
    private function one(string $sql,#[\SensitiveParameter] array $params):void{if($this->q($sql,$params)->rowCount()!==1)throw new \RuntimeException('Offer write not confirmed');}
    private function finish(array $out):array{if(!$this->pdo->commit())throw new \RuntimeException('Offer commit unconfirmed');return $out;}
    private function fail():never{try{if($this->pdo->inTransaction())$this->pdo->rollBack();}catch(\Throwable){}throw new \RuntimeException('Offer operation not confirmed; inspect before retry');}
}
