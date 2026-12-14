<?php
declare(strict_types=1);
require __DIR__.'/../src/Event/GuestInvitationDelivery.php';
use Celebritte\Event\{GuestInvitationDeliveryStore,GuestInvitationDelivery,OrganizerMailTransport,InvitationRecipientPolicy,InvitationConsentGate};
final class DeliveryStore implements GuestInvitationDeliveryStore{
    public array $calls=[];public bool $allow=true,$eligible=true,$complete=true;public ?string $claim=null;
    public function reserve(string $owner,string $workspace,string $event,string $grant,string $tokenDigest):?string{$this->calls[]=['reserve',$tokenDigest];if(!$this->allow||$this->claim!==null)return null;return $this->claim=str_repeat('f',32);}
    public function eligible(string $owner,string $workspace,string $event,string $grant,string $tokenDigest,string $claim):bool{$this->calls[]=['eligible',$claim];return $this->eligible;}
    public function complete(string $workspace,string $event,string $grant,string $claim,string $status):bool{$this->calls[]=['complete',$claim,$status];return $this->complete;}
    public function history(string $owner,string $workspace,string $event):?array{return [];}
}
final class DeliveryRecipientPolicy implements InvitationRecipientPolicy{
    public int $reads=0;public bool $allowed=true,$fail=false;
    public function permits(string $address):bool{++$this->reads;if($this->fail)throw new RuntimeException('fixture');return $this->allowed;}
}
final class DeliveryConsent implements InvitationConsentGate{
    public array $calls=[];public bool $allowed=true,$fail=false;
    public function permitsInvitation(string $workspace,string $event,string $address):bool{$this->calls[]=func_get_args();if($this->fail)throw new RuntimeException('fixture');return $this->allowed;}
}
final class DeliveryMail implements OrganizerMailTransport{
    public array $calls=[];public string $result='accepted';public bool $fail=false;
    public function send(string $address,string $subject,string $body):string{$this->calls[]=[$address,$subject,$body];if($this->fail)throw new RuntimeException('fixture');return $this->result;}
}
$n=0;function ck(bool $ok):void{global $n;if(!$ok)throw new RuntimeException('Assertion '.($n+1));++$n;}
$w=str_repeat('a',32);$e=str_repeat('b',32);$g=str_repeat('c',32);$token=str_repeat('d',64);$owner=str_repeat('o',32);
$invoke=fn(GuestInvitationDelivery $s,string $locale='es',string $address='guest@example.invalid',bool $consent=true)=>$s->send($owner,$w,$e,$g,$token,$address,$locale,$consent);
foreach(['accepted'=>'SMTP_ACCEPTED','transient_failure'=>'TRANSIENT_FAILURE','permanent_failure'=>'PERMANENT_FAILURE','suppressed'=>'SUPPRESSED','unknown'=>'UNCERTAIN'] as $result=>$status){
    $store=new DeliveryStore;$mail=new DeliveryMail;$mail->result=$result;$s=new GuestInvitationDelivery($store,$mail,new DeliveryRecipientPolicy,new DeliveryConsent);
    ck($invoke($s)===$status&&array_column($store->calls,0)===['reserve','eligible','complete']&&$store->calls[0][1]===hash('sha256',$token,true));
    ck(count($mail->calls)===1&&$mail->calls[0][0]==='guest@example.invalid'&&str_contains($mail->calls[0][2],"/guest-view-lab/$w/$e\n\n")&&str_contains($mail->calls[0][2],"\n".$token."\n")&&!str_contains($mail->calls[0][2],'#access='));
    ck($invoke($s)==='DENIED'&&count($mail->calls)===1);
}
$store=new DeliveryStore;$store->eligible=false;$mail=new DeliveryMail;$s=new GuestInvitationDelivery($store,$mail,new DeliveryRecipientPolicy,new DeliveryConsent);ck($invoke($s)==='SUPPRESSED'&&$mail->calls===[]);
$store=new DeliveryStore;$mail=new DeliveryMail;$mail->fail=true;$s=new GuestInvitationDelivery($store,$mail,new DeliveryRecipientPolicy,new DeliveryConsent);ck($invoke($s)==='UNCERTAIN'&&count($mail->calls)===1);
$store=new DeliveryStore;$store->complete=false;$mail=new DeliveryMail;$s=new GuestInvitationDelivery($store,$mail,new DeliveryRecipientPolicy,new DeliveryConsent);try{$invoke($s);throw new LogicException('Expected failure');}catch(RuntimeException $x){ck($x->getMessage()==='Invitation delivery completion unconfirmed; do not retry');}ck($invoke($s)==='DENIED'&&count($mail->calls)===1);
foreach([['bad','guest@example.invalid',true],['es',"a@example.invalid\r\nBcc:evil",true],['es','guest@example.invalid',false]] as [$locale,$address,$consent]){
    $store=new DeliveryStore;$mail=new DeliveryMail;$s=new GuestInvitationDelivery($store,$mail,new DeliveryRecipientPolicy,new DeliveryConsent);try{$invoke($s,$locale,$address,$consent);throw new LogicException('Expected rejection');}catch(InvalidArgumentException){ck(!$store->calls&&!$mail->calls);}
}
foreach(['en'=>'Your invitation','pt'=>'Seu convite'] as $locale=>$subject){$store=new DeliveryStore;$mail=new DeliveryMail;$s=new GuestInvitationDelivery($store,$mail,new DeliveryRecipientPolicy,new DeliveryConsent);ck($invoke($s,$locale)==='SMTP_ACCEPTED'&&str_contains($mail->calls[0][1],$subject));}
$store=new DeliveryStore;$mail=new DeliveryMail;$policy=new DeliveryRecipientPolicy;$policy->allowed=false;
$s=new GuestInvitationDelivery($store,$mail,$policy,new DeliveryConsent);ck($invoke($s)==='SUPPRESSED'&&$policy->reads===1&&$mail->calls===[]&&$store->calls[2][2]==='SUPPRESSED');
ck($invoke($s)==='DENIED'&&$policy->reads===1);
$store=new DeliveryStore;$mail=new DeliveryMail;$policy=new DeliveryRecipientPolicy;$policy->fail=true;
$s=new GuestInvitationDelivery($store,$mail,$policy,new DeliveryConsent);ck($invoke($s)==='TRANSIENT_FAILURE'&&$mail->calls===[]&&$store->calls[2][2]==='TRANSIENT_FAILURE');
ck($invoke($s)==='DENIED'&&$policy->reads===1);
$store=new DeliveryStore;$store->eligible=false;$mail=new DeliveryMail;$policy=new DeliveryRecipientPolicy;
$s=new GuestInvitationDelivery($store,$mail,$policy,new DeliveryConsent);ck($invoke($s)==='SUPPRESSED'&&$policy->reads===0&&$mail->calls===[]);
foreach([false,true] as $failure){
    $store=new DeliveryStore;$mail=new DeliveryMail;$policy=new DeliveryRecipientPolicy;$consentGate=new DeliveryConsent;$consentGate->allowed=false;$consentGate->fail=$failure;
    $s=new GuestInvitationDelivery($store,$mail,$policy,$consentGate);
    ck($invoke($s)===($failure?'TRANSIENT_FAILURE':'SUPPRESSED')&&$mail->calls===[]&&$policy->reads===0&&$consentGate->calls===[[$w,$e,'guest@example.invalid']]);
    ck($invoke($s)==='DENIED'&&count($consentGate->calls)===1);
}
$store=new DeliveryStore;$mail=new DeliveryMail;$policy=new DeliveryRecipientPolicy;$consentGate=new DeliveryConsent;
$s=new GuestInvitationDelivery($store,$mail,$policy,$consentGate);ck($invoke($s)==='SMTP_ACCEPTED'&&$policy->reads===1&&$consentGate->calls===[[$w,$e,'guest@example.invalid']]);
echo "$n invitation mail service checks passed (store, consent, suppression and SMTP doubles)\n";
