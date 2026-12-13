<?php
declare(strict_types=1);
namespace Celebritte\Studio;

require_once __DIR__.'/StudioPng.php';

/** Server-side v1 data boundary, with bounded normalized static PNG media. */
final class StudioProjectValidator
{
    public const MAX_BYTES=2097152;
    private const MAX_STRUCTURAL_TOKENS=140000;
    /** Manifest is trusted release data, generated from the actual Studio factories, never client input. */
    public function __construct(private readonly array $manifest)
    {
        if (($manifest['schemaVersion']??null)!==1 || !isset($manifest['designs'],$manifest['fonts'],$manifest['blockTypes'],$manifest['keys'],$manifest['textKeys'],$manifest['colorKeys'],$manifest['choices'],$manifest['originals'],$manifest['botanical'],$manifest['plate'],$manifest['copyLimit'])) throw new \RuntimeException('Invalid Studio manifest');
    }
    public static function fromCatalog(): self
    {
        $raw=file_get_contents(__DIR__.'/../../studio/server-manifest.json',false,null,0,131073);
        if (!is_string($raw) || strlen($raw)>131072) throw new \RuntimeException('Studio manifest unavailable');
        return new self(json_decode($raw,true,16,JSON_THROW_ON_ERROR));
    }

    /** Returns canonical server JSON. Renderers must use contextual escaping, never raw markup. */
    public function validate(#[\SensitiveParameter] string $json,bool $normalizeImages=false): string
    {
        if (strlen($json)<2 || strlen($json)>self::MAX_BYTES) self::fail();
        self::budget($json);
        try { $p=json_decode($json,false,32,JSON_THROW_ON_ERROR); } catch (\JsonException) { self::fail(); }
        $m=$this->manifest;self::record($p,$m['keys']);
        if ($p->schemaVersion!==1 || !is_string($p->id) || !isset($m['designs'][$p->id])) self::fail();
        $design=$m['designs'][$p->id];
        if ($p->name!==$design['name'] || $p->family!==$design['family']) self::fail();
        self::choice($p->style,array_keys($m['originals']));
        foreach (['font','bodyFont'] as $key) self::choice($p->$key,$m['fonts']);
        foreach ($m['textKeys'] as $key) self::text($p->$key,$key==='intro'?1200:120);
        foreach ($m['colorKeys'] as $key) $p->$key=self::color($p->$key);
        foreach ($m['choices'] as $key=>$values) self::choice($p->$key,$values);
        foreach (['space','radius'] as $key) self::number($p->$key,0,48,false);
        $imagePixels=0;$p->image=self::image($p->image,$normalizeImages,$imagePixels);
        if (!is_array($p->blocks) || !array_is_list($p->blocks) || count($p->blocks)>16) self::fail();
        $blockIds=[];
        foreach ($p->blocks as $block) {
            self::record($block,['id','type','title','body','image']);
            if (!is_string($block->id) || preg_match('/\Ab[1-9][0-9]{0,11}\z/D',$block->id)!==1 || isset($blockIds[$block->id])) self::fail();
            $blockIds[$block->id]=true;self::choice($block->type,$m['blockTypes']);self::text($block->title,120);self::text($block->body,1200);$block->image=self::image($block->image,$normalizeImages,$imagePixels);
        }
        $styles=array_keys($m['originals']);foreach (['layerCopies','layerLocks','layerGroups'] as $key) self::record($p->$key,$styles,false);
        $botanical=[];$plates=[];
        foreach ($m['originals'] as $style=>$ids) {
            $originals=array_fill_keys($ids,true);$all=$originals;
            $copies=self::listAt($p->layerCopies,$style,$m['copyLimit']);
            foreach ($copies as $copy) {
                self::record($copy,['id','source']);
                if (!is_string($copy->source) || !isset($originals[$copy->source]) || !is_string($copy->id) || !str_starts_with($copy->id,$copy->source.'-copy-') || isset($all[$copy->id])) self::fail();
                $suffix=substr($copy->id,strlen($copy->source)+6);
                if (preg_match('/\A[1-9][0-9]?\z/D',$suffix)!==1 || (int)$suffix>$m['copyLimit']) self::fail();
                $all[$copy->id]=true;
            }
            $locks=[];foreach (self::listAt($p->layerLocks,$style,count($all)) as $id) {
                if (!is_string($id) || !isset($all[$id]) || isset($locks[$id])) self::fail();$locks[$id]=true;
            }
            $groups=[];$members=[];
            foreach (self::listAt($p->layerGroups,$style,27) as $group) {
                self::record($group,['id','name','ids']);
                if (!is_string($group->id) || preg_match('/\Agroup-[1-9][0-9]?\z/D',$group->id)!==1 || (int)substr($group->id,6)>27 || isset($groups[$group->id])) self::fail();
                self::groupName($group->name);$groups[$group->id]=true;
                if (!is_array($group->ids) || !array_is_list($group->ids) || count($group->ids)<2 || count($group->ids)>count($all)) self::fail();
                foreach ($group->ids as $id) {if (!is_string($id) || !isset($all[$id]) || isset($members[$id])) self::fail();$members[$id]=true;}
            }
            if ($style==='botanical') $botanical=$all;else $plates+=$all;
        }
        foreach (['botanicalObjects'=>[$botanical,$m['botanical']],'plateObjects'=>[$plates,$m['plate']]] as $key=>[$ids,$config]) {
            self::record($p->$key,array_keys($ids),false);$normalized=new \stdClass();
            foreach (get_object_vars($p->$key) as $id=>$override) {
                self::record($override,array_keys($config['defaults']),false);
                $value=array_replace($config['defaults'],get_object_vars($override));
                foreach ($config['bounds'] as $field=>[$min,$max]) $value[$field]=self::number($value[$field],$min,$max);
                self::choice($value['visible'],['on','off']);if ($value['color']!==null) $value['color']=self::color($value['color']);
                if ($key==='botanicalObjects') self::choice($value['motion'],['auto','off','grow','glimmer']);
                $normalized->$id=(object)$value;
            }
            $p->$key=$normalized;
        }
        // Persist only the normalized data object, never raw input with duplicate JSON keys or ambiguous escapes.
        $out=json_encode($p,JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE);
        if (strlen($out)>self::MAX_BYTES) self::fail();return $out;
    }
    /** Minimal published render model: no editor group labels, locks, inactive art, or block IDs. */
    public function publishedProjection(#[\SensitiveParameter] string $canonical): array
    {
        if ($this->validate($canonical)!==$canonical) self::fail();
        $p=json_decode($canonical,false,32,JSON_THROW_ON_ERROR);$style=$p->style;
        $keys=['id','style','mark','kicker','title','date','place','intro','bg','ink','accent','paper','leafColor','flowerColor','sparkColor','font','bodyFont','space','radius','titleWeight','titleStyle','titleScale','textScale','titleTracking','textLeading','titleAlign','ornament','artSize','artOpacity','leafLayer','flowerLayer','sparkLayer','density','motion','scrollEffects'];
        $out=[];foreach ($keys as $key) $out[$key]=$p->$key;
        $copies=$p->layerCopies->$style??[];
        $ids=array_fill_keys($this->manifest['originals'][$style],true);foreach ($copies as $copy) $ids[$copy->id]=true;
        $overrides=$style==='botanical'?$p->botanicalObjects:$p->plateObjects;
        $out['art']=['copies'=>$copies,'overrides'=>(object)array_intersect_key(get_object_vars($overrides),$ids)];
        $out['blocks']=array_map(static fn($b)=>['type'=>$b->type,'title'=>$b->title,'body'=>$b->body],$p->blocks);
        // Empty projects keep the existing wire shape; media appears only when a published revision has images.
        $images=array_map(static fn($b)=>$b->image,$p->blocks);
        if ($p->image!==''||array_filter($images,static fn($v)=>$v!=='')) {
            $out['media']=['image'=>$p->image,'cardPhoto'=>$p->cardPhoto,'photoShape'=>$p->photoShape,'photoFit'=>$p->photoFit,'photoX'=>$p->photoX,'photoY'=>$p->photoY,'blocks'=>$images];
        }
        return $out;
    }
    /** Bound parser allocation before decoding hostile arrays/objects. Strings do not count toward structure. */
    private static function budget(string $json): void
    {
        $quoted=false;$escaped=false;$count=0;$length=strlen($json);
        for ($i=0;$i<$length;$i++) {
            $c=$json[$i];
            if ($quoted) {if ($escaped) {$escaped=false;continue;}if ($c==='\\') {$escaped=true;continue;}if ($c==='"') $quoted=false;continue;}
            if ($c==='"') {$quoted=true;continue;}
            if (str_contains('{[,:',$c) && ++$count>self::MAX_STRUCTURAL_TOKENS) self::fail();
        }
    }
    private static function record(mixed $v,array $keys,bool $exact=true): void
    {
        if (!$v instanceof \stdClass) self::fail();$found=array_keys(get_object_vars($v));
        if (($exact&&count($found)!==count($keys)) || array_diff($found,$keys)) self::fail();
    }
    private static function listAt(\stdClass $map,string $key,int $limit): array
    {
        if (!property_exists($map,$key)) return [];$v=$map->$key;
        if (!is_array($v) || !array_is_list($v) || count($v)>$limit) self::fail();return $v;
    }
    private static function choice(mixed $v,array $allowed): void {if (!is_string($v) || !in_array($v,$allowed,true)) self::fail();}
    private static function text(mixed $v,int $limit): void
    {
        if (!is_string($v) || strlen($v)>$limit*4 || str_contains($v,"\0")) self::fail();
        // Match the browser's UTF-16 code-unit limits, including supplementary Unicode characters.
        $points=preg_match_all('/./us',$v);$extra=preg_match_all('/[\x{10000}-\x{10FFFF}]/u',$v);
        if ($points===false || $extra===false || $points+$extra>$limit) self::fail();
    }
    private static function groupName(mixed $v): void
    {
        self::text($v,48);
        if ($v==='' || preg_match('/[\x00-\x1f\x7f-\x9f\x{202a}-\x{202e}\x{2066}-\x{2069}]/u',$v)===1 || preg_match('/\A[\p{Z}\x{FEFF}]|[\p{Z}\x{FEFF}]\z/u',$v)===1) self::fail();
    }
    private static function number(mixed $v,int $min,int $max,bool $integer=true): int|float
    {
        if ((!is_int($v)&&!is_float($v)) || !is_finite((float)$v) || $v<$min || $v>$max || ($integer&&floor((float)$v)!==(float)$v)) self::fail();return $integer?(int)$v:$v;
    }
    private static function color(mixed $v): string {if (!is_string($v) || preg_match('/\A#[0-9a-fA-F]{6}\z/D',$v)!==1) self::fail();return strtoupper($v);}
    private static function image(mixed $v,bool $normalize,int &$pixels): string
    {
        $image=StudioPng::inspect($v,$normalize);$pixels+=$image['pixels'];
        if ($pixels>StudioPng::MAX_PROJECT_PIXELS) self::fail();
        return $image['value'];
    }
    private static function fail(): never {throw new \InvalidArgumentException('Invalid Studio project');}
}
