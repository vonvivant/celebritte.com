<?php
declare(strict_types=1);
namespace Celebritte\Sharing {
    // Minimal public metadata fixture: actual renderer/policy is covered by sharing.php.
    final readonly class ShareMetadata {
        public function __construct(public bool $publicEvent,public string $title='Fiesta',public string $description='Encuentro',public string $url='https://celebritte.com/demo/evento',public string $locale='es') {}
        public static function escape(string $value): string {return htmlspecialchars($value,ENT_QUOTES|ENT_SUBSTITUTE|ENT_HTML5,'UTF-8');}
    }
}
namespace {
    require __DIR__.'/../src/Sharing/CalendarInvitation.php';
    use Celebritte\Sharing\{CalendarInvitation,ShareMetadata};
    $n=0;function ck(bool $ok):void {global $n;if(!$ok)throw new RuntimeException('Assertion '.($n+1));++$n;}
    function reject(callable $f):void {try{$f();throw new LogicException('Expected rejection');}catch(InvalidArgumentException){ck(true);}}
    $meta=new ShareMetadata(true);$id=str_repeat('a',32);$start=new DateTimeImmutable('2027-01-02T18:00:00-03:00');$end=$start->modify('+1 hour');$updated=new DateTimeImmutable('2026-12-12T12:00:00.123456Z');
    $location='Salón, Jardín; barra \\ & '.str_repeat('é',100);
    $c=new CalendarInvitation($meta,$id,$start,$end,$updated,3,$location);$ics=$c->ics();$unfold=str_replace("\r\n ",'',$ics);
    ck(str_contains($unfold,'LOCATION:Salón\\, Jardín\\; barra \\\\ & '.str_repeat('é',100)));
    ck(str_contains($ics,'DTSTART:20270102T210000Z')&&str_contains($ics,'DTEND:20270102T220000Z'));
    ck(str_contains($ics,'DTSTAMP:20261212T120000Z')&&str_contains($ics,'SEQUENCE:3'));
    foreach (['google','outlook','outlook365'] as $provider) {parse_str(parse_url($c->links()[$provider],PHP_URL_QUERY),$q);ck($q['location']===$location);}
    ck(str_contains($c->emailButtons(),'&amp;location='));
    foreach (explode("\r\n",$ics) as $line) ck(strlen($line)<=75&&preg_match('//u',$line)===1);
    $without=new CalendarInvitation($meta,$id,$start,$end,$updated);ck(!str_contains($without->ics(),'LOCATION:')&&!str_contains($without->links()['google'],'location='));
    foreach (['',' x','x ',"x\r\nATTENDEE:evil","x\x7f",str_repeat('é',301),"\xff"] as $bad) reject(fn()=>new CalendarInvitation($meta,$id,$start,$end,$updated,0,$bad));
    reject(fn()=>new CalendarInvitation(new ShareMetadata(false),$id,$start,$end,$updated,0,$location));
    reject(fn()=>new CalendarInvitation($meta,$id,$start->modify('+1 microsecond'),$end,$updated));
    reject(fn()=>new CalendarInvitation($meta,$id,$start,$end->modify('+1 microsecond'),$updated));
    foreach (['0000-12-31T23:59:59Z','+10000-01-01T00:00:00Z','0001-01-01T00:00:00+01:00'] as $date) reject(fn()=>new CalendarInvitation($meta,$id,$start,$end,new DateTimeImmutable($date)));
    echo "$n public calendar checks passed\n";
}
