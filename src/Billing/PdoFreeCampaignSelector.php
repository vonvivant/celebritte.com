<?php
declare(strict_types=1);
namespace Celebritte\Billing;

/** Current server-managed global switch and unique active campaign; same transaction as checkout/grant. */
final class PdoFreeCampaignSelector
{
    public function __construct(private readonly \PDO $pdo)
    {
        if($pdo->getAttribute(\PDO::ATTR_DRIVER_NAME)!=='mysql'||$pdo->getAttribute(\PDO::ATTR_ERRMODE)!==\PDO::ERRMODE_EXCEPTION||$pdo->getAttribute(\PDO::ATTR_EMULATE_PREPARES)||$pdo->getAttribute(\PDO::ATTR_PERSISTENT))throw new \InvalidArgumentException('Dedicated native PDO required');
    }
    public function connectionIs(\PDO $pdo):bool{return $this->pdo===$pdo;}
    /** Caller already holds event and price lock; this locks global switch then policy. */
    public function select(string $price,string $workspace,int $now):array
    {
        if(!$this->pdo->inTransaction())throw new \LogicException('Campaign selection requires transaction');
        if(strlen($price)!==16||strlen($workspace)!==16||$now<1||$now>253402300799)throw new \InvalidArgumentException('Invalid campaign scope');
        $flag=$this->q('SELECT enabled FROM billing_free_switch WHERE id=1 FOR UPDATE',[])->fetchColumn();
        if(!in_array($flag,[0,1,'0','1'],true))throw new \RuntimeException('Invalid global free switch');
        if((int)$flag===0)return ['result'=>'DISABLED'];
        $now=$this->clock($now);
        $rows=$this->q('SELECT id,valid_from,valid_until,max_grants,max_per_workspace,used_slots FROM billing_free_policies WHERE price_version_id=? AND enabled=1 AND valid_from<=? AND valid_until>? ORDER BY id LIMIT 2 FOR UPDATE',[$price,$now,$now])->fetchAll(\PDO::FETCH_ASSOC);
        if(!$rows)return ['result'=>'POLICY_UNAVAILABLE'];
        if(count($rows)!==1)throw new \RuntimeException('Ambiguous free campaign');
        $row=$rows[0];if(!is_string($row['id'])||strlen($row['id'])!==16)throw new \RuntimeException('Invalid campaign identity');
        foreach(['valid_from','valid_until','max_grants','max_per_workspace','used_slots'] as $key)$row[$key]=self::number($row[$key]??null);
        if($row['valid_from']<1||$row['valid_from']>$now||$row['valid_until']<=$now||$row['valid_until']>253402300799||$row['max_grants']<1||$row['max_grants']>1000000||$row['max_per_workspace']<1||$row['max_per_workspace']>$row['max_grants']||$row['used_slots']>$row['max_grants'])throw new \RuntimeException('Invalid campaign limits');
        if($row['used_slots']===$row['max_grants'])return ['result'=>'LIMIT'];
        // Current locking read instead of an earlier REPEATABLE READ snapshot from quote/add-on lookup.
        // Bounded offset comes only from verified DB terms, never SQL supplied by the caller.
        $offset=$row['max_per_workspace']-1;
        $existing=$this->q('SELECT order_id FROM billing_free_grants WHERE policy_id=? AND workspace_id=? ORDER BY order_id LIMIT 1 OFFSET '.$offset.' FOR UPDATE',[$row['id'],$workspace])->fetchColumn();
        if($existing!==false)return ['result'=>'LIMIT'];
        $now=$this->clock($now);if($now>=$row['valid_until'])return ['result'=>'POLICY_UNAVAILABLE'];
        return ['result'=>'OK','policy'=>$row['id'],'rule'=>$row,'now'=>$now];
    }
    private function clock(int $floor):int
    {
        $now=self::number($this->pdo->query('SELECT UNIX_TIMESTAMP()')->fetchColumn());
        if($now<$floor||$now>253402300799)throw new \RuntimeException('Invalid campaign clock');return $now;
    }
    private static function number(mixed $v):int
    {if((!is_string($v)&&!is_int($v))||!preg_match('/\A(?:0|[1-9][0-9]{0,12})\z/D',(string)$v))throw new \RuntimeException('Invalid campaign number');return (int)$v;}
    private function q(string $sql,#[\SensitiveParameter] array $params):\PDOStatement{$s=$this->pdo->prepare($sql);if(!$s->execute($params))throw new \RuntimeException('Campaign query unavailable');return $s;}
}
