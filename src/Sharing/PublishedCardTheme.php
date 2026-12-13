<?php
declare(strict_types=1);
namespace Celebritte\Sharing;

/** Bounded styling and text from the authorized published projection, never arbitrary CSS. */
final readonly class PublishedCardTheme
{
    private function __construct(private array $colors,private array $text) {}

    public static function fromProjection(array $project):self
    {
        $colors=[];$text=[];
        foreach (['bg','ink','accent','paper'] as $key) {
            $value=$project[$key]??null;
            if (!is_string($value)||preg_match('/\A#[0-9a-fA-F]{6}\z/D',$value)!==1) throw new \InvalidArgumentException('Invalid card palette');
            $colors[$key]=strtoupper($value);
        }
        foreach (['mark','kicker','date','place'] as $key) {
            $value=$project[$key]??null;
            if (!is_string($value)||strlen($value)>480||preg_match('//u',$value)!==1||str_contains($value,"\0")) throw new \InvalidArgumentException('Invalid card text');
            $points=preg_match_all('/./us',$value);$extra=preg_match_all('/[\x{10000}-\x{10FFFF}]/u',$value);
            if ($points===false||$extra===false||$points+$extra>120) throw new \InvalidArgumentException('Invalid card text');
            $text[$key]=$value;
        }
        return new self($colors,$text);
    }

    public function surface():string
    {
        return 'background:'.$this->colors['bg'].';color:'.$this->colors['ink'].';border:1px solid '.$this->colors['accent'].';';
    }

    public function paper():string {return 'background:'.$this->colors['paper'].';color:'.$this->colors['ink'].';';}

    public function heading():string
    {
        $e=ShareMetadata::escape(...);$out='';
        if ($this->text['mark']!=='') $out.='<p class="cele-card-mark" style="font-size:1.4em;margin:0" aria-hidden="true">'.$e($this->text['mark']).'</p>';
        if ($this->text['kicker']!=='') $out.='<p class="cele-card-kicker" style="font-size:.75em;margin:.25em 0;letter-spacing:.08em">'.$e($this->text['kicker']).'</p>';
        return $out;
    }

    public function details():string
    {
        $e=ShareMetadata::escape(...);$out='';
        foreach (['date','place'] as $key) if ($this->text[$key]!=='') $out.='<p class="cele-card-'.$key.'" style="font-size:.8em;margin:.25em 0;white-space:pre-wrap">'.$e($this->text[$key]).'</p>';
        return $out;
    }
}
