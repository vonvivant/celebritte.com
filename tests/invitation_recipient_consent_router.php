<?php
declare(strict_types=1);
foreach(['Identity/Credentials','Security/AuthThrottle','Security/GuestThrottle','Security/SessionTransport','Event/InvitationRecipientConsent','Http/GuestEventRouter'] as $file) require_once __DIR__.'/../src/'.$file.'.php';
use Celebritte\Http\{GuestEventBackend,GuestEventRouter,GuestEventResponse};
use Celebritte\Security\{RateLimitStore,GuestThrottle,SessionTransport};
use Celebritte\Event\InvitationRecipientConsentBackend;
final class ConsentQuota implements RateLimitStore {public bool $allowed=true;public function consume(array $rules):bool{return $this->allowed;}}
final class NoGuestAccess implements GuestEventBackend {
    public function redeem(string $workspace,string $event,string $token):?array{throw new LogicException('Unexpected redemption');}
    public function read(string $workspace,string $event,?string $session):?array{throw new LogicException('Unexpected event read');}
    public function leave(string $workspace,string $event,string $session):void{throw new LogicException('Unexpected session mutation');}
}
final class ConsentFixture implements InvitationRecipientConsentBackend {
    public array $calls=[];public ?array $choice=['version'=>'0','enabled'=>false,'expiresAt'=>null,'private'=>'hidden'];public string $result='ENABLED';
    public function view(string $recipientSession,string $workspace,string $event):?array{$this->calls[]=func_get_args();return $this->choice;}
    public function set(string $recipientSession,string $workspace,string $event,int $version,bool $enabled,?string $token):string{$this->calls[]=func_get_args();return $this->result;}
}
$n=0;function ck(bool $v):void{global $n;if(!$v)throw new RuntimeException('Assertion '.($n+1));++$n;}
function send(GuestEventRouter $router,array $server,string $body=''):GuestEventResponse{$f=fopen('php://temp','w+b');fwrite($f,$body);rewind($f);try{return $router->route($server,$f,1000);}finally{fclose($f);}}
$w=str_repeat('a',32);$e=str_repeat('b',32);$token=str_repeat('c',64);$binding=str_repeat('d',64);$digest=hash('sha256',$binding,true);
$base=['HTTPS'=>'on','HTTP_HOST'=>'celebritte.com','REQUEST_URI'=>"/guest-event-lab/$w/$e/mail-consent",'REQUEST_METHOD'=>'GET','REMOTE_ADDR'=>'192.0.2.1','HTTP_COOKIE'=>SessionTransport::SESSION.'='.$binding];
$q=new ConsentQuota;$quota=new GuestThrottle($q,str_repeat('q',32));$transport=new SessionTransport(str_repeat('k',32));$fixture=new ConsentFixture;
$router=new GuestEventRouter(new NoGuestAccess,$quota,transport:$transport,recipientConsent:$fixture);
ck(send(new GuestEventRouter(new NoGuestAccess,$quota,transport:$transport),$base)->status===404&&!$fixture->calls);
foreach([[['HTTP_COOKIE'=>''],403],[['HTTP_COOKIE'=>'__Host-celebritte_guest_'.$e.'='.$token],403],[['HTTP_SEC_FETCH_SITE'=>'cross-site'],403],[['REQUEST_URI'=>$base['REQUEST_URI'].'?token=x'],404],[['REQUEST_METHOD'=>'PUT'],405]] as [$changes,$status])ck(send($router,array_replace($base,$changes))->status===$status&&!$fixture->calls);
$response=send($router,$base);$data=json_decode($response->body(),true);
ck($response->status===200&&array_keys($data)===['version','enabled','expiresAt','csrf']&&$data['version']==='0'&&$fixture->calls===[[$digest,$w,$e]]);
ck(in_array(['Cache-Control','no-store'],$response->headers(),true)&&!str_contains($response->body(),'hidden'));
$csrf=$data['csrf'];$post=fn(string $body,string $csrf)=>array_replace($base,['REQUEST_METHOD'=>'POST','HTTP_ORIGIN'=>'https://celebritte.com','HTTP_SEC_FETCH_SITE'=>'same-origin','CONTENT_TYPE'=>'application/json','CONTENT_LENGTH'=>(string)strlen($body),'HTTP_X_CELEBRITTE_CSRF'=>$csrf]);
$payload=json_encode(['version'=>'0','enabled'=>true,'token'=>$token]);
$wrong=$transport->csrf(SessionTransport::SESSION,$binding,'owner_invitation_delivery',1000);
ck(send($router,$post($payload,$wrong),$payload)->status===403&&count($fixture->calls)===1);
$q->allowed=false;ck(send($router,$post($payload,$csrf),$payload)->status===429&&count($fixture->calls)===1);$q->allowed=true;
foreach(['{"version":"0","enabled":true,"token":null}','{"version":0,"enabled":true,"token":"'.$token.'"}','{"version":"0","enabled":false,"token":"'.$token.'"}','{"version":"0","enabled":true,"enabled":true,"token":"'.$token.'"}','{"version":"2147483648","enabled":false,"token":null}'] as $bad)ck(send($router,$post($bad,$csrf),$bad)->status===400&&count($fixture->calls)===1);
$response=send($router,$post($payload,$csrf),$payload);ck($response->status===200&&end($fixture->calls)===[$digest,$w,$e,0,true,$token]&&json_decode($response->body(),true)===['result'=>'ENABLED']);
$withdraw='{"version":"1","enabled":false,"token":null}';$fixture->result='WITHDRAWN';
ck(send($router,$post($withdraw,$csrf),$withdraw)->status===200&&end($fixture->calls)===[$digest,$w,$e,1,false,null]);
$fixture->result='CONFLICT';ck(send($router,$post($withdraw,$csrf),$withdraw)->status===409);
$fixture->result='DENIED';ck(send($router,$post($withdraw,$csrf),$withdraw)->status===404);
$fixture->choice=null;ck(send($router,$base)->status===404);
$fixture->choice=['version'=>'1','enabled'=>true,'expiresAt'=>null];ck(send($router,$base)->status===503);
echo "$n recipient consent HTTP route checks passed (backend double)\n";
