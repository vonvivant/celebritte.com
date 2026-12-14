<?php
declare(strict_types=1);
namespace Celebritte\Event;

use Celebritte\Http\OrganizerUnsubscribeLab;

/** Explicit laboratory transport decorator, only after the resolver supplied a verified destination. */
final class UnsubscribeLinkMailTransport implements OrganizerMailTransport
{
    public function __construct(private readonly OrganizerMailTransport $inner,private readonly OrganizerUnsubscribeIssuer $issuer,private readonly PdoOrganizerMailSuppression $suppression) {}
    public function send(#[\SensitiveParameter] string $address,string $subject,#[\SensitiveParameter] string $body):string
    {
        $started=hrtime(true);
        try {
            $token=$this->issuer->issue($address);
            $body.="\nPreferencias / Email preferences / Preferências:\n".OrganizerUnsubscribeLab::link($token)."\n";
            unset($token);
            if (strlen($body)>8192) return 'permanent_failure';
            if (!$this->suppression->permits($address)) return 'permanent_failure';
            // The resolver's 4s budget + this 1s budget fit its conservative 50s lease margin
            // and the 45s SMTP transport deadline. OS/network stalls still require acceptance tests.
            if (hrtime(true)-$started>=1000000000) return 'transient_failure';
        } catch (\Throwable) {return 'transient_failure';}
        // Once the inner transport is invoked, a thrown error is ambiguous to the worker.
        return $this->inner->send($address,$subject,$body);
    }
}
