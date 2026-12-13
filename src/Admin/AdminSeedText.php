<?php
declare(strict_types=1);
namespace Celebritte\Admin;

/** Exact 160-bit unpadded RFC 4648 Base32 for authenticator enrollment. */
final class AdminSeedText
{
    private const ALPHABET='ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    public static function encode(#[\SensitiveParameter] string $seed):string
    {
        if(strlen($seed)!==20)throw new \InvalidArgumentException('Invalid seed');$out='';$buffer=0;$bits=0;
        for($i=0;$i<20;$i++){$buffer=($buffer<<8)|ord($seed[$i]);$bits+=8;while($bits>=5){$bits-=5;$out.=self::ALPHABET[($buffer>>$bits)&31];}$buffer&=(1<<$bits)-1;}
        return $out;
    }
    public static function decode(#[\SensitiveParameter] string $text):string
    {
        if(!preg_match('/\A[A-Z2-7]{32}\z/D',$text))throw new \InvalidArgumentException('Invalid seed text');$out='';$buffer=0;$bits=0;
        for($i=0;$i<32;$i++){$buffer=($buffer<<5)|strpos(self::ALPHABET,$text[$i]);$bits+=5;if($bits>=8){$bits-=8;$out.=chr(($buffer>>$bits)&255);}$buffer&=(1<<$bits)-1;}
        return $out;
    }
}
