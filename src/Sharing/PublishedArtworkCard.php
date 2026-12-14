<?php
declare(strict_types=1);
namespace Celebritte\Sharing;

/** Trusted render-only boundary for public or grant-authorized guest artwork. Call only after a fresh snapshot. */
final class PublishedArtworkCard
{
    private const MARKER='__CELEBRITTE_ARTWORK_PAYLOAD__';
    public static function render(ShareMetadata $meta,array $project,bool $print=false,?string $digital=null,string $physical='postcard'):string
    {
        if (!$meta->publicEvent||$meta->indexable) throw new \InvalidArgumentException('Public laboratory card required');
        PublicEventUrl::validate($meta->url);
        if ($digital!==null&&($print||!in_array($digital,['portrait','square'],true))) throw new \InvalidArgumentException('Invalid artwork preset');
        if (!in_array($physical,['postcard','landscape','portrait'],true)||(!$print&&$physical!=='postcard')) throw new \InvalidArgumentException('Invalid physical preset');
        $payload=['project'=>self::project($project),'url'=>$meta->url,'locale'=>$meta->locale];
        if ($digital!==null) $payload['digital']=$digital;
        if ($print) $payload['print']=['format'=>$physical,'qr'=>'data:image/png;base64,'.base64_encode((new LocalQrEncoder())->encode($meta->url))];
        return self::document($payload);
    }

    /** Guest route requires a currently resolved private grant, not merely a syntactic URL. */
    public static function renderGuest(array $project,string $path,string $locale='es',?string $digital=null):string
    {
        if (preg_match('~\A/guest-view-lab/[0-9a-f]{32}/[0-9a-f]{32}\z~D',$path)!==1||!in_array($locale,['es','en','pt'],true)) throw new \InvalidArgumentException('Invalid guest artwork context');
        if ($digital!==null&&!in_array($digital,['portrait','square'],true)) throw new \InvalidArgumentException('Invalid private digital preset');
        $payload=['project'=>self::project($project),'url'=>$path,'locale'=>$locale,'guest'=>true];
        if ($digital!==null) $payload['digital']=$digital;
        return self::document($payload);
    }

    private static function project(array $project):array
    {
        // The authorized server projection is already validated by PdoPublishedRevision.
        // Drop microsite sections and media not needed by the card before serializing.
        $keys=['id','style','mark','kicker','title','date','place','intro','bg','ink','accent','paper','leafColor','flowerColor','sparkColor','font','bodyFont','space','radius','titleWeight','titleStyle','titleScale','textScale','titleTracking','textLeading','titleAlign','ornament','artSize','artOpacity','leafLayer','flowerLayer','sparkLayer','density','motion','scrollEffects','art'];
        $p=[];foreach ($keys as $key) {
            if (!array_key_exists($key,$project)) throw new \InvalidArgumentException('Incomplete artwork projection');
            $p[$key]=$project[$key];
        }
        $p['blocks']=[];
        if (isset($project['media'])) {
            $media=$project['media'];if (!is_array($media)) throw new \InvalidArgumentException('Invalid card media');
            if (($media['cardPhoto']??null)==='on'&&($media['image']??'')!=='') {
                $p['media']=array_intersect_key($media,array_flip(['image','cardPhoto','photoShape','photoFit','photoX','photoY']));
                $p['media']['image']=\Celebritte\Studio\StudioPng::inspect($p['media']['image']??null)['value'];
                $p['media']['blocks']=[];
            }
        }
        return $p;
    }

    private static function document(array $payload):string
    {
        $json=json_encode($payload,JSON_THROW_ON_ERROR|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
        $shell=file_get_contents(__DIR__.'/../../studio/artwork-card.html',false,null,0,524289);
        if (!is_string($shell)||strlen($shell)>524288||substr_count($shell,self::MARKER)!==1||strlen($json)>3145728) throw new \RuntimeException('Artwork shell unavailable or exceeds budget');
        return str_replace(self::MARKER,$json,$shell);
    }
}
