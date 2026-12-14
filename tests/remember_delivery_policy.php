<?php
declare(strict_types=1);
foreach (['OwnerEvents','RememberPlanner','RememberRule','RememberOccurrence','RememberDeliveryPolicy'] as $class) require __DIR__.'/../src/Event/'.$class.'.php';
use Celebritte\Event\{RememberRule as R,RememberOccurrence as O,RememberDeliveryPolicy as P};
$n=0;function ck(bool $ok):void{global $n;if(!$ok)throw new RuntimeException('Assertion '.($n+1));++$n;}
function reject(callable $f):void{try{$f();throw new LogicException('Expected rejection');}catch(InvalidArgumentException){ck(true);}}
$w=str_repeat('a',32);$e=str_repeat('b',32);$r=str_repeat('c',32);
$fields=array_replace(array_fill_keys(array_keys(R::FIELDS),''),['label'=>'Plan','mode'=>'absolute','zone'=>'UTC','fold'=>'reject','local'=>'2027-01-01T10:00:00','frequency'=>'once','interval'=>'1','count'=>'1']);
$planned='2027-01-01 10:00:00.000000';$created='2027-01-01 10:00:05.000000';$before='2026-12-30 10:00:00.000000';$now='2027-01-01 10:01:00.000000';
$o=['workspaceId'=>$w,'eventId'=>$e,'ruleId'=>$r,'occurrenceId'=>O::id($w,$e,$r,0),'ordinal'=>0,'ruleVersion'=>1,'plannedAt'=>$planned,'createdAt'=>$created,'anchorAt'=>null];
$check=fn(?array $occ=null,?array $f=null,?array $anchor=null,?string $rc=null,?string $ce=null,?string $clock=null)=>P::permits($occ??$o,$f??$fields,$anchor,$rc??$before,$ce??$before,$clock??$now);
ck($check());
ck($check(clock:'2027-01-01 10:14:09.999999'));
ck(!$check(clock:'2027-01-01 10:14:10.000000'));
ck(!$check(rc:'2027-01-01 10:00:00.000001'));ck(!$check(ce:$planned));
ck(!$check(f:array_replace($fields,['local'=>'2027-01-01T10:00:01'])));
ck(!$check(f:array_replace($fields,['quietStart'=>'09:00','quietEnd'=>'11:00'])));
ck(!$check(occ:array_replace($o,['anchorAt'=>'2027-01-02T10:00:00Z'])));
ck(!$check(anchor:['utc'=>'2027-01-02T10:00:00Z','changedAt'=>$before]));
$rel=array_replace($fields,['mode'=>'relative','local'=>'','frequency'=>'','interval'=>'','count'=>'','anchorId'=>'event','offset'=>'-1','unit'=>'days']);
$ro=array_replace($o,['anchorAt'=>'2027-01-02T10:00:00Z']);$anchor=['utc'=>$ro['anchorAt'],'changedAt'=>$before];
ck($check($ro,$rel,$anchor));ck(!$check($ro,$rel));ck(!$check($ro,$rel,array_replace($anchor,['utc'=>'2027-01-03T10:00:00Z'])));
ck(!$check($ro,$rel,array_replace($anchor,['changedAt'=>'2027-01-01 10:00:00.000001'])));
ck($check($ro,$rel,array_replace($anchor,['changedAt'=>$planned])));
foreach (['occurrenceId'=>str_repeat('f',32),'ordinal'=>1,'ruleVersion'=>1000,'plannedAt'=>'bad','createdAt'=>'2027-01-02 00:00:00.000000'] as $key=>$value) reject(fn()=>$check(occ:array_replace($o,[$key=>$value])));
reject(fn()=>$check(rc:'2027-01-02 00:00:00.000000'));reject(fn()=>$check($ro,$rel,array_replace($anchor,['changedAt'=>'2027-01-02 00:00:00.000000'])));
echo "$n Remember delivery policy checks passed\n";
