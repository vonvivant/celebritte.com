<?php
declare(strict_types=1);
// Output bearer only to a private redirected regular file, never to terminal/log.
if (PHP_SAPI!=='cli') {http_response_code(404);exit(1);}
ini_set('display_errors','0');ini_set('log_errors','0');ini_set('zend.exception_ignore_args','1');
$mode=$argv[1]??'';
if ($argc!==4||!in_array($mode,['--issue','--purge'],true)) {fwrite(STDERR,"Usage: organizer-unsubscribe-lab.php --issue|--purge DB_CONFIG WEB_ROOT\n");exit(2);}
use Celebritte\Event\PdoOrganizerUnsubscribe;
use Celebritte\Infrastructure\{DatabaseConfig,PhpRuntime};
try {
    $root=dirname(__DIR__);require_once $root.'/src/organizer-runtime.php';require_once $root.'/src/publication-runtime.php';
    PhpRuntime::assertSupported();$db=DatabaseConfig::load($argv[2],$argv[3],$root);
    if (!preg_match('/\Acelebritte_lab_[a-z0-9_]{1,40}\z/D',$db->database)) throw new RuntimeException('Disposable lab database required');
    if ($mode==='--issue') {
        $out=fstat(STDOUT);
        if ($out===false||($out['mode']&0177777)!==0100600||$out['nlink']!==1||$out['size']!==0) throw new RuntimeException('Empty private output file required');
        $raw=stream_get_contents(STDIN,257);if (!is_string($raw)||strlen($raw)>256||!feof(STDIN)) throw new RuntimeException('Invalid mailbox input');
        $address=preg_replace('/\r?\n\z/D','',$raw);unset($raw);
    }
    $pdo=$db->connect();
    if ($pdo->query('SELECT DATABASE()')->fetchColumn()!==$db->database||!str_contains((string)$pdo->query('SELECT VERSION()')->fetchColumn(),'MariaDB')) throw new RuntimeException('Unexpected database');
    $store=new PdoOrganizerUnsubscribe($pdo);
    if ($mode==='--purge') {echo json_encode(['purged'=>$store->purgeExpired()],JSON_THROW_ON_ERROR)."\n";exit(0);}
    $link=\Celebritte\Http\OrganizerUnsubscribeLab::link($store->issue($address))."\n";
    if (fwrite(STDOUT,$link)!==strlen($link)||!fflush(STDOUT)) throw new RuntimeException('Private output not confirmed');
} catch (Throwable) {fwrite(STDERR,"Unsubscribe laboratory operation not confirmed.\n");exit(1);}
