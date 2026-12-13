<?php
declare(strict_types=1);
namespace Celebritte\Sharing;

/** Trusted, public-only laboratory document. The QR and clickable card target the canonical release URL. */
final class PublicCardDocument
{
    public const FORMATS=['digital-portrait','digital-square','print-landscape','print-portrait','print-postcard'];

    public static function render(ShareMetadata $meta,string $format,array $project):string
    {
        if (!$meta->publicEvent||$meta->indexable||!in_array($format,self::FORMATS,true)) throw new \InvalidArgumentException('Invalid laboratory card');
        PublicEventUrl::validate($meta->url);
        $theme=PublishedCardTheme::fromProjection($project);$print=str_starts_with($format,'print-');
        $fragment=$print?InvitationCard::print($meta,new LocalQrEncoder(),substr($format,6),$theme):InvitationCard::digital($meta,substr($format,8),$theme);
        $notice=match($meta->locale){
            'en'=>'Laboratory preview. The canonical invitation URL is not active in this release.',
            'pt'=>'Prévia de laboratório. O endereço canônico do convite não está ativo nesta versão.',
            default=>'Vista de laboratorio. La dirección canónica de la invitación no está activa en esta versión.'
        };
        $e=ShareMetadata::escape(...);
        $css='body{margin:0;padding:16px;font:16px/1.5 system-ui,sans-serif;background:#eee;color:#222}main{width:max-content;max-width:100%;margin:auto}p{overflow-wrap:anywhere}.notice{max-width:32rem;margin:0 auto 16px;text-align:center}.cele-card{width:min(420px,90vw)}@media print{body{padding:0;background:white}.notice{font-size:10pt}main{margin:0;max-width:none}.cele-card-print{break-inside:avoid;print-color-adjust:exact;-webkit-print-color-adjust:exact}}';
        return '<!doctype html><html lang="'.$e($meta->locale).'"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>'.$e($meta->title).'</title><style>'.$css.'</style></head><body><p class="notice">'.$e($notice).'</p><main>'.$fragment.'</main></body></html>';
    }
}
