<?php
declare(strict_types=1);
namespace Celebritte\Infrastructure;

use Celebritte\Billing\{PdoBillingOwnerRead,PdoBillingCheckout,PdoBillingDispatch,PdoMercadoPagoPreferenceStore,MercadoPagoDispatch,PdoMercadoPagoInbox,PdoFreePublication,PdoFreeCampaignSelector,MercadoPagoInbox,MercadoPagoWebhook,MercadoPago};
use Celebritte\Http\{OwnerBillingRouter,PdoOwnerBillingBackend,MercadoPagoWebhookRouter};
use Celebritte\Security\{SessionTransport,OrganizerThrottle,RateLimitStore};

final readonly class BillingLabRoutes
{
    public function __construct(public OwnerBillingRouter $owner,public ?MercadoPagoWebhookRouter $webhook) {}
}
/** Request-local receipt writer. The router checks signature, body and quota before accept(). */
final class DeferredWebhookInbox implements MercadoPagoInbox
{
    private ?PdoMercadoPagoInbox $inbox=null;
    public function __construct(private readonly \Closure $connect,private readonly string $merchant){}
    public function accept(string $requestId,string $paymentId):bool
    {
        if($this->inbox===null){
            $pdo=($this->connect)();
            if(!$pdo instanceof \PDO)throw new \RuntimeException('Webhook connection unavailable');
            require_once __DIR__.'/SchemaSecurity.php';require_once __DIR__.'/PdoSchemaSecurity.php';
            PdoSchemaSecurity::columnRole($pdo,'mp_webhook');
            $name=$pdo->query('SELECT DATABASE()')->fetchColumn();
            if(!is_string($name)||!preg_match('/\Acelebritte_lab_[a-zA-Z0-9_]{1,40}\z/D',$name)||!str_contains((string)$pdo->query('SELECT VERSION()')->fetchColumn(),'MariaDB'))throw new \RuntimeException('Disposable billing lab required');
            $this->inbox=new PdoMercadoPagoInbox($pdo,$this->merchant,'sandbox');
        }
        return $this->inbox->accept($requestId,$paymentId);
    }
    public function claim():?array{throw new \LogicException('Receipt-only adapter');}
    public function complete(string $key,int $attempt,string $outcome):bool{throw new \LogicException('Receipt-only adapter');}
}
final class BillingLabBootstrap
{
    public static function assembleWebhook(callable $connect,MercadoPagoWebhook $verifier,string $merchant,RateLimitStore $quota,#[\SensitiveParameter] string $quotaKey):MercadoPagoWebhookRouter
    {
        return new MercadoPagoWebhookRouter($verifier,new DeferredWebhookInbox(\Closure::fromCallable($connect),$merchant),$quota,$quotaKey);
    }

    /** Separate audited connections; no provider claim unless both optional SQL roles and transport are present. */
    public static function assembleOwnerRestricted(\PDO $reader,\PDO $checkout,\PDO $free,SessionTransport $session,OrganizerThrottle $ownerQuota,string $merchant,?\PDO $dispatch=null,?\PDO $preferences=null,?MercadoPago $provider=null):OwnerBillingRouter
    {
        if (($dispatch===null)!==($preferences===null)||($dispatch===null)!==($provider===null))throw new \InvalidArgumentException('Incomplete provider capabilities');
        require_once __DIR__.'/SchemaSecurity.php';require_once __DIR__.'/PdoSchemaSecurity.php';
        $roles=['billing_owner_read'=>$reader,'billing_checkout'=>$checkout,'billing_free_grant'=>$free];
        if($dispatch!==null){$roles['billing_dispatch']=$dispatch;$roles['billing_preference']=$preferences;}
        $database=null;$principals=[];
        foreach($roles as $role=>$pdo){
            PdoSchemaSecurity::columnRole($pdo,$role);
            $name=$pdo->query('SELECT DATABASE()')->fetchColumn();
            $account=$pdo->query('SELECT CURRENT_USER()')->fetchColumn();
            if(!is_string($name)||!preg_match('/\Acelebritte_lab_[a-zA-Z0-9_]{1,40}\z/D',$name)||!str_contains((string)$pdo->query('SELECT VERSION()')->fetchColumn(),'MariaDB')||($database!==null&&$database!==$name)||!is_string($account)||isset($principals[$account]))throw new \RuntimeException('Independent disposable billing accounts required');
            $database=$name;$principals[$account]=true;
        }
        $backend=new PdoOwnerBillingBackend(new PdoBillingOwnerRead($reader,$merchant),new PdoBillingCheckout($checkout,$merchant,'sandbox','AR','ARS',true,new PdoFreeCampaignSelector($checkout)),$dispatch===null?null:new MercadoPagoDispatch(new PdoBillingDispatch($dispatch,$merchant,'sandbox','AR','ARS'),$provider,new PdoMercadoPagoPreferenceStore($preferences,$merchant,'sandbox')),new PdoFreePublication($free,$merchant,'sandbox','AR','ARS',null,true,new PdoFreeCampaignSelector($free)));
        return new OwnerBillingRouter($backend,$session,$ownerQuota);
    }

    /** Legacy broad-account fixture only; do not mount for separated deployments. */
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
