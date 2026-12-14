<?php
declare(strict_types=1);
namespace Celebritte\Event;

/** Fresh positive gate, independent of global suppression. */
interface InvitationConsentGate
{
    public function permitsInvitation(string $workspace,string $event,#[\SensitiveParameter] string $address):bool;
}

/** Recipient's own verified account; no owner or guest cookie can substitute for it. */
interface InvitationRecipientConsentBackend
{
    public function view(#[\SensitiveParameter] string $recipientSession,string $workspace,string $event):?array;
    public function set(#[\SensitiveParameter] string $recipientSession,string $workspace,string $event,int $version,bool $enabled,#[\SensitiveParameter] ?string $token):string;
}
