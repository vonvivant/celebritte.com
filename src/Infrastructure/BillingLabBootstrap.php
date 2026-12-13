<?php
declare(strict_types=1);
namespace Celebritte\Infrastructure;

use Celebritte\Billing\{PdoBillingOwnerRead,PdoBillingCheckout,PdoBillingDispatch,PdoMercadoPagoPreferenceStore,MercadoPagoDispatch,PdoMercadoPagoInbox,PdoFreePublication,PdoFreeCampaignSelector};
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
        $name=$pdo->query('SELECT DATABASE()')->fetchColumn();
        if(!is_string($name)||!preg_match('/\Acelebritte_lab_[a-zA-Z0-9_]{1,40}\z/D',$name)||!str_contains((string)$pdo->query('SELECT VERSION()')->fetchColumn(),'MariaDB'))throw new \RuntimeException('Disposable billing lab required');
        $merchant=$config->merchant;
        $campaigns=new PdoFreeCampaignSelector($pdo);
        $reader=new PdoBillingOwnerRead($pdo,$merchant);$checkout=new PdoBillingCheckout($pdo,$merchant,'sandbox','AR','ARS',true,$campaigns);
        $free=new PdoFreePublication($pdo,$merchant,'sandbox','AR','ARS',null,true,$campaigns);
        $dispatcher=$config->enabled?new MercadoPagoDispatch(new PdoBillingDispatch($pdo,$merchant,'sandbox','AR','ARS'),$config->provider(),new PdoMercadoPagoPreferenceStore($pdo,$merchant,'sandbox')):null;
        $hook=$config->enabled?new MercadoPagoWebhookRouter($config->verifier(),new PdoMercadoPagoInbox($pdo,$merchant,'sandbox'),$hookQuota,$config->quotaKey()):null;
        return new BillingLabRoutes(new OwnerBillingRouter(new PdoOwnerBillingBackend($reader,$checkout,$dispatcher,$free),$session,$ownerQuota),$hook);
    }
}
