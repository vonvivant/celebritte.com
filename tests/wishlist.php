<?php
declare(strict_types=1);
require __DIR__.'/../src/Event/Wishlist.php';
use Celebritte\Event\Wishlist;
function check(bool $ok): void { if (!$ok) throw new RuntimeException('Assertion failed'); }
function gift(string $id, int $priority=3): array {
    return ['id'=>$id,'title'=>'Regalo','quantity'=>2,'priority'=>$priority,'status'=>'desired'];
}
$a=gift('a',2); $b=gift('b',5)+['visibility'=>'guests','link'=>'https://example.com/gift','actor'=>'private'];
check(Wishlist::inspect([])===[]);
$r=Wishlist::inspect([$a,$b]);
check(array_column($r,'id')===['b','a']);
check($r[1]['visibility']==='private');
check(!array_key_exists('actor',$r[0]));
check(array_column(Wishlist::inspect([$a,$b],true),'id')===['b']);
check($r[0]['link']==='https://example.com/gift');
check(Wishlist::inspect([array_replace($a,['status'=>'received'])])[0]['status']==='received');
foreach ([[$a,$a],[array_replace($a,['quantity'=>0])],[array_replace($a,['quantity'=>10001])],
    [array_replace($a,['priority'=>6])],[array_replace($a,['status'=>'paid'])],
    [array_replace($a,['visibility'=>null])],[array_replace($a,['title'=>''])],
    [array_replace($a,['title'=>"a\n"] )],[array_replace($a,['link'=>'javascript:alert(1)'])],
    [array_replace($a,['link'=>'http://example.com'])],[array_replace($a,['link'=>'https://user:pass@example.com'])],
    [array_replace($a,['link'=>'https://example.com\\evil'])],array_fill(0,501,$a)] as $bad) {
    try { Wishlist::inspect($bad); throw new RuntimeException('Expected rejection'); } catch (InvalidArgumentException $e) {}
}
echo "20 wishlist checks passed\n";
