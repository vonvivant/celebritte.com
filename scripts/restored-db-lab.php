<?php
declare(strict_types=1);

// Read-only post-restore exercise in a fresh disposable schema. No live credentials or provider calls.
if(PHP_SAPI!=='cli'){http_response_code(404);exit(1);}
ini_set('display_errors','0');ini_set('log_errors','0');ini_set('zend.exception_ignore_args','1');
if($argc!==5||$argv[1]!=='--disposable'){fwrite(STDERR,"Usage: restored-db-lab.php --disposable DB_CONFIG WEB_ROOT KIND\n");exit(2);}
use Celebritte\Infrastructure\{DatabaseConfig,MariaDbLab,MigrationPlan,PdoSchemaSecurity};
use Celebritte\Publication\PdoPublishedEventReader;
use Celebritte\Studio\StudioProjectValidator;
$n=0;
function expect(bool $ok):void{global $n;if(!$ok)throw new RuntimeException('Restore assertion failed');++$n;}
$stage='load';
try{
    $root=dirname(__DIR__);require_once $root.'/src/identity-runtime.php';require_once $root.'/src/publication-runtime.php';
    foreach(['MariaDbLab','MigrationPlan','SchemaSecurity','PdoSchemaSecurity'] as $class)require_once $root.'/src/Infrastructure/'.$class.'.php';
    $config=DatabaseConfig::load($argv[2],$argv[3],$root);MariaDbLab::target($config->database);
    $db=$config->connect();
    expect($db->query('SELECT DATABASE()')->fetchColumn()===$config->database&&str_contains((string)$db->query('SELECT VERSION()')->fetchColumn(),'MariaDB'));
    PdoSchemaSecurity::objects($db);
    $stage='ledger';
    $inventory=MigrationPlan::inventory($root.'/database/migrations');
    $ledger=$db->query('SELECT name,sha256,state,started_at,finished_at FROM celebritte_schema_ledger ORDER BY name')->fetchAll(PDO::FETCH_ASSOC);
    expect(count($inventory)===1&&count($ledger)===1&&$ledger[0]['state']==='APPLIED'&&$ledger[0]['finished_at']!==null);
    // Verify against the exact migration bytes, not merely the restored ledger.
    expect($ledger[0]['name']==='001_identity_tenancy.sql'&&hash_equals(hash_file('sha256',$root.'/database/migrations/001_identity_tenancy.sql'),$ledger[0]['sha256']));
    $stage='foreign-keys';
    // Foreign key checks are disabled during ordinary logical import. Independently reject orphan rows
    // for every FK including composite keys, using only bounded trusted metadata identifiers.
    $keys=$db->query("SELECT TABLE_NAME,CONSTRAINT_NAME,COLUMN_NAME,REFERENCED_TABLE_NAME,REFERENCED_COLUMN_NAME,(REFERENCED_TABLE_SCHEMA=DATABASE()) AS local_schema FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA=DATABASE() AND REFERENCED_TABLE_NAME IS NOT NULL ORDER BY TABLE_NAME,CONSTRAINT_NAME,ORDINAL_POSITION")->fetchAll(PDO::FETCH_ASSOC);
    expect(count($keys)>0&&count($keys)<=1000);
    $groups=[];
    $id=static function(string $s):string{if(!preg_match('/\A[a-zA-Z0-9_]{1,64}\z/D',$s))throw new RuntimeException('Unsafe metadata identifier');return chr(96).$s.chr(96);};
    foreach($keys as $k){
        expect((int)$k['local_schema']===1);
        $groups[$k['TABLE_NAME']][$k['CONSTRAINT_NAME']][]=$k;
    }
    foreach($groups as $table=>$constraints)foreach($constraints as $parts){
        $joins=[];$present=[];$ref=$parts[0]['REFERENCED_TABLE_NAME'];
        foreach($parts as $k){if($k['REFERENCED_TABLE_NAME']!==$ref)throw new RuntimeException('Inconsistent FK');$col=$id($k['COLUMN_NAME']);$joins[]='p.'.$id($k['REFERENCED_COLUMN_NAME']).'=c.'.$col;$present[]='c.'.$col.' IS NOT NULL';}
        // MATCH SIMPLE: any NULL in the child composite key exempts that row.
        $sql='SELECT COUNT(*) FROM '.$id($table).' c WHERE '.implode(' AND ',$present).' AND NOT EXISTS (SELECT 1 FROM '.$id($ref).' p WHERE '.implode(' AND ',$joins).')';
        expect((int)$db->query($sql)->fetchColumn()===0);
    }
    $stage='application';
    $kind=$argv[4];
    expect(in_array($kind,['identity','lifecycle','organizer','timing','remember','billing','guest','admin-oidc','publication-admin'],true));
    expect((int)$db->query('SELECT COUNT(*) FROM users')->fetchColumn()>0);
    if($kind==='publication-admin'){
        $service=new PdoPublishedEventReader($db,StudioProjectValidator::fromCatalog(),'lab','sandbox',false);
        $a=$service->readPublicBySlug('lab-owner-a','lab-race');$b=$service->readPublicBySlug('lab-owner-b','lab-race');
        expect(($a===null)!==($b===null));$p=$a??$b;
        expect($p['project']['title']==='Synthetic original'&&$p['metadata']->indexable===false);
        foreach(['lab-owner-a','lab-owner-b'] as $profile)expect($service->readPublicBySlug($profile,'lab-event')===null);
        expect((int)$db->query('SELECT COUNT(*) FROM billing_entitlements WHERE revoked_at IS NOT NULL')->fetchColumn()===1);
        expect((int)$db->query('SELECT COUNT(*) FROM billing_free_grants')->fetchColumn()===3);
    }
    expect(!$db->inTransaction());
    echo "RESTORED_DB_LAB_OK: ".$kind."; ".$n." assertions; no production approval\n";
}catch(Throwable){fwrite(STDERR,"Restore verification not confirmed at ".$stage."; assertion ".($n+1)."; discard isolated schema\n");exit(1);}
