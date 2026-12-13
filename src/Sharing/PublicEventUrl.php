<?php
declare(strict_types=1);
namespace Celebritte\Sharing;

use Celebritte\Identity\ProfileSlug;

/** Canonical event address only; syntax does not establish publication or permission. */
final class PublicEventUrl
{
    public const ORIGIN='https://celebritte.com';

    public static function fromSlugs(string $profile,string $event):string
    {
        ProfileSlug::validate($profile);
        if (preg_match('/\A[a-z0-9](?:[a-z0-9-]{0,78}[a-z0-9])?\z/D',$event)!==1 || str_contains($event,'--')) {
            throw new \InvalidArgumentException('Invalid event slug');
        }
        return self::ORIGIN.'/'.$profile.'/'.$event;
    }

    public static function validate(string $url):string
    {
        if (preg_match('~\Ahttps://celebritte\.com/([a-z0-9-]{3,30})/([a-z0-9-]{1,80})\z~D',$url,$parts)!==1 || self::fromSlugs($parts[1],$parts[2])!==$url) {
            throw new \InvalidArgumentException('Invalid public event URL');
        }
        return $url;
    }
}
