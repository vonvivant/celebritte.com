<?php
declare(strict_types=1);
namespace Celebritte\Studio;

/** Bounded static RGB/RGBA PNG ingest. No external URLs, metadata, animation or GD dependency. */
final class StudioPng
{
    public const MAX_BYTES=524288;
    public const MAX_PIXELS=1048576;
    public const MAX_PROJECT_PIXELS=4194304;
    private const PREFIX='data:image/png;base64,';
    private const SIGNATURE="\x89PNG\r\n\x1a\n";

    /** Normalizes uploads; on stored reads verifies canonical chunk structure without recompressing. */
    public static function inspect(#[\SensitiveParameter] mixed $value,bool $normalize=false): array
    {
        if ($value==='') return ['value'=>'','pixels'=>0];
        if (!is_string($value)||strlen($value)>700000||!str_starts_with($value,self::PREFIX)) self::fail();
        $encoded=substr($value,strlen(self::PREFIX));$png=base64_decode($encoded,true);
        if ($png===false||base64_encode($png)!==$encoded||strlen($png)>self::MAX_BYTES||!str_starts_with($png,self::SIGNATURE)) self::fail();
        $length=strlen($png);$offset=8;$header=null;$compressed='';$pixels=0;$stride=0;$height=0;$chunks=0;$idat=false;$closed=false;$ended=false;
        while ($offset<$length) {
            if (++$chunks>128||$length-$offset<12) self::fail();
            $size=unpack('N',substr($png,$offset,4))[1];$type=substr($png,$offset+4,4);
            if ($size>$length-$offset-12||!preg_match('/\A[A-Za-z]{2}[A-Z][A-Za-z]\z/D',$type)) self::fail();
            $data=substr($png,$offset+8,$size);$crc=substr($png,$offset+8+$size,4);$offset+=12+$size;
            if (!hash_equals(hash('crc32b',$type.$data,true),$crc)) self::fail();
            if ($type==='IHDR') {
                if ($chunks!==1||$size!==13) self::fail();
                $h=unpack('Nwidth/Nheight/Cdepth/Ccolor/Ccompression/Cfilter/Cinterlace',$data);
                $width=$h['width'];$height=$h['height'];
                if ($width<1||$height<1||$width>2048||$height>2048||$width*$height>self::MAX_PIXELS||$h['depth']!==8||!in_array($h['color'],[2,6],true)||$h['compression']!==0||$h['filter']!==0||$h['interlace']!==0) self::fail();
                $pixels=$width*$height;$stride=$width*($h['color']===6?4:3)+1;$header=$data;continue;
            }
            if ($header===null) self::fail();
            if ($type==='IDAT') {
                if ($closed||(!$normalize&&$idat)) self::fail();
                $idat=true;$compressed.=$data;continue;
            }
            if ($idat) $closed=true;
            if ($type==='IEND') {
                if (!$idat||$size!==0||$offset!==$length) self::fail();$ended=true;break;
            }
            // Ancillary chunks are discarded before storing. Animation and color-key transparency are unsupported.
            if (!$normalize||!ctype_lower($type[0])||in_array($type,['acTL','fcTL','fdAT','tRNS'],true)) self::fail();
        }
        if (!$ended||$compressed===''||(!$normalize&&$chunks!==3)) self::fail();
        $expected=$stride*$height;
        try {
            $raw=@zlib_decode($compressed,$expected);
            if (!is_string($raw)||strlen($raw)!==$expected) self::fail();
            // Verify the complete stream, not just a valid prefix with hidden trailing bytes.
            $ctx=inflate_init(ZLIB_ENCODING_DEFLATE);
            if ($ctx===false||@inflate_add($ctx,$compressed,ZLIB_FINISH)!==$raw||inflate_get_status($ctx)!==ZLIB_STREAM_END||inflate_get_read_len($ctx)!==strlen($compressed)) self::fail();
        } catch (\Throwable) { self::fail(); }
        for ($i=0;$i<$expected;$i+=$stride) if (ord($raw[$i])>4) self::fail();
        if ($normalize) {
            $deflated=gzcompress($raw,6);if ($deflated===false) self::fail();
            $png=self::SIGNATURE.self::chunk('IHDR',$header).self::chunk('IDAT',$deflated).self::chunk('IEND','');
            if (strlen($png)>self::MAX_BYTES) self::fail();
            $value=self::PREFIX.base64_encode($png);
        }
        return ['value'=>$value,'pixels'=>$pixels];
    }
    private static function chunk(string $type,string $data): string
    { return pack('N',strlen($data)).$type.$data.hash('crc32b',$type.$data,true); }
    private static function fail(): never { throw new \InvalidArgumentException('Invalid or unsupported Studio PNG'); }
}
