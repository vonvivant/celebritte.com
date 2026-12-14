<?php
declare(strict_types=1);
foreach (['OwnerEvents','RememberPlanner','RememberRule','RememberOccurrence','RememberHistory'] as $class) require __DIR__.'/../src/Event/'.$class.'.php';
use Celebritte\Event\{RememberRule as R,RememberOccurrence as O,RememberHistory as H};
$n=0;function ck(bool $ok):void{global $n;if(!$ok)throw new RuntimeException('Assertion '.($n+1));++$n;}
function reject(callable $f):void{try{$f();throw new LogicException('Expected rejection');}catch(InvalidArgumentException){ck(true);}}
$w=str_repeat('a',32);$e=str_repeat('b',32);$u=str_repeat('c',32);$r=str_repeat('d',32);
$f=array_replace(array_fill_keys(array_keys(R::FIELDS),''),['label'=>'Plan privado','mode'=>'absolute','zone'=>'UTC','fold'=>'reject','local'=>'2027-01-01T10:00:00','frequency'=>'daily','interval'=>'1','count'=>'200']);
$row=['workspaceId'=>$w,'eventId'=>$e,'recipientId'=>$u,'occurrenceId'=>O::id($w,$e,$r,0),'ruleId'=>$r,'ordinal'=>'0','ruleVersion'=>'1','plannedAt'=>'2027-01-01 10:00:00.000000','ruleJson'=>R::encode($f),'deliveryState'=>null,'attempts'=>null];
$p=fn(array $rows)=>H::project($w,$e,$u,$rows);
ck($p([])===['items'=>[],'hasMore'=>false]);
$base=['label'=>'Plan privado','plannedAt'=>'2027-01-01T10:00:00Z','ordinal'=>0,'ruleVersion'=>'1','state'=>'MATERIALIZED','attempts'=>0];
ck($p([$row])===['items'=>[$base],'hasMore'=>false]);
foreach(['PENDING'=>0,'LEASED'=>1,'SENT'=>2,'FAILED'=>6,'AMBIGUOUS'=>2,'SUPPRESSED'=>0] as $state=>$attempts){
    $v=$p([array_replace($row,['deliveryState'=>$state,'attempts'=>(string)$attempts])])['items'][0];
    ck($v===array_replace($base,['state'=>$state==='SENT'?'SMTP_ACCEPTED':$state,'attempts'=>$attempts]));
}
foreach(['workspaceId'=>str_repeat('f',32),'eventId'=>str_repeat('f',32),'recipientId'=>str_repeat('f',32),'occurrenceId'=>str_repeat('f',32),'ordinal'=>'1','ruleVersion'=>'0','plannedAt'=>'2027-02-29 10:00:00.000000','attempts'=>1] as $k=>$v)reject(fn()=>$p([array_replace($row,[$k=>$v])]));
foreach([['deliveryState'=>'DELIVERED','attempts'=>1],['deliveryState'=>'SENT','attempts'=>0],['deliveryState'=>'PENDING','attempts'=>6]] as $bad)reject(fn()=>$p([array_replace($row,$bad)]));
reject(fn()=>$p([$row,$row]));
$rows=[];for($i=100;$i>=0;--$i)$rows[]=array_replace($row,['ordinal'=>(string)$i,'occurrenceId'=>O::id($w,$e,$r,$i),'plannedAt'=>gmdate('Y-m-d H:i:s',strtotime('2027-01-01T10:00:00Z')+86400*$i).'.000000']);
$out=$p($rows);ck(count($out['items'])===100&&$out['hasMore']===true&&$out['items'][0]['ordinal']===100&&$out['items'][99]['ordinal']===1);
ck(!$p(array_slice($rows,0,100))['hasMore']);
reject(fn()=>$p(array_reverse($rows)));reject(fn()=>$p([...$rows,$row]));
echo "$n private Remember history checks passed\n";
