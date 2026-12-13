<?php
declare(strict_types=1);
namespace Celebritte\Sharing;

require_once __DIR__.'/PublicEventUrl.php';

/** Local QR Model 2, byte mode, ECC M, versions 3–8 for canonical public event URLs. */
final class LocalQrEncoder implements QrPngEncoder
{
    public function encode(string $url):string
    {
        return QrMatrix::encode($url);
    }
}

/** Internal bounded QR encoder; no remote calls, fonts, GD, external binaries or user options. */
final class QrMatrix
{
    // ISO QR Model 2 data-codeword groups at error correction M; ECC count is per block.
    private const BLOCKS=[3=>[[44],26],4=>[[32,32],18],5=>[[43,43],24],6=>[[27,27,27,27],16],7=>[[31,31,31,31],18],8=>[[38,38,39,39],22]];
    private const ALIGN=[3=>[6,22],4=>[6,26],5=>[6,30],6=>[6,34],7=>[6,22,38],8=>[6,24,42]];
    private const SCALE=12;
    private const QUIET=4;

    public static function encode(string $url):string
    {
        PublicEventUrl::validate($url);
        return self::png(self::build($url));
    }

    /** @return list<list<bool>> */
    private static function build(string $url):array
    {
        foreach (self::BLOCKS as $version=>[$lengths,$ecc]) {
            $capacity=array_sum($lengths)*8;
            if (12+strlen($url)*8<=$capacity) break;
        }
        if (12+strlen($url)*8>$capacity) throw new \InvalidArgumentException('QR capacity exceeded');
        $bits='0100'.str_pad(decbin(strlen($url)),8,'0',STR_PAD_LEFT);
        foreach (unpack('C*',$url) as $byte) $bits.=str_pad(decbin($byte),8,'0',STR_PAD_LEFT);
        $bits.=str_repeat('0',min(4,$capacity-strlen($bits)));
        $bits.=str_repeat('0',(8-strlen($bits)%8)%8);
        $data=array_map(bindec(...),str_split($bits,8));
        for ($i=0;count($data)<intdiv($capacity,8);$i++) $data[]=$i%2===0?236:17;
        $blocks=[];$parity=[];$offset=0;
        foreach ($lengths as $length) {
            $block=array_slice($data,$offset,$length);$offset+=$length;$blocks[]=$block;$parity[]=self::remainder($block,$ecc);
        }
        $stream=[];
        for ($i=0;$i<max($lengths);$i++) foreach ($blocks as $block) if (isset($block[$i])) $stream[]=$block[$i];
        for ($i=0;$i<$ecc;$i++) foreach ($parity as $block) $stream[]=$block[$i];
        $payload='';foreach ($stream as $byte) $payload.=str_pad(decbin($byte),8,'0',STR_PAD_LEFT);
        $base=self::functions($version);$best=null;$score=PHP_INT_MAX;
        for ($mask=0;$mask<8;$mask++) {
            $matrix=$base;self::format($matrix,$mask);self::place($matrix,$payload,$mask);
            $penalty=self::penalty($matrix);
            if ($penalty<$score) {$score=$penalty;$best=$matrix;}
        }
        return $best;
    }

    private static function multiply(int $a,int $b):int
    {
        $result=0;
        while ($b>0) {
            if ($b&1) $result^=$a;
            $a<<=1;if ($a&256) $a^=0x11d;$b>>=1;
        }
        return $result;
    }

    private static function remainder(array $data,int $degree):array
    {
        // Generator product (x + alpha^i), coefficients from highest to lowest power.
        $generator=[1];$root=1;
        for ($i=0;$i<$degree;$i++) {
            $next=array_fill(0,count($generator)+1,0);
            foreach ($generator as $j=>$value) {$next[$j]^=$value;$next[$j+1]^=self::multiply($value,$root);}
            $generator=$next;$root=self::multiply($root,2);
        }
        $work=array_merge($data,array_fill(0,$degree,0));
        for ($i=0;$i<count($data);$i++) {
            $factor=$work[$i];if ($factor===0) continue;
            foreach ($generator as $j=>$value) $work[$i+$j]^=self::multiply($value,$factor);
        }
        return array_slice($work,-$degree);
    }

    private static function functions(int $version):array
    {
        $size=17+4*$version;$m=array_fill(0,$size,array_fill(0,$size,null));
        foreach ([[3,3],[3,$size-4],[$size-4,3]] as [$y,$x]) {
            for ($dy=-4;$dy<=4;$dy++) for ($dx=-4;$dx<=4;$dx++) {
                $r=$y+$dy;$c=$x+$dx;if ($r<0||$c<0||$r>=$size||$c>=$size) continue;
                $d=max(abs($dy),abs($dx));$m[$r][$c]=$d!==2&&$d!==4;
            }
        }
        foreach (self::ALIGN[$version] as $y) foreach (self::ALIGN[$version] as $x) {
            if ($m[$y][$x]!==null) continue;
            for ($dy=-2;$dy<=2;$dy++) for ($dx=-2;$dx<=2;$dx++) $m[$y+$dy][$x+$dx]=max(abs($dy),abs($dx))!==1;
        }
        for ($i=8;$i<$size-8;$i++) {
            if ($m[6][$i]===null) $m[6][$i]=$i%2===0;
            if ($m[$i][6]===null) $m[$i][6]=$i%2===0;
        }
        if ($version>=7) {
            $code=self::bch($version,12,0x1f25);
            for ($i=0;$i<18;$i++) {
                $dark=(bool)(($code>>$i)&1);$a=intdiv($i,3);$b=$size-11+$i%3;
                $m[$a][$b]=$dark;$m[$b][$a]=$dark;
            }
        }
        return $m;
    }

    private static function bch(int $value,int $shift,int $polynomial):int
    {
        $remainder=$value<<$shift;
        for ($i=strlen(decbin($remainder))-1;$i>=$shift;$i--) if (($remainder>>$i)&1) $remainder^=$polynomial<<($i-$shift);
        return ($value<<$shift)|$remainder;
    }

    private static function format(array &$m,int $mask):void
    {
        // ECC M format bits are 00; BCH(15,5) and fixed XOR mask.
        $bits=self::bch($mask,10,0x537)^0x5412;$n=count($m);
        for ($i=0;$i<15;$i++) {
            $dark=(bool)(($bits>>$i)&1);
            $row=$i<6?$i:($i<8?$i+1:$n-15+$i);
            $col=$i<8?$n-1-$i:($i===8?7:14-$i);
            $m[$row][8]=$dark;$m[8][$col]=$dark;
        }
        $m[$n-8][8]=true;
    }

    private static function masked(int $mask,int $r,int $c):bool
    {
        $p=$r*$c;
        return match($mask){0=>($r+$c)%2===0,1=>$r%2===0,2=>$c%3===0,3=>($r+$c)%3===0,4=>(intdiv($r,2)+intdiv($c,3))%2===0,5=>$p%2+$p%3===0,6=>($p%2+$p%3)%2===0,7=>(($r+$c)%2+$p%3)%2===0};
    }

    private static function place(array &$m,string $payload,int $mask):void
    {
        $n=count($m);$up=true;$i=0;$length=strlen($payload);
        for ($right=$n-1;$right>0;$right-=2) {
            if ($right===6) --$right;
            for ($step=0;$step<$n;$step++) {
                $r=$up?$n-1-$step:$step;
                for ($c=$right;$c>=$right-1;$c--) if ($m[$r][$c]===null) {
                    $dark=$i<$length&&$payload[$i]==='1';++$i;
                    $m[$r][$c]=$dark!==self::masked($mask,$r,$c);
                }
            }
            $up=!$up;
        }
        if ($i<$length||$i-$length>7) throw new \LogicException('QR data layout mismatch');
    }

    private static function penalty(array $m):int
    {
        $n=count($m);$score=0;$dark=0;
        for ($r=0;$r<$n;$r++) {
            $dark+=count(array_filter($m[$r]));
            foreach ([$m[$r],array_column($m,$r)] as $line) {
                $previous=null;$run=0;$pattern='';
                foreach ($line as $value) {
                    if ($value===$previous) ++$run;
                    else {if ($run>=5) $score+=$run-2;$previous=$value;$run=1;}
                    $pattern.=$value?'1':'0';
                }
                if ($run>=5) $score+=$run-2;
                for ($i=0;$i<=$n-11;$i++) if (in_array(substr($pattern,$i,11),['10111010000','00001011101'],true)) $score+=40;
            }
            if ($r>0) for ($c=1;$c<$n;$c++) if ($m[$r][$c]===$m[$r-1][$c]&&$m[$r][$c]===$m[$r][$c-1]&&$m[$r][$c]===$m[$r-1][$c-1]) $score+=3;
        }
        return $score+10*intdiv(abs($dark*20-$n*$n*10),$n*$n);
    }

    private static function png(array $matrix):string
    {
        $n=count($matrix);$size=($n+2*self::QUIET)*self::SCALE;$white=str_repeat("\xff",$size);$raw=str_repeat("\0".$white,self::QUIET*self::SCALE);
        $margin=str_repeat("\xff",self::QUIET*self::SCALE);
        foreach ($matrix as $row) {
            $line=$margin;foreach ($row as $dark) $line.=str_repeat($dark?"\0":"\xff",self::SCALE);
            $raw.=str_repeat("\0".$line.$margin,self::SCALE);
        }
        $raw.=str_repeat("\0".$white,self::QUIET*self::SCALE);
        $compressed=gzcompress($raw,9);if ($compressed===false) throw new \RuntimeException('QR compression failed');
        return "\x89PNG\r\n\x1a\n".self::chunk('IHDR',pack('NNCCCCC',$size,$size,8,0,0,0,0)).self::chunk('IDAT',$compressed).self::chunk('IEND','');
    }

    private static function chunk(string $type,string $data):string
    {return pack('N',strlen($data)).$type.$data.hash('crc32b',$type.$data,true);}
}
