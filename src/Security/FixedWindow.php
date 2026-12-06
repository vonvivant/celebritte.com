<?php
declare(strict_types=1);
namespace Celebritte\Security;

/** Pure transition for bounded fixed-window budgets. No sliding-window guarantee. */
final class FixedWindow
{
    public static function charge(array $state, array $rules, int $now, int $capacity = 4096): array
    {
        if ($capacity<1 || $capacity>4096 || $now<0 || $now>PHP_INT_MAX-900 || count($state)!==2
            || !is_int($state['last']??null) || $state['last']<0 || $state['last']>$now
            || !is_array($state['buckets']??null) || count($state['buckets'])>$capacity
            || !array_is_list($rules) || count($rules)<1 || count($rules)>3) { throw new \RuntimeException('Invalid quota state'); }
        $buckets=$state['buckets'];
        foreach ($buckets as $id=>$entry) {
            if (!is_string($id) || preg_match('/\A[0-9a-f]{64}\z/D',$id)!==1 || !is_array($entry) || !array_is_list($entry) || count($entry)!==2
                || !is_int($entry[0]) || !is_int($entry[1]) || $entry[0]<0 || $entry[0]>$state['last']+900 || $entry[1]<1 || $entry[1]>120) {
                throw new \RuntimeException('Invalid quota bucket');
            }
            if ($entry[0]<=$now) { unset($buckets[$id]); }
        }
        $seen=[];
        foreach ($rules as $rule) {
            if (!is_array($rule) || !array_is_list($rule) || count($rule)!==3) { throw new \RuntimeException('Invalid quota rule'); }
            [$id,$limit,$period]=$rule;
            if (!is_string($id) || preg_match('/\A[0-9a-f]{64}\z/D',$id)!==1 || isset($seen[$id])
                || !is_int($limit) || $limit<1 || $limit>120 || !in_array($period,[60,900],true)) { throw new \RuntimeException('Invalid quota rule'); }
            $seen[$id]=true;
        }
        $allowed=true;
        foreach ($rules as [$id,$limit,$period]) {
            $expiry=intdiv($now,$period)*$period+$period;
            if (!isset($buckets[$id])) {
                if (count($buckets)>=$capacity) { $allowed=false; break; }
                $buckets[$id]=[$expiry,1];
            } else {
                if ($buckets[$id][0]!==$expiry) { throw new \RuntimeException('Quota policy changed'); }
                if ($buckets[$id][1]>=$limit) { $allowed=false; break; }
                ++$buckets[$id][1];
            }
        }
        return [['last'=>$now,'buckets'=>$buckets],$allowed];
    }
}
