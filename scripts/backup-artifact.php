<?php
declare(strict_types=1);
// Offline only: use trusted, quiescent inputs in private directories; never from HTTP.
if (PHP_SAPI!=='cli') { http_response_code(404); exit(1); }
ini_set('display_errors','0');
ini_set('log_errors','0');
ini_set('zend.exception_ignore_args','1');
require_once __DIR__.'/../src/Infrastructure/BackupEnvelope.php';
use Celebritte\Infrastructure\BackupEnvelope;
try {
    if (!extension_loaded('sodium') || PHP_INT_SIZE!==8) throw new RuntimeException('Runtime unavailable');
    $op=$argv[1]??'';
    if ($op==='keygen' && $argc===3) BackupEnvelope::keygen($argv[2]);
    elseif ($op==='backup' && $argc===5) BackupEnvelope::backup($argv[2],$argv[3],$argv[4]);
    elseif ($op==='verify' && $argc===4) BackupEnvelope::verify($argv[2],$argv[3]);
    elseif ($op==='restore' && $argc===5) BackupEnvelope::restore($argv[2],$argv[3],$argv[4]);
    elseif ($op==='backup-stream' && $argc===5) BackupEnvelope::backupStream($argv[2],$argv[3],$argv[4]);
    elseif ($op==='verify-stream' && $argc===4) BackupEnvelope::verifyStream($argv[2],$argv[3]);
    elseif ($op==='restore-stream' && $argc===5) BackupEnvelope::restoreStream($argv[2],$argv[3],$argv[4]);
    elseif ($op==='backup-set' && $argc>=5 && $argc<=36) {
        $sources=[];
        foreach(array_slice($argv,4) as $arg){
            $parts=explode('=',$arg,2);
            if(count($parts)!==2||isset($sources[$parts[0]]))throw new InvalidArgumentException('Invalid member');
            $sources[$parts[0]]=$parts[1];
        }
        BackupEnvelope::backupSet($argv[2],$argv[3],$sources);
    }
    elseif ($op==='verify-set' && $argc===4) BackupEnvelope::verifySet($argv[2],$argv[3]);
    elseif ($op==='restore-set' && $argc===5) BackupEnvelope::restoreSet($argv[2],$argv[3],$argv[4]);
    else { fwrite(STDERR,"Usage: backup-artifact.php keygen KEY | backup KEY SOURCE NEW_FILE | verify KEY BACKUP | restore KEY BACKUP NEW_FILE | backup-stream KEY SOURCE NEW_FILE | verify-stream KEY BACKUP | restore-stream KEY BACKUP NEW_FILE | backup-set KEY EMPTY_DIR ROLE=SOURCE [...] | verify-set KEY SET_DIR | restore-set KEY SET_DIR EMPTY_DIR\n"); exit(2); }
    echo "BACKUP_ARTIFACT_OK\n";
} catch (Throwable) { fwrite(STDERR,"Backup artifact operation failed; inspect private paths and state before retry.\n"); exit(1); }
