<?php
declare(strict_types=1);

namespace Celebritte\Identity;

/** Canonical ASCII route segment; database uniqueness and reservations are also required. */
final class ProfileSlug
{
    private const RESERVED = ['admin','admin-lab','admin-panel-lab','api','app','assets','auth','blog','callback','contacto','demo','en','es','eventos','favicon','funciones','guias','health','i','identity-mail-lab','index','legal','login','logout','media','mail-preferences-lab','oauth','oidc-lab','organizer','organizer-lab','owner-events','owner-events-lab','owner-publication-lab','owner-publication-panel-lab','owner-studio-lab','guest-event-lab','guest-view-lab','public-event-lab','owner-billing-lab','owner-billing-panel-lab','mercadopago-webhook-lab','password','plantillas','precios','privacy','pt','register','robots','security','sitemap','static','support','terms','uploads','webhooks','www'];

    public static function validate(string $slug): string
    {
        // Reject ambiguous spellings instead of silently rewriting user input.
        if (preg_match('/\A[a-z0-9](?:[a-z0-9-]{1,28})[a-z0-9]\z/D', $slug) !== 1
            || str_contains($slug, '--') || in_array($slug, self::RESERVED, true)) {
            throw new \InvalidArgumentException('Invalid or reserved profile slug');
        }
        return $slug;
    }
}
