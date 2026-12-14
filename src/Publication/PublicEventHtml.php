<?php
declare(strict_types=1);
namespace Celebritte\Publication;

use Celebritte\Sharing\{ShareMetadata,PublicEventUrl,PublishedEventCalendar};
use Celebritte\Studio\StudioPng;

/** Accessible server-rendered public invitation; full authored vector art remains in the interactive view. */
final class PublicEventHtml
{
    public static function render(ShareMetadata $meta,array $project,string $workspace,string $event,bool $downloads=false,?array $calendar=null): string
    {
        if (!$meta->publicEvent||$meta->indexable||!preg_match('/\A[0-9a-f]{32}\z/D',$workspace)||!preg_match('/\A[0-9a-f]{32}\z/D',$event)) throw new \InvalidArgumentException('Invalid public laboratory page');
        $e=ShareMetadata::escape(...);$locale=$meta->locale;
        if (!in_array($locale,['es','en','pt'],true)) throw new \InvalidArgumentException('Invalid page locale');
        $labels=match($locale){'en'=>['Open interactive invitation','Cover photograph','Section photograph'],'pt'=>['Abrir convite interativo','Foto de capa','Foto da seção'],default=>['Abrir invitación interactiva','Fotografía de portada','Fotografía de sección']};
        $color=[];foreach (['bg','ink','accent','paper'] as $key) {
            if (!is_string($project[$key]??null)||!preg_match('/\A#[0-9a-fA-F]{6}\z/D',$project[$key])) throw new \InvalidArgumentException('Invalid invitation palette');
            $color[$key]=$project[$key];
        }
        $text=static function(array $p,string $key,int $max)use($e):string {
            $v=$p[$key]??null;if (!is_string($v)||strlen($v)>$max*4||preg_match('//u',$v)!==1||str_contains($v,"\0")) throw new \InvalidArgumentException('Invalid invitation text');return $e($v);
        };
        $blocks=$project['blocks']??null;if (!is_array($blocks)||!array_is_list($blocks)||count($blocks)>16) throw new \InvalidArgumentException('Invalid invitation sections');
        $media=$project['media']??null;$images=array_fill(0,count($blocks),'');$cover='';$pixels=0;
        if ($media!==null) {
            if (!is_array($media)||!is_array($media['blocks']??null)||!array_is_list($media['blocks'])||count($media['blocks'])!==count($blocks)) throw new \InvalidArgumentException('Invalid invitation media');
            $cover=$media['image']??null;$images=$media['blocks'];
        }
        $photo=static function(mixed $v,string $alt)use(&$pixels,$e):string {
            $image=StudioPng::inspect($v);$pixels+=$image['pixels'];
            if ($pixels>StudioPng::MAX_PROJECT_PIXELS) throw new \InvalidArgumentException('Image budget exceeded');
            return $image['value']===''?'':'<img src="'.$e($image['value']).'" alt="'.$e($alt).'" loading="lazy" decoding="async">';
        };
        $body='<header><p class="eyebrow">'.$text($project,'kicker',120).'</p><h1>'.$text($project,'title',120).'</h1><p>'.$text($project,'intro',1200).'</p><p>'.$text($project,'date',120).' · '.$text($project,'place',120).'</p>'.$photo($cover,$labels[1]).'</header>';
        foreach ($blocks as $i=>$block) {
            if (!is_array($block)) throw new \InvalidArgumentException('Invalid section');
            $body.='<section><h2>'.$text($block,'title',120).'</h2><p>'.$text($block,'body',1200).'</p>'.$photo($images[$i],$labels[2]).'</section>';
        }
        $link='/guest-view-lab/'.$workspace.'/'.$event;
        $exports='/public-event-lab'.substr(PublicEventUrl::validate($meta->url),strlen(PublicEventUrl::ORIGIN));
        $exportLabels=match($locale){'en'=>['Digital card','Square card','Print card (landscape)','Print card (portrait)','Postcard','Download QR','Artwork card','Artwork postcard (100 × 150 mm)','Artwork portrait (9:16)','Artwork square (1:1)','Artwork print (90 × 50 mm)','Artwork print (50 × 90 mm)'],'pt'=>['Cartão digital','Cartão quadrado','Cartão impresso (horizontal)','Cartão impresso (vertical)','Cartão postal','Baixar QR','Cartão artístico','Cartão postal artístico (100 × 150 mm)','Cartão artístico vertical (9:16)','Cartão artístico quadrado (1:1)','Cartão artístico impresso (90 × 50 mm)','Cartão artístico impresso (50 × 90 mm)'],default=>['Tarjeta digital','Tarjeta cuadrada','Tarjeta impresa (horizontal)','Tarjeta impresa (vertical)','Postal','Descargar QR','Tarjeta artística','Postal artística (100 × 150 mm)','Tarjeta artística vertical (9:16)','Tarjeta artística cuadrada (1:1)','Tarjeta artística impresa (90 × 50 mm)','Tarjeta artística impresa (50 × 90 mm)']};
        $exportNotice=match($locale){'en'=>'Laboratory card and QR previews; the canonical address is not active in this release.','pt'=>'Prévias de cartões e QR de laboratório; o endereço canônico não está ativo nesta versão.',default=>'Vistas de tarjetas y QR de laboratorio; la dirección canónica no está activa en esta versión.'};
        $nav='<nav aria-label="Celebritte"><p>'.$e($exportNotice).'</p>';
        foreach (['card/digital-portrait','card/digital-square','card/print-landscape','card/print-portrait','card/print-postcard','qr.png','card/artwork','card/artwork-print','card/artwork-portrait','card/artwork-square','card/artwork-print-landscape','card/artwork-print-portrait'] as $i=>$path) $nav.='<p><a href="'.$e($exports.'/'.$path).'">'.$e($exportLabels[$i]).'</a></p>';
        if ($downloads) {
            $downloadLabel=match($locale){'en'=>'Download','pt'=>'Baixar',default=>'Descargar'};
            foreach (['artwork-print'=>7,'artwork-portrait'=>8,'artwork-square'=>9,'artwork-print-landscape'=>10,'artwork-print-portrait'=>11] as $format=>$label) {
                $nav.='<p>'.$e($exportLabels[$label]).' · ';
                foreach (['pdf','png','jpg'] as $kind) $nav.='<a href="'.$e($exports.'/card/'.$format.'/download.'.$kind).'">'.$e($downloadLabel.' '.strtoupper($kind)).'</a> ';
                $nav.='</p>';
            }
        }
        if ($calendar!==null) {
            // Revalidate the same published snapshot before advertising or displaying a calendar.
            $timing=PublishedEventCalendar::projection($project['title'],$calendar);
            $zone=new \DateTimeZone($timing['zone']);
            $display=static fn(string $instant):string=>(new \DateTimeImmutable($instant))->setTimezone($zone)->format('Y-m-d H:i:s P');
            $heading=match($locale){'en'=>'Main event time','pt'=>'Horário principal do evento',default=>'Horario principal del evento'};
            $body.='<section><h2>'.$e($heading).'</h2><p><time datetime="'.$e($timing['start']).'">'.$e($display($timing['start'])).'</time> — <time datetime="'.$e($timing['end']).'">'.$e($display($timing['end'])).'</time></p><p>'.$e($timing['zone']).'</p></section>';
            $calendarLabel=match($locale){'en'=>'Add event to calendar (.ics)','pt'=>'Adicionar evento ao calendário (.ics)',default=>'Agregar evento al calendario (.ics)'};
            $nav.='<p><a href="'.$e($exports.'/calendar.ics').'">'.$e($calendarLabel).'</a></p>';
        }
        $nav.='</nav>';
        $css='*{box-sizing:border-box}body{margin:0;background:'.$color['bg'].';color:'.$color['ink'].';font:16px/1.6 system-ui,sans-serif}main{max-width:760px;margin:auto;padding:24px 16px}header,section{padding:clamp(20px,5vw,48px);margin:16px 0;background:'.$color['paper'].';border:1px solid '.$color['accent'].';border-radius:12px;overflow-wrap:anywhere}header{text-align:center}h1,h2{font-family:Georgia,serif;line-height:1.2}h1{font-size:clamp(2rem,8vw,4rem)}p{white-space:pre-wrap}img{display:block;max-width:100%;height:auto;margin:20px auto;border-radius:8px}a{display:inline-block;padding:12px 20px;border:1px solid currentColor;border-radius:8px;color:inherit}a:focus-visible{outline:3px solid currentColor;outline-offset:4px}.eyebrow{letter-spacing:.1em;text-transform:uppercase}footer{text-align:center;padding:20px}';
        $html='<!doctype html><html lang="'.$e($locale).'"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'.$meta->head().'<style>'.$css.'</style></head><body><main>'.$body.'<footer><a href="'.$e($link).'">'.$e($labels[0]).'</a>'.$nav.'<p>Celebritte</p></footer></main></body></html>';
        if (strlen($html)>4194304) throw new \RuntimeException('Invitation HTML exceeds budget');
        return $html;
    }
}
