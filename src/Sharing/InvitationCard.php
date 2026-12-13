<?php
declare(strict_types=1);

namespace Celebritte\Sharing;

/** Local encoder contract: exact payload, black on white, quiet zone >= four modules. */
interface QrPngEncoder
{
    public function encode(string $url): string;
}

/** Initial HTML renderer. Only live public events; caller authorizes owner/export separately. */
final class InvitationCard
{
    public static function digital(ShareMetadata $meta, string $format = 'portrait', ?PublishedCardTheme $theme=null): string
    {
        self::requirePublicEvent($meta);
        $ratio = match ($format) { 'portrait'=>'9/16', 'square'=>'1/1', default=>throw new \InvalidArgumentException('Invalid digital format') };
        $e = ShareMetadata::escape(...);
        $surface=$theme?->surface()??'background:#f7f2e8;color:#354b38;';
        return '<a class="cele-card" style="display:grid;place-content:center;max-width:420px;aspect-ratio:'.$ratio.';padding:24px;box-sizing:border-box;text-align:center;'.$surface.'text-decoration:none;overflow-wrap:anywhere" href="'.$e($meta->url).'" rel="noopener noreferrer">'.self::body($meta,$theme).'<span>Celebritte · '.$e(self::cta($meta->locale)).'</span></a>';
    }

    public static function print(ShareMetadata $meta, QrPngEncoder $encoder, string $format = 'landscape', ?PublishedCardTheme $theme=null): string
    {
        self::requirePublicEvent($meta);
        [$w,$h] = match ($format) { 'landscape'=>[90,50], 'portrait'=>[50,90], 'postcard'=>[100,150], default=>throw new \InvalidArgumentException('Invalid print format') };
        $png = $encoder->encode($meta->url);
        $info = strlen($png)<=1048576 ? @getimagesizefromstring($png) : false;
        if ($info===false || $info[2]!==IMAGETYPE_PNG || $info[0]!==$info[1] || $info[0]<256 || $info[0]>2048) {
            throw new \RuntimeException('Invalid QR image');
        }
        // Dimensions are not proof of QR payload; physical scan and overflow QA remain release gates.
        $layout = $format==='landscape' ? 'grid-template-columns:1fr 30mm;' : 'grid-template-columns:1fr;';
        $surface=$theme?->surface()??'background:#f7f2e8;color:#354b38;';
        return '<article class="cele-card-print" style="width:'.$w.'mm;min-height:'.$h.'mm;box-sizing:border-box;display:grid;'.$layout.'gap:2mm;padding:3mm;align-items:center;justify-items:center;'.$surface.'text-align:center;overflow-wrap:anywhere">'.self::body($meta,$theme).'<img width="120" height="120" style="width:30mm;height:30mm" alt="QR" src="data:image/png;base64,'.base64_encode($png).'"></article>';
    }

    private static function requirePublicEvent(ShareMetadata $meta): void
    {
        if (!$meta->publicEvent) { throw new \LogicException('Public live event required'); }
    }
    private static function body(ShareMetadata $meta,?PublishedCardTheme $theme): string
    {
        $e = ShareMetadata::escape(...);
        $panel=$theme===null?'<div>':'<div class="cele-card-paper" style="'.$theme->paper().'padding:.4em;min-width:0">';
        return $panel.($theme?->heading()??'').'<h1 style="font-family:Georgia,serif;font-size:1.25em;margin:0">'.$e($meta->title).'</h1><p style="font-size:0.85em;margin:0.5em 0">'.$e($meta->description).'</p>'.($theme?->details()??'').'</div>';
    }
    private static function cta(string $locale): string { return match($locale){'en'=>'Open invitation','pt'=>'Abrir convite',default=>'Abrir invitación'}; }
}
