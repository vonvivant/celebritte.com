<?php
declare(strict_types=1);
namespace Celebritte\Event;

require_once __DIR__.'/InvitationRecipientPolicy.php';
require_once __DIR__.'/OwnerEvents.php';
require_once __DIR__.'/PdoOrganizerMailSuppression.php';

/** Conservatively honor all existing global recipient blocks, including optional-mail opt-outs. */
final readonly class PdoInvitationRecipientPolicy implements InvitationRecipientPolicy
{
    public function __construct(private PdoOrganizerMailSuppression $suppression){}
    public function permits(#[\SensitiveParameter] string $address):bool
    {
        // A fresh independent read; missing/inconsistent storage must throw, never allow delivery.
        return $this->suppression->permits($address);
    }
}
