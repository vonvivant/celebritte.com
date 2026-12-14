<?php
declare(strict_types=1);
// Trusted offline operator tool. Mailbox read from stdin, never command line, output or logs.
if (PHP_SAPI!=='cli') {http_response_code(404);exit(1);}
ini_set('display_errors','0');ini_set('log_errors','0');ini_set('zend.exception_ignore_args','1');
$mode=$argv[1]??'';
if (!in_array($mode,['--status','--block','--release'],true)||$argc!==($mode==='--status'?4:5)) {
    fwrite(STDERR,"Usage: organizer-mail-suppression-lab.php --status|--block|--release DB_CONFIG WEB_ROOT [REASON|EXPECTED_VERSION] < private-mailbox-file\n");exit(2);
}
use Celebritte\Event\PdoOrganizerMailSuppression;
use Celebritte\Infrastructure\{DatabaseConfig,PhpRuntime};
try {
    $root=dirname(__DIR__);require_once $root.'/src/organizer-runtime.php';
    PhpRuntime::assertSupported();
    $db=DatabaseConfig::load($argv[2],$argv[3],$root);
    if (!preg_match('/\Acelebritte_lab_[a-z0-9_]{1,40}\z/D',$db->database)) throw new RuntimeException('Disposable lab database required');
    $raw=stream_get_contents(STDIN,257);
    if (!is_string($raw)||strlen($raw)>256||!feof(STDIN)) throw new RuntimeException('Invalid mailbox input');
    $address=preg_replace('/\r?\n\z/D','',$raw);
    $key=PdoOrganizerMailSuppression::digest($address);unset($address,$raw);
    if ($mode==='--block'&&!in_array($argv[4],['unsubscribe','hard_bounce','complaint','operator'],true)) throw new RuntimeException('Invalid reason');
    if ($mode==='--release'&&!preg_match('/\A[1-9][0-9]{0,17}\z/D',$argv[4])) throw new RuntimeException('Invalid version');
    $pdo=$db->connect();
    if ($pdo->query('SELECT DATABASE()')->fetchColumn()!==$db->database||!str_contains((string)$pdo->query('SELECT VERSION()')->fetchColumn(),'MariaDB')) throw new RuntimeException('Unexpected database');
    $store=new PdoOrganizerMailSuppression($pdo);
    $result=match($mode){'--status'=>$store->status($key),'--block'=>['result'=>$store->block($key,$argv[4])],'--release'=>['result'=>$store->release($key,(int)$argv[4])]};
    echo json_encode($result,JSON_THROW_ON_ERROR)."\n";
} catch (Throwable) {fwrite(STDERR,"Suppression operation not confirmed; inspect durable state before retry.\n");exit(1);}
