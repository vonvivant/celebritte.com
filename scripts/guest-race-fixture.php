<?php
declare(strict_types=1);

/** Two independent PHP processes, each with its own native connection and a bounded lock wait.
 * Parent holds the fixture event rows until both workers are connected and released.
 * Only constant outcome labels leave the workers; credentials travel over private stdin pipes.
 */
function raceGuest(PDO $db,string $config,string $webRoot,array $left,array $right):array
{
    if($db->inTransaction())throw new LogicException('Invalid race fixture');
    $parent=(int)$db->query('SELECT CONNECTION_ID()')->fetchColumn();$children=[];$results=[];
    $deadlocks=static fn():int=>(int)$db->query("SHOW GLOBAL STATUS LIKE 'Innodb_deadlocks'")->fetchColumn(1);
    $before=$deadlocks();
    $read=static function($pipe):string{
        $line=fgets($pipe,128);
        if(!is_string($line)||!str_ends_with($line,"\n")||stream_get_meta_data($pipe)['timed_out'])throw new RuntimeException('Worker response unavailable');
        return trim($line);
    };
    try{
        foreach([$left,$right] as $f){
            $pipes=[];$process=proc_open([PHP_BINARY,__DIR__.'/guest-race-worker.php','--disposable',$config,$webRoot],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes,null,null,['bypass_shell'=>true]);
            if(!is_resource($process))throw new RuntimeException('Worker spawn failed');
            $children[]=['p'=>$process,'pipes'=>$pipes];
            stream_set_timeout($pipes[1],12);stream_set_timeout($pipes[2],12);
            $line=json_encode(['parent'=>$parent]+$f,JSON_THROW_ON_ERROR)."\n";
            if(fwrite($pipes[0],$line)!==strlen($line)||!fflush($pipes[0]))throw new RuntimeException('Worker setup failed');
        }
        foreach($children as $child)if($read($child['pipes'][1])!=='READY')throw new RuntimeException('Worker not ready');
        if(!$db->beginTransaction())throw new RuntimeException('Fixture lock failed');
        $q=$db->prepare('SELECT id FROM events WHERE workspace_id=? AND id=? FOR UPDATE');
        $scopes=[];foreach([$left,$right] as $f)$scopes[$f['w'].$f['e']]=[$f['w'],$f['e']];
        ksort($scopes,SORT_STRING);
        foreach($scopes as [$w,$e])if(!$q->execute([hex2bin($w),hex2bin($e)])||$q->fetchColumn()!==hex2bin($e))throw new RuntimeException('Fixture scope missing');
        foreach($children as $child)if(fwrite($child['pipes'][0],"GO\n")!==3||!fflush($child['pipes'][0]))throw new RuntimeException('Worker release failed');
        // Both processes are live while the parent owns the fixture event locks.
        usleep(100000);
        foreach($children as $child)if(!proc_get_status($child['p'])['running'])throw new RuntimeException('Worker exited before lock release');
        if(!$db->commit())throw new RuntimeException('Fixture lock release failed');
        foreach($children as $child)$results[]=$read($child['pipes'][1]);
        foreach($children as &$child){
            foreach($child['pipes'] as $pipe)fclose($pipe);$child['pipes']=[];
            $exit=proc_close($child['p']);$child['p']=null;
            if($exit!==0)throw new RuntimeException('Worker exit not confirmed');
        }unset($child);
        sort($results,SORT_STRING);return $results;
    }catch(Throwable $failure){
        // Numeric counters only; never print InnoDB deadlock traces, SQL, or credentials.
        fwrite(STDERR,'Race failed; InnoDB deadlock delta: '.max(0,$deadlocks()-$before)."\n");
        throw $failure;
    }finally{
        if($db->inTransaction())$db->rollBack();
        foreach($children as $child){
            if(is_resource($child['p']))proc_terminate($child['p']);
            foreach($child['pipes'] as $pipe)if(is_resource($pipe))fclose($pipe);
            if(is_resource($child['p']))proc_close($child['p']);
        }
    }
}
