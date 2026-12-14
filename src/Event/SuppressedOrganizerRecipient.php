<?php
declare(strict_types=1);
namespace Celebritte\Event;

/** Apply global optional-mail suppression after the category-specific lease/consent resolver. */
final class SuppressedOrganizerRecipient implements OrganizerRecipientResolver
{
    public function __construct(private readonly OrganizerRecipientResolver $inner,private readonly PdoOrganizerMailSuppression $suppression) {}
    public function resolve(array $lease):?string
    {
        $address=$this->inner->resolve($lease);
        if ($address===null) return null;
        return $this->suppression->permits($address)?$address:null;
    }
}
