<?php
declare(strict_types=1);
namespace Celebritte\Event;

require_once __DIR__.'/OrganizerOutboxWorker.php';
require_once __DIR__.'/InvitationRecipientPolicy.php';
require_once __DIR__.'/InvitationRecipientConsent.php';

interface GuestInvitationDeliveryStore
{
    public function reserve(#[\SensitiveParameter] string $owner,string $workspace,string $event,string $grant,#[\SensitiveParameter] string $tokenDigest):?string;
    public function eligible(#[\SensitiveParameter] string $owner,string $workspace,string $event,string $grant,#[\SensitiveParameter] string $tokenDigest,string $claim):bool;
    public function complete(string $workspace,string $event,string $grant,string $claim,string $status):bool;
    /** Owner-only status inventory; never select the claim, recipient or credential. */
    public function history(#[\SensitiveParameter] string $owner,string $workspace,string $event):?array;
}

/** Optional recovery port. It cannot release an attempt or invoke the mail transport. */
interface GuestInvitationMailRecovery
{
    public function markUncertain(#[\SensitiveParameter] string $owner,string $workspace,string $event,string $grant,int $reservedAt):string;
}

/** Explicit owner-initiated send. A committed reservation is never reused, including on SMTP failure. */
final readonly class GuestInvitationDelivery
{
    public function __construct(private GuestInvitationDeliveryStore $store,private OrganizerMailTransport $transport,private InvitationRecipientPolicy $recipientPolicy,private InvitationConsentGate $consentGate){}

    public function canRecover():bool{return $this->store instanceof GuestInvitationMailRecovery;}

    public function markUncertain(#[\SensitiveParameter] string $owner,string $workspace,string $event,string $grant,int $reservedAt):string
    {
        if (!$this->store instanceof GuestInvitationMailRecovery) return 'DENIED';
        return $this->store->markUncertain($owner,$workspace,$event,$grant,$reservedAt);
    }

    public function history(#[\SensitiveParameter] string $owner,string $workspace,string $event):?array
    {return $this->store->history($owner,$workspace,$event);}

    public function send(#[\SensitiveParameter] string $owner,string $workspace,string $event,string $grant,#[\SensitiveParameter] string $token,#[\SensitiveParameter] string $address,string $locale,bool $consent):string
    {
        foreach ([$workspace,$event,$grant] as $id) if (preg_match('/\A[0-9a-f]{32}\z/D',$id)!==1) throw new \InvalidArgumentException('Invalid invitation delivery');
        if (strlen($owner)!==32||preg_match('/\A[0-9a-f]{64}\z/D',$token)!==1||!$consent||!in_array($locale,['es','en','pt'],true)
            ||strlen($address)>254||preg_match('/\A[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\z/D',$address)!==1||filter_var($address,FILTER_VALIDATE_EMAIL)===false) throw new \InvalidArgumentException('Invalid invitation delivery');
        $digest=hash('sha256',$token,true);
        // Build only a generic first-party link and a separate one-use code. No title, location, RSVP or third-party link.
        [$subject,$intro,$code,$warning]=match($locale){
            'en'=>['Your invitation','Your host has invited you to an event. Open the invitation:', 'One-use access code:', 'Enter the code only on Celebritte. Do not forward it.'],
            'pt'=>['Seu convite','Seu anfitrião convidou você para um evento. Abra o convite:', 'Código de acesso de uso único:', 'Digite o código apenas na Celebritte. Não o encaminhe.'],
            default=>['Tu invitación','Tu anfitrión te invitó a un evento. Abrí la invitación:', 'Código de acceso de un solo uso:', 'Ingresá el código sólo en Celebritte. No lo reenvíes.'],
        };
        $subject='Celebritte · '.$subject;
        $body=$intro."\nhttps://celebritte.com/guest-view-lab/".$workspace.'/'.$event."\n\n".$code."\n".$token."\n\n".$warning."\n";
        $claim=$this->store->reserve($owner,$workspace,$event,$grant,$digest);
        if ($claim===null) return 'DENIED';
        if (preg_match('/\A[0-9a-f]{32}\z/D',$claim)!==1) throw new \RuntimeException('Invalid reservation');
        // If reauthorization itself fails, leave RESERVED for investigation. Do not retry.
        $started=hrtime(true);
        if (!$this->store->eligible($owner,$workspace,$event,$grant,$digest,$claim)) $status='SUPPRESSED';
        else {
            // Require a current, verified recipient choice and then check the global block.
            // Only for an authorized, reserved attempt. Never return the specific reason.
            // A failed/slow preflight is known not to have sent anything; preserve the one-attempt fence.
            try {$permitted=$this->consentGate->permitsInvitation($workspace,$event,$address)&&$this->recipientPolicy->permits($address);}
            catch (\Throwable) {$permitted=null;}
            if ($permitted===null||hrtime(true)-$started>=4000000000) $status='TRANSIENT_FAILURE';
            elseif (!$permitted) $status='SUPPRESSED';
            else {
            try {$status=match($this->transport->send($address,$subject,$body)){
                'accepted'=>'SMTP_ACCEPTED','transient_failure'=>'TRANSIENT_FAILURE','permanent_failure'=>'PERMANENT_FAILURE','suppressed'=>'SUPPRESSED',default=>'UNCERTAIN',
            };} catch (\Throwable) {$status='UNCERTAIN';}
            }
        }
        try {$done=$this->store->complete($workspace,$event,$grant,$claim,$status);}catch (\Throwable){throw new \RuntimeException('Invitation delivery completion unconfirmed; do not retry');}
        if (!$done) throw new \RuntimeException('Invitation delivery completion unconfirmed; do not retry');
        return $status;
    }
}
