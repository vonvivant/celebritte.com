<?php
declare(strict_types=1);
namespace Celebritte\Infrastructure;

use Celebritte\Identity\{IdentityMailVault,PdoIdentityMailSignup,PdoIdentityMailRequests,PdoIdentityMailWorker,Registration,EmailVerification,PdoEmailVerificationStore,PasswordReset,PdoPasswordResetStore};
use Celebritte\Security\{SessionTransport,AuthThrottle,RateLimitStore};
use Celebritte\Http\IdentityMailLabRouter;
use Celebritte\Event\OrganizerMailTransport;

/** Trusted composition for disposable lab only. Never mounted by public/index.php. */
final class IdentityMailLabBootstrap
{
    public static function assembleRestricted(\PDO $signup,\PDO $requests,\PDO $verify,\PDO $reset,IdentityMailVault $vault,SessionTransport $transport,AuthThrottle $quota):IdentityMailLabRouter
    {
        require_once __DIR__.'/SchemaSecurity.php';require_once __DIR__.'/PdoSchemaSecurity.php';
        PdoSchemaSecurity::columnRoles(['identity_mail_signup'=>$signup,'identity_mail_request'=>$requests,'verify'=>$verify,'reset'=>$reset],null,true);
        return new IdentityMailLabRouter(new Registration(new PdoIdentityMailSignup($signup,$vault)),new PdoIdentityMailRequests($requests,$vault),new EmailVerification(new PdoEmailVerificationStore($verify)),new PasswordReset(new PdoPasswordResetStore($reset)),$transport,$quota);
    }
    /** Worker must receive an explicitly supplied transport and a dedicated credential. */
    public static function worker(\PDO $pdo,IdentityMailVault $vault,OrganizerMailTransport $transport,?RateLimitStore $quota=null,int $perMinute=10,int $perQuarterHour=30):PdoIdentityMailWorker
    {
        require_once __DIR__.'/SchemaSecurity.php';require_once __DIR__.'/PdoSchemaSecurity.php';
        $name=$pdo->query('SELECT DATABASE()')->fetchColumn();
        if(!is_string($name)||!preg_match('/\Acelebritte_lab_[a-zA-Z0-9_]{1,40}\z/D',$name)||!str_contains((string)$pdo->query('SELECT VERSION()')->fetchColumn(),'MariaDB'))throw new \RuntimeException('Disposable mail worker required');
        PdoSchemaSecurity::columnRole($pdo,'identity_mail_worker');
        return new PdoIdentityMailWorker($pdo,$vault,$transport,$quota,$perMinute,$perQuarterHour);
    }
}
