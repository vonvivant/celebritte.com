<?php
declare(strict_types=1);

namespace Celebritte\Sharing;

use Celebritte\Identity\ProfileSlug;
use Celebritte\Publication\{EventState, Policy, Visibility};

/** Pure renderer input. Build only from current, authorized server-side snapshots. */
final readonly class ShareMetadata
{
    private const ORIGIN = 'https://celebritte.com';
    private const LOCALES = ['es'=>'es_419','en'=>'en_US','pt'=>'pt_BR'];
    private const FALLBACK = ['es'=>'Invitaciones y celebraciones','en'=>'Invitations and celebrations','pt'=>'Convites e celebrações'];

    private function __construct(public string $title, public string $description, public string $url,
        public ?string $image, public string $imageAlt, public string $locale,
        public bool $indexable, public bool $publicEvent) {}

    public static function profile(bool $activeVerified, bool $publicOptIn, bool $indexOptIn, bool $indexPolicyAllows,
        string $slug, string $title, string $description, ?string $approvedImageId, string $imageAlt, string $locale): self
    {
        if (!$activeVerified || !$publicOptIn) { return self::generic($locale); }
        $path = '/' . ProfileSlug::validate($slug);
        return self::personalized($path,$title,$description,$approvedImageId,$imageAlt,$locale,$indexOptIn && $indexPolicyAllows,false);
    }

    public static function event(EventState $state, string $profileSlug, string $eventSlug, string $title,
        string $description, ?string $approvedImageId, string $imageAlt, string $locale): self
    {
        if (!Policy::isLive($state) || $state->visibility !== Visibility::Public) { return self::generic($locale); }
        if (preg_match('/\A[a-z0-9](?:[a-z0-9-]{0,78}[a-z0-9])?\z/D',$eventSlug) !== 1 || str_contains($eventSlug,'--')) {
            throw new \InvalidArgumentException('Invalid event slug');
        }
        $path = '/' . ProfileSlug::validate($profileSlug) . '/' . $eventSlug;
        return self::personalized($path,$title,$description,$approvedImageId,$imageAlt,$locale,Policy::mayIndex($state),true);
    }

    private static function generic(string $locale): self
    {
        $locale = isset(self::LOCALES[$locale]) ? $locale : 'es';
        // Never include private slug, user text, asset ID, token, or even a private canonical URL.
        return new self('Celebritte',self::FALLBACK[$locale],self::ORIGIN.'/',null,'',$locale,false,false);
    }

    private static function personalized(string $path,string $title,string $description,?string $imageId,string $alt,string $locale,bool $index,bool $event): self
    {
        if (!isset(self::LOCALES[$locale])) { throw new \InvalidArgumentException('Invalid locale'); }
        $title = self::text($title,120); $description = self::text($description,300); $alt = self::text($alt,300);
        if ($title === '') { $title = 'Celebritte'; }
        if ($description === '') { $description = self::FALLBACK[$locale]; }
        // ID comes from the approved image for this exact resource/revision, not a submitted URL.
        if ($imageId !== null && preg_match('/\A[0-9a-f]{32}\z/D',$imageId) !== 1) { throw new \InvalidArgumentException('Invalid share image'); }
        $image = $imageId === null ? null : self::ORIGIN.'/media/share'.$path.'/'.$imageId.'.jpg';
        return new self($title,$description,self::ORIGIN.$path,$image,$alt,$locale,$index,$event);
    }

    private static function text(string $value,int $max): string
    {
        if (strlen($value)>$max*4 || preg_match('//u',$value)!==1 || preg_match('/[\x00-\x1f\x7f]/',$value)===1) { throw new \InvalidArgumentException('Invalid metadata text'); }
        if (preg_match_all('/./us',$value)>$max) { throw new \InvalidArgumentException('Metadata text too long'); }
        return trim($value);
    }

    public static function escape(string $value): string { return htmlspecialchars($value,ENT_QUOTES|ENT_SUBSTITUTE|ENT_HTML5,'UTF-8'); }

    public function head(): string
    {
        $e = self::escape(...);
        $out = '<title>'.$e($this->title).'</title>'."\n".'<link rel="canonical" href="'.$e($this->url).'">'."\n";
        $names = ['description'=>$this->description,'robots'=>$this->indexable?'index,follow':'noindex,nofollow','twitter:card'=>$this->image===null?'summary':'summary_large_image','twitter:title'=>$this->title,'twitter:description'=>$this->description];
        $og = ['og:title'=>$this->title,'og:description'=>$this->description,'og:url'=>$this->url,'og:type'=>'website','og:site_name'=>'Celebritte','og:locale'=>self::LOCALES[$this->locale]];
        if ($this->image !== null) {
            $og += ['og:image'=>$this->image,'og:image:width'=>'1200','og:image:height'=>'630','og:image:alt'=>$this->imageAlt];
            $names += ['twitter:image'=>$this->image,'twitter:image:alt'=>$this->imageAlt];
        }
        foreach ($names as $key=>$value) { $out .= '<meta name="'.$e($key).'" content="'.$e($value).'">'."\n"; }
        foreach ($og as $key=>$value) { $out .= '<meta property="'.$e($key).'" content="'.$e($value).'">'."\n"; }
        return $out;
    }
}
