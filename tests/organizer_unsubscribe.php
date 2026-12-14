<?php
declare(strict_types=1);
foreach (['Identity/Credentials','Event/OwnerEvents','Event/OrganizerOutboxWorker','Event/PdoOrganizerMailSuppression','Event/PdoOrganizerUnsubscribe','Event/UnsubscribeLinkMailTransport','Security/AuthThrottle','Security/UnsubscribeThrottle','Http/GuestEventRouter','Http/OrganizerUnsubscribeLab','Http/PublicationLabEntry'] as $file) require __DIR__.'/../src/'.$file.'.php';
use Celebritte\Event\{PdoOrganizerUnsubscribe as U,PdoOrganizerMailSuppression as S,OrganizerUnsubscribeBackend,OrganizerUnsubscribeIssuer,OrganizerMailTransport,UnsubscribeLinkMailTransport};
use Celebritte\Http\{OrganizerUnsubscribeLab as Lab,GuestEventResponse};
use Celebritte\Security\{RateLimitStore,UnsubscribeThrottle};
set_error_handler(static function(int $n,string $m):never{throw new ErrorException($m,0,$n);});
final class UnsubscribeQuota implements RateLimitStore {
    public array $calls=[];public bool $allow=true;
    public function consume(array $rules):bool{$this->calls[]=$rules;return $this->allow;}
}
final class UnsubscribeBackend implements OrganizerUnsubscribeBackend,OrganizerUnsubscribeIssuer {
    public array $calls=[];public bool $fail=false;
    public function unsubscribe(string $token):void{if($this->fail)throw new RuntimeException('fixture');$this->calls[]=$token;}
    public function issue(string $address):string{if($this->fail)throw new RuntimeException('fixture');$this->calls[]=$address;return str_repeat('a',64);}
}
final class UnsubscribeMail implements OrganizerMailTransport {
    public array $calls=[];
    public function send(string $address,string $subject,string $body):string{$this->calls[]=[$address,$subject,$body];return 'accepted';}
}
final class UnsubscribeStatement extends PDOStatement {
    public function __construct(private mixed $v,private array $params=[],private int $changed=0,private bool $random=false){}
    public function execute(?array $params=null):bool{
        if($this->random){if(count($params)!==2||strlen($params[0])!==32||$params[1]!==$this->params[1])throw new RuntimeException('Invalid issuance params');$this->params=$params;}
        elseif($params!==$this->params)throw new RuntimeException('Wrong params');return true;
    }
    public function fetchColumn(int $column=0):mixed{return $this->v;}
    public function fetch(int $mode=PDO::FETCH_DEFAULT,int $cursorOrientation=PDO::FETCH_ORI_NEXT,int $cursorOffset=0):mixed{return $this->v;}
    public function rowCount():int{return $this->changed;}
}
final class UnsubscribePdo extends PDO {
    public bool $active=false;public array $log=[];
    public function __construct(public array $queue){}
    public function getAttribute(int $a):mixed{return match($a){PDO::ATTR_DRIVER_NAME=>'mysql',PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,default=>false};}
    public function inTransaction():bool{return $this->active;}
    public function query(string $query,?int $fetchMode=null,mixed ...$args):PDOStatement|false{if($query!=='SELECT @@autocommit'||$this->active)throw new RuntimeException('Wrong query');return new UnsubscribeStatement(1);}
    public function beginTransaction():bool{$this->active=true;$this->log[]='begin';return true;}
    public function commit():bool{$this->active=false;$this->log[]='commit';return true;}
    public function rollBack():bool{$this->active=false;$this->log[]='rollback';return true;}
    public function prepare(string $query,array $options=[]):PDOStatement|false{
        if(!$this->queue)throw new RuntimeException('Unexpected statement');
        [$fragments,$v,$p,$affected,$active,$random]=array_shift($this->queue);
        if($active!==$this->active)throw new RuntimeException('Invalid transaction');
        foreach($fragments as $fragment)if(!str_contains($query,$fragment))throw new RuntimeException('Wrong SQL');
        return new UnsubscribeStatement($v,$p,$affected,$random);
    }
}
$n=0;function ck(bool $ok):void{global $n;if(!$ok)throw new RuntimeException('Assertion '.($n+1));++$n;}
function reject(callable $f):void{try{$f();throw new LogicException('Expected failure');}catch(InvalidArgumentException){ck(true);}}
$t=str_repeat('a',64);$body='token='.$t;$q=new UnsubscribeQuota();$quota=new UnsubscribeThrottle($q,str_repeat('k',32));$backend=new UnsubscribeBackend();$calls=0;
$factory=function()use(&$calls,$backend){++$calls;return $backend;};
$base=['HTTPS'=>'on','HTTP_HOST'=>'celebritte.com','REQUEST_URI'=>Lab::PATH,'REQUEST_METHOD'=>'GET','REMOTE_ADDR'=>'192.0.2.1'];
$post=array_replace($base,['REQUEST_METHOD'=>'POST','HTTP_ORIGIN'=>'https://celebritte.com','HTTP_SEC_FETCH_SITE'=>'same-origin','CONTENT_TYPE'=>'application/x-www-form-urlencoded','CONTENT_LENGTH'=>'70']);
function send(bool $enabled,array $s,string $body,UnsubscribeThrottle $q,callable $f):GuestEventResponse{$h=fopen('php://temp','w+b');fwrite($h,$body);rewind($h);try{return Lab::dispatch($enabled,$s,$h,$q,$f);}finally{fclose($h);}}
$r=send(true,$base,'',$quota,$factory);ck($r->status===200&&str_contains($r->body(),'history.replaceState')&&str_contains($r->body(),"credentials:'omit'")&&$calls===0&&$q->calls===[]);
ck(in_array(['Cache-Control','no-store'],$r->headers(),true)&&in_array(['Referrer-Policy','no-referrer'],$r->headers(),true)&&in_array(['X-Robots-Tag','noindex, nofollow'],$r->headers(),true));
ck(Lab::link($t)==='https://celebritte.com/mail-preferences-lab#'.$t);reject(fn()=>Lab::link('bad'));
foreach([[['HTTPS'=>'off'],403],[['HTTP_HOST'=>'evil.invalid'],403],[['HTTP_X_FORWARDED_HOST'=>'evil'],400],[['REQUEST_URI'=>Lab::PATH.'?token='.$t],404],[['REQUEST_METHOD'=>'PUT'],405],[['REMOTE_ADDR'=>'bad'],400],[['HTTP_ORIGIN'=>'https://evil.invalid'],403],[['HTTP_SEC_FETCH_SITE'=>'cross-site'],403],[['CONTENT_TYPE'=>'text/plain'],415],[['CONTENT_LENGTH'=>'71'],413],[['CONTENT_LENGTH'=>'070'],400],[['CONTENT_LENGTH'=>'69'],400]] as [$bad,$status])ck(send(true,array_replace($post,$bad),$body,$quota,$factory)->status===$status);
$missing=$post;unset($missing['CONTENT_LENGTH']);ck(send(true,$missing,$body,$quota,$factory)->status===411);
ck(send(false,$post,$body,$quota,$factory)->status===503);
ck(send(true,$post,'token='.str_repeat('X',64),$quota,$factory)->status===400);
ck(send(true,$base,$body,$quota,$factory)->status===400);
ck($calls===0&&$q->calls===[]);
$q->allow=false;ck(send(true,$post,$body,$quota,$factory)->status===429&&$calls===0);$q->allow=true;
$r=send(true,$post,$body,$quota,$factory);ck($r->status===200&&$r->body()==='{"processed":true}'&&$backend->calls===[$t]&&$calls===1);
ck(!str_contains($r->body(),$t)&&count($q->calls)===2);
$backend->fail=true;ck(send(true,$post,$body,$quota,$factory)->status===503);$backend->fail=false;
$quota->allow('::ffff:192.0.2.1');ck($q->calls[0]===end($q->calls));
$quota->allow('2001:db8:1:2::1');$ip=end($q->calls);$quota->allow('2001:db8:1:2::2');ck($ip===end($q->calls));reject(fn()=>$quota->allow('bad'));
$address='owner@example.invalid';$digest=S::digest($address);$key=hex2bin($digest);$td=hash('sha256',$t,true);
$issue=[['INSERT INTO organizer_mail_unsubscribe_tokens','INTERVAL 90 DAY'],false,[null,$key],1,false,true];
$db=new UnsubscribePdo([$issue]);$issued=(new U($db))->issue($address);ck(preg_match('/\A[0-9a-f]{64}\z/D',$issued)===1&&$db->queue===[]);
$lookup=[['expires_at>UTC_TIMESTAMP(6)','issued_at<=UTC_TIMESTAMP(6)'],$digest,[$td],0,false,false];
$none=$lookup;$none[1]=false;
$lock=[['organizer_mail_suppression','FOR UPDATE'],false,[$key],0,true,false];
$insert=[['INSERT INTO organizer_mail_suppression'],false,[$key,'unsubscribe'],1,true,false];
$db=new UnsubscribePdo([$lookup,$lock,$insert]);(new U($db))->unsubscribe($t);ck($db->queue===[]&&end($db->log)==='commit');
$db=new UnsubscribePdo([$none]);(new U($db))->unsubscribe($t);ck($db->queue===[]&&$db->log===[]);
$already=$lock;$already[1]=['reason'=>'complaint','blocked'=>1,'version'=>'2'];
$db=new UnsubscribePdo([$lookup,$already]);(new U($db))->unsubscribe($t);ck($db->queue===[]&&end($db->log)==='commit');
$purge=[['DELETE FROM organizer_mail_unsubscribe_tokens','LIMIT 500'],false,[],7,false,false];
$db=new UnsubscribePdo([$purge]);ck((new U($db))->purgeExpired()===7&&$db->queue===[]);
reject(fn()=>(new U($db))->purgeExpired(1001));reject(fn()=>(new U($db))->unsubscribe('bad'));
$read=[['SELECT reason,blocked,version'],false,[$key],0,false,false];
$db=new UnsubscribePdo([$read]);$mail=new UnsubscribeMail();$wrapper=new UnsubscribeLinkMailTransport($mail,$backend,new S($db));
ck($wrapper->send($address,'Reminder','Body')==='accepted'&&$db->queue===[]&&count($mail->calls)===1&&str_contains($mail->calls[0][2],Lab::link($t)));
$backend->fail=true;$db=new UnsubscribePdo([]);$mail=new UnsubscribeMail();ck((new UnsubscribeLinkMailTransport($mail,$backend,new S($db)))->send($address,'Reminder','Body')==='transient_failure'&&$mail->calls===[]);$backend->fail=false;
$blocked=$read;$blocked[1]=['reason'=>'unsubscribe','blocked'=>1,'version'=>'1'];$db=new UnsubscribePdo([$blocked]);$mail=new UnsubscribeMail();ck((new UnsubscribeLinkMailTransport($mail,$backend,new S($db)))->send($address,'Reminder','Body')==='suppressed'&&$mail->calls===[]);
$pubFactory=static function(){throw new LogicException('Publication factory must not run');};
$mount=function(bool $enabled,array $server,string $body,bool $configured)use($pubFactory,$quota,$factory):GuestEventResponse{
    $stream=fopen('php://temp','w+b');fwrite($stream,$body);rewind($stream);
    try{return \Celebritte\Http\PublicationLabEntry::dispatch($enabled,$server,$stream,1000,$pubFactory,null,$configured?$quota:null,$configured?$factory:null);}
    finally{fclose($stream);}
};
$before=$calls;ck($mount(false,$base,'',true)->status===503&&$calls===$before);
ck($mount(true,$base,'',false)->status===404&&$calls===$before);
ck($mount(true,$base,'',true)->status===200&&$calls===$before);
ck($mount(true,$post,$body,true)->status===200&&$calls===$before+1);
ck($mount(true,array_replace($post,['REQUEST_URI'=>Lab::PATH.'?token='.$t]),$body,true)->status===404&&$calls===$before+1);
echo "$n unsubscribe route, retention and transport checks passed\n";
