<?php
declare(strict_types=1);
namespace Celebritte\Event;

/** A negative delivery gate, not proof of recipient consent or mailbox ownership. */
interface InvitationRecipientPolicy
{
    public function permits(#[\SensitiveParameter] string $address):bool;
}
