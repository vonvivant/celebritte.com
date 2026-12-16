<?php
declare(strict_types=1);
require __DIR__.'/../src/identity-mail-runtime.php';
use Celebritte\Infrastructure\{IdentityMailKeyConfig,IdentityConfig};
use Celebritte\Identity\Credentials;
use Celebritte\Event\OrganizerMailTransport;
$n=0;function ck(bool $ok):void{global $n;if(!$ok)throw new RuntimeException('Assertion '.($n+1));++$n;}
function reject(callable $f):void{try{$f();}catch(Throwable){ck(true);return;}ck(false);}
$base=sys_get_temp_dir().'/cele-idmail-'.bin2hex(random_bytes(12));mkdir($base,0700);
foreach(['web','app','key','smtp','identity','identity/quotas'] as $p)mkdir($base.'/'.$p,0700);
$key=random_bytes(32);$quota=random_bytes(32);$path=$base.'/key/identity-mail.hex';$recipients=$base.'/key/lab-recipients.json';
function put(string $p,string $s):void{if(file_put_contents($p,$s)!==strlen($s)||!chmod($p,0600))throw new RuntimeException('Fixture failed');}
$load=fn()=>IdentityMailKeyConfig::load($base.'/key',$base.'/web',$base.'/app');
try{
    put($path,bin2hex($key)."\n");put($recipients,json_encode(['one@example.invalid','two@example.invalid'],JSON_THROW_ON_ERROR));
    $cfg=$load();ck($cfg instanceof IdentityMailKeyConfig);
    $cfg->assertDisjoint($base.'/smtp');ck(true);reject(fn()=>$cfg->assertDisjoint($base));reject(fn()=>$cfg->assertDisjoint($base.'/key'));
    $inner=new class implements OrganizerMailTransport{public int $calls=0;public function send(string $address,string $subject,string $body):string{++$this->calls;return 'accepted';}};
    $mail=$cfg->laboratoryTransport($inner);ck($mail->send('one@example.invalid','Synthetic','Body')==='accepted'&&$inner->calls===1);
    ck($mail->send('three@example.invalid','Synthetic','Body')==='suppressed'&&$inner->calls===1);
    foreach(['[]','["ONE@example.invalid"]','["one@example.invalid","one@example.invalid"]','["*"]','{"x":"one@example.invalid"}'] as $bad){put($recipients,$bad);reject(fn()=>$cfg->laboratoryTransport($inner));}
    put($recipients,'["one@example.invalid"]');
    chmod($recipients,0644);reject(fn()=>$cfg->laboratoryTransport($inner));chmod($recipients,0600);
    foreach([str_repeat('0',64)."\n",strtoupper(bin2hex($key))."\n",bin2hex($key),str_repeat('a',66)] as $bad){put($path,$bad);reject($load);}
    put($path,bin2hex($key)."\n");chmod($path,0644);reject($load);chmod($path,0600);
    link($path,$base.'/key/hard');reject($load);unlink($base.'/key/hard');
    rename($path,$base.'/key/target');symlink($base.'/key/target',$path);reject($load);unlink($path);rename($base.'/key/target',$path);
    chmod($base.'/key',0755);reject($load);chmod($base.'/key',0700);
    reject(fn()=>IdentityMailKeyConfig::load($base.'/app',$base.'/web',$base.'/app'));
    foreach(['csrf.hex'=>bin2hex($key)."\n",'quota.hex'=>bin2hex($quota)."\n",'dummy.hash'=>Credentials::hashPassword(bin2hex(random_bytes(24)))."\n",'quotas/quota.lock'=>'','quotas/quota.json'=>'{"last":0,"buckets":[]}'] as $p=>$s)put($base.'/identity/'.$p,$s);
    $identity=IdentityConfig::load($base.'/identity',$base.'/web',$base.'/app');reject(fn()=>$cfg->assertSeparate($identity));
    put($base.'/identity/csrf.hex',bin2hex(random_bytes(32))."\n");
    $identity=IdentityConfig::load($base.'/identity',$base.'/web',$base.'/app');$cfg->assertSeparate($identity);ck(true);
    ob_start();var_dump($cfg,$mail);$dump=ob_get_clean();ck(!str_contains($dump,$key)&&!str_contains($dump,'one@example.invalid')&&str_contains($dump,'[redacted]'));
    reject(fn()=>serialize($cfg));reject(fn()=>serialize($mail));
}finally{
    foreach([$path,$recipients,$base.'/key/hard',$base.'/key/target'] as $p)if(is_file($p)||is_link($p))unlink($p);
    foreach(['csrf.hex','quota.hex','dummy.hash','quotas/quota.lock','quotas/quota.json'] as $p)if(is_file($base.'/identity/'.$p))unlink($base.'/identity/'.$p);
    foreach(['identity/quotas','identity','key','smtp','app','web'] as $p)rmdir($base.'/'.$p);rmdir($base);
}
echo "$n identity mail private configuration checks passed\n";
