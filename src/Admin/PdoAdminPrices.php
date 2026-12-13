<?php
declare(strict_types=1);
namespace Celebritte\Admin;

use Celebritte\Billing\{PriceVersion,PriceQuote};

/** Immutable price versions. Only availability may change; all existing order snapshots survive. */
final class PdoAdminPrices
{
    public function __construct(private readonly \PDO $pdo,private readonly PdoAdminAccess $access)
    {if(!$access->connectionIs($pdo))throw new \InvalidArgumentException('Shared transaction required');}

    /** Creates a disabled version with all terms and audit atomically. No direct price overwrite. */
    public function create(#[\SensitiveParameter] string $admin,#[\SensitiveParameter] string $base,PriceVersion $v,bool $freeAllowed,string $reason):array
    {
        self::reason($reason);
        if($v->market!=='AR'||$v->currency!=='ARS'||($v->baseMinor===0&&!$freeAllowed))throw new \InvalidArgumentException('Unsupported price scope');
        $this->independent();
        try{
            $this->begin();
            $actor=$this->access->actorWithin($admin,$base,'prices.write',true);if($actor===null)return $this->finish(['result'=>'DENIED']);
            $this->mutex();$id=hex2bin($v->id);$now=$this->access->freshNow($actor);
            if($v->validUntil<=$now)return $this->finish(['result'=>'EXPIRED']);
            if($this->q('SELECT 1 FROM billing_price_versions WHERE id=? OR (plan_code=? AND market=? AND currency=? AND valid_from=?) LIMIT 1',[$id,$v->plan,$v->market,$v->currency,$v->validFrom])->fetchColumn()!==false)return $this->finish(['result'=>'CONFLICT']);
            $this->one('INSERT INTO billing_price_versions(id,plan_code,market,currency,base_minor,tax_bps,duration_days,valid_from,valid_until,enabled,free_allowed) VALUES(?,?,?,?,?,?,?,?,?,0,?)',[$id,$v->plan,$v->market,$v->currency,$v->baseMinor,$v->taxBps,$v->durationDays,$v->validFrom,$v->validUntil,(int)$freeAllowed]);
            $addons=$v->addons;ksort($addons,SORT_STRING);
            foreach($addons as $code=>$terms)$this->one('INSERT INTO billing_price_addons(price_version_id,code,unit_minor,max_quantity) VALUES(?,?,?,?)',[$id,$code,$terms['minor'],$terms['max']]);
            $this->access->auditWithin(hex2bin($actor['id']),'prices.create',$id,$reason,['plan'=>$v->plan,'market'=>$v->market,'currency'=>$v->currency,'baseMinor'=>$v->baseMinor,'taxBps'=>$v->taxBps,'durationDays'=>$v->durationDays,'validFrom'=>$v->validFrom,'validUntil'=>$v->validUntil,'freeAllowed'=>$freeAllowed,'addons'=>$addons],$this->access->freshNow($actor));
            return $this->finish(['result'=>'CREATED','id'=>$v->id,'version'=>'1']);
        }catch(AdminStepUpRequired $expired){if($this->pdo->inTransaction())$this->pdo->rollBack();throw $expired;}catch(\Throwable){$this->fail();}
    }

    /** CAS on the expected flag, no overlapping enabled validity intervals for the same plan. */
    public function availability(#[\SensitiveParameter] string $admin,#[\SensitiveParameter] string $base,string $price,string $version,bool $expected,bool $enabled,string $reason):array
    {
        PriceQuote::identifier($price);self::reason($reason);if(!preg_match('/\A[1-9][0-9]{0,17}\z/D',$version))throw new \InvalidArgumentException('Invalid catalog version');$this->independent();
        try{
            $this->begin();
            $actor=$this->access->actorWithin($admin,$base,'prices.write',true);if($actor===null)return $this->finish(['result'=>'DENIED']);
            $this->mutex();$id=hex2bin($price);
            $row=$this->q("SELECT plan_code,valid_from,valid_until,enabled,admin_version FROM billing_price_versions WHERE id=? AND market='AR' AND currency='ARS' FOR UPDATE",[$id])->fetch(\PDO::FETCH_ASSOC);
            if($row===false)return $this->finish(['result'=>'NOT_FOUND']);
            $current=self::flag($row['enabled']);if($current!==$expected||(string)$row['admin_version']!==$version)return $this->finish(['result'=>'CONFLICT']);
            if($current===$enabled)return $this->finish(['result'=>'UNCHANGED','id'=>$price,'version'=>$version]);
            if($version==='999999999999999999')return $this->finish(['result'=>'LIMIT']);
            if($enabled){
                if((int)$row['valid_until']<=$this->access->freshNow($actor))return $this->finish(['result'=>'EXPIRED']);
                if($this->q("SELECT 1 FROM billing_price_versions WHERE plan_code=? AND market='AR' AND currency='ARS' AND enabled=1 AND id<>? AND valid_from<? AND valid_until>? LIMIT 1",[$row['plan_code'],$id,$row['valid_until'],$row['valid_from']])->fetchColumn()!==false)return $this->finish(['result'=>'OVERLAP']);
            }
            $this->one('UPDATE billing_price_versions SET enabled=?,admin_version=admin_version+1 WHERE id=? AND enabled=? AND admin_version=?',[(int)$enabled,$id,(int)$expected,(int)$version]);
            $this->access->auditWithin(hex2bin($actor['id']),'prices.availability',$id,$reason,['before'=>$expected,'after'=>$enabled,'versionBefore'=>$version,'versionAfter'=>(string)((int)$version+1)],$this->access->freshNow($actor));
            return $this->finish(['result'=>'SAVED','id'=>$price,'version'=>(string)((int)$version+1)]);
        }catch(AdminStepUpRequired $expired){if($this->pdo->inTransaction())$this->pdo->rollBack();throw $expired;}catch(\Throwable){$this->fail();}
    }

    /** Read metadata only, bounded pagination with a stable key. No customer records. */
    public function list(#[\SensitiveParameter] string $admin,#[\SensitiveParameter] string $base,?string $after=null):?array
    {
        if($after!==null)PriceQuote::identifier($after);$this->independent();
        try{
            $this->begin();
            if($this->access->actorWithin($admin,$base,'prices.read',false)===null){$this->finish([]);return null;}
            $rows=$this->q("SELECT LOWER(HEX(id)) AS id,plan_code,base_minor,tax_bps,duration_days,valid_from,valid_until,enabled,free_allowed,admin_version FROM billing_price_versions WHERE market='AR' AND currency='ARS' AND id>? ORDER BY id LIMIT 51",[$after===null?str_repeat("\0",16):hex2bin($after)])->fetchAll(\PDO::FETCH_ASSOC);
            $more=count($rows)>50;if($more)array_pop($rows);$out=[];
            foreach($rows as $row){
                PriceQuote::identifier($row['id']);$addons=[];
                $lines=$this->q('SELECT code,unit_minor,max_quantity FROM billing_price_addons WHERE price_version_id=? ORDER BY code LIMIT 51',[hex2bin($row['id'])])->fetchAll(\PDO::FETCH_ASSOC);
                if(count($lines)>50)throw new \RuntimeException('Addon budget');
                foreach($lines as $a)$addons[$a['code']]=['minor'=>(int)$a['unit_minor'],'max'=>(int)$a['max_quantity']];
                $v=new PriceVersion($row['id'],$row['plan_code'],'AR','ARS',(int)$row['base_minor'],(int)$row['tax_bps'],(int)$row['duration_days'],(int)$row['valid_from'],(int)$row['valid_until'],$addons);
                $out[]=['id'=>$v->id,'plan'=>$v->plan,'baseMinor'=>$v->baseMinor,'taxBps'=>$v->taxBps,'durationDays'=>$v->durationDays,'validFrom'=>$v->validFrom,'validUntil'=>$v->validUntil,'version'=>self::version($row['admin_version']),'enabled'=>self::flag($row['enabled']),'freeAllowed'=>self::flag($row['free_allowed']),'addons'=>$v->addons];
            }
            return $this->finish(['prices'=>$out,'next'=>$more?end($out)['id']:null]);
        }catch(AdminStepUpRequired $expired){if($this->pdo->inTransaction())$this->pdo->rollBack();throw $expired;}catch(\Throwable){$this->fail();}
    }

    private static function version(mixed $v):string{if((!is_int($v)&&!is_string($v))||!preg_match('/\A[1-9][0-9]{0,17}\z/D',(string)$v))throw new \RuntimeException('Invalid catalog version');return (string)$v;}
    private static function flag(mixed $v):bool{if(!in_array($v,[0,1,'0','1'],true))throw new \RuntimeException('Invalid price flag');return (int)$v===1;}
    private static function reason(string $s):void{if(strlen($s)<3||strlen($s)>240||trim($s)!==$s||preg_match('//u',$s)!==1||preg_match('/[\x00-\x1f\x7f]/',$s))throw new \InvalidArgumentException('Audit reason required');}
    private function independent():void{if($this->pdo->inTransaction()||(int)$this->pdo->query('SELECT @@autocommit')->fetchColumn()!==1)throw new \LogicException('Independent catalog transaction required');}
    private function begin():void{if(!$this->pdo->beginTransaction())throw new \RuntimeException('Catalog transaction unavailable');}
    private function mutex():void{if(!in_array($this->q('SELECT id FROM admin_catalog_mutex WHERE id=1 FOR UPDATE',[])->fetchColumn(),[1,'1'],true))throw new \RuntimeException('Catalog lock missing');}
    private function q(string $sql,#[\SensitiveParameter] array $params):\PDOStatement{$s=$this->pdo->prepare($sql);if(!$s->execute($params))throw new \RuntimeException('Catalog query failed');return $s;}
    private function one(string $sql,#[\SensitiveParameter] array $params):void{if($this->q($sql,$params)->rowCount()!==1)throw new \RuntimeException('Catalog write unconfirmed');}
    private function finish(array $out):array{if(!$this->pdo->commit())throw new \RuntimeException('Catalog commit unconfirmed');return $out;}
    private function fail():never{try{if($this->pdo->inTransaction())$this->pdo->rollBack();}catch(\Throwable){}throw new \RuntimeException('Catalog operation not confirmed; inspect before retry');}
}
