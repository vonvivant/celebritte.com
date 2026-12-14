<?php
declare(strict_types=1);
namespace Celebritte\Sharing;

/** A public lab preview using the authored vector engine, with optional postcard QR or fixed digital preset. No private state or section content is embedded. */
final class PublishedArtworkCard
{
    private const MARKER='__CELEBRITTE_ARTWORK_PAYLOAD__';
    public static function render(ShareMetadata $meta,array $project,bool $print=false,?string $digital=null):string
    {
        if (!$meta->publicEvent||$meta->indexable) throw new \InvalidArgumentException('Public laboratory card required');
        PublicEventUrl::validate($meta->url);
        if ($digital!==null&&($print||!in_array($digital,['portrait','square'],true))) throw new \InvalidArgumentException('Invalid artwork preset');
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
        $payload=['project'=>$p,'url'=>$meta->url,'locale'=>$meta->locale];
        if ($digital!==null) $payload['digital']=$digital;
        if ($print) $payload['print']=['format'=>'postcard','qr'=>'data:image/png;base64,'.base64_encode((new LocalQrEncoder())->encode($meta->url))];
        $json=json_encode($payload,JSON_THROW_ON_ERROR|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
        $shell=file_get_contents(__DIR__.'/../../studio/artwork-card.html',false,null,0,524289);
        if (!is_string($shell)||strlen($shell)>524288||substr_count($shell,self::MARKER)!==1||strlen($json)>3145728) throw new \RuntimeException('Artwork shell unavailable or exceeds budget');
        return str_replace(self::MARKER,$json,$shell);
    }
}
