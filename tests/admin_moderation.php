<?php
declare(strict_types=1);
require __DIR__.'/../src/Admin/AdminModeration.php';
require __DIR__.'/../src/Admin/AdminSecurity.php';
use Celebritte\Admin\{AdminModeration as M,AdminPolicy as P,AdminWindow as W};
$n=0;function ck(bool $ok):void{global $n;if(!$ok)throw new RuntimeException('Assertion '.($n+1));++$n;}
function reject(callable $f):void{try{$f();}catch(InvalidArgumentException){ck(true);return;}ck(false);}
foreach(['ACTIVE'=>['SUSPENDED',null,'ACTIVE'],'SUSPENDED'=>[null,'ACTIVE','SUSPENDED'],'DELETED'=>[null,null,null]] as $state=>$expected)foreach(['suspend','reactivate','revoke'] as $i=>$op)ck(M::transition($state,$op)===$expected[$i]);
reject(fn()=>M::transition('ACTIVE','delete'));reject(fn()=>M::transition('UNKNOWN','suspend'));
ck(M::id(str_repeat('a',32))===str_repeat("\xaa",16));foreach(['',str_repeat('A',32),str_repeat('a',31),str_repeat('g',32)] as $id)reject(fn()=>M::id($id));
ck(M::withdrawVersion('9007199254740993')===9007199254740994);ck(M::withdrawVersion(M::MAX_VERSION)===M::MAX_VERSION);
foreach([0,'01','-1','1e3',1.0,true,null,'1000000000000000000'] as $v)reject(fn()=>M::version($v));
foreach(P::ROLES as $role){ck(P::permits($role,'users.read')===in_array($role,['SUPERADMIN','SUPPORT'],true));ck(P::permits($role,'events.read')===in_array($role,['SUPERADMIN','SUPPORT'],true));ck(P::permits($role,'users.write')===($role==='SUPERADMIN'));ck(P::permits($role,'events.write')===($role==='SUPERADMIN'));ck(P::permits($role,'audit.read')===in_array($role,['SUPERADMIN','SECURITY_AUDITOR'],true));}
ck(!P::permits('OWNER','users.read'));ck(!P::permits('SUPERADMIN','users.delete'));
foreach(P::ROLES as $role){ck(P::permits($role,'free-rights.read')===in_array($role,['SUPERADMIN','FINANCE'],true));ck(P::permits($role,'free-rights.revoke')===($role==='SUPERADMIN'));}
ck(W::permits(1299,1000,1000,1900,2000,true));ck(!W::permits(1300,1000,1000,1900,2000,true));ck(W::permits(1300,1000,1000,1900,2000,false));ck(!W::permits(1900,1000,1000,1900,2000,false));ck(!W::permits(1100,1000,1000,1900,1100,true));ck(!W::permits(999,1000,1000,1900,2000,true));ck(!W::permits(1100,1000,999,1900,2000,true));ck(!W::permits(1100,1000,1000,1901,2000,true));
echo "$n moderation domain checks passed\n";
