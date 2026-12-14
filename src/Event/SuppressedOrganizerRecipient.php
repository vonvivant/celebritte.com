<?php
declare(strict_types=1);
namespace Celebritte\Event;

/** Apply global optional-mail suppression after the category-specific lease/consent resolver. */
final class SuppressedOrganizerRecipient implements OrganizerRecipientResolver
{
    public function __construct(private readonly OrganizerRecipientResolver $inner,private readonly PdoOrganizerMailSuppression $suppression) {}
    public function resolve(array $lease):?string
    {
        $started=hrtime(true);
        $address=$this->inner->resolve($lease);
        if ($address===null) return null;
        $allowed=$this->suppression->permits($address);
        // Category resolvers reserve 50 s for a transport of at most 45 s. Do not spend that margin here.
        if (hrtime(true)-$started>=4000000000) throw new \RuntimeException('Recipient resolution budget exceeded');
        return $allowed?$address:null;
    }
}
