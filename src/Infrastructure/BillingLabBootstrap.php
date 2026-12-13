<?php
declare(strict_types=1);
namespace Celebritte\Infrastructure;

use Celebritte\Billing\{PdoBillingOwnerRead,PdoBillingCheckout,PdoBillingDispatch,PdoMercadoPagoPreferenceStore,MercadoPagoDispatch,PdoMercadoPagoInbox};
use Celebritte\Http\{OwnerBillingRouter,PdoOwnerBillingBackend,MercadoPagoWebhookRouter};
use Celebritte\Security\{SessionTransport,OrganizerThrottle,RateLimitStore};

final readonly class BillingLabRoutes
{
    public function __construct(public OwnerBillingRouter $owner,public ?MercadoPagoWebhookRouter $webhook) {}
}
final class BillingLabBootstrap
{
    public static function assemble(\PDO $pdo,MercadoPagoLabConfig $config,SessionTransport $session,OrganizerThrottle $ownerQuota,RateLimitStore $hookQuota):BillingLabRoutes
    {
        if($config->enabled&&!extension_loaded('curl'))throw new \RuntimeException('Enabled provider requires cURL before any dispatch claim');
        $merchant=$config->merchant;
        $reader=new PdoBillingOwnerRead($pdo,$merchant);$checkout=new PdoBillingCheckout($pdo,$merchant,'sandbox','AR','ARS',false);
        $dispatcher=$config->enabled?new MercadoPagoDispatch(new PdoBillingDispatch($pdo,$merchant,'sandbox','AR','ARS'),$config->provider(),new PdoMercadoPagoPreferenceStore($pdo,$merchant,'sandbox')):null;
        $hook=$config->enabled?new MercadoPagoWebhookRouter($config->verifier(),new PdoMercadoPagoInbox($pdo,$merchant,'sandbox'),$hookQuota,$config->quotaKey()):null;
        return new BillingLabRoutes(new OwnerBillingRouter(new PdoOwnerBillingBackend($reader,$checkout,$dispatcher),$session,$ownerQuota),$hook);
    }
}
