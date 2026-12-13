<?php
declare(strict_types=1);
require __DIR__.'/../src/Event/Wishlist.php';
require __DIR__.'/../src/Event/OrganizerWishlistCsv.php';
use Celebritte\Event\OrganizerWishlistCsv as Csv;
$n=0;
function ck(bool $ok):void {global $n;if(!$ok)throw new RuntimeException('Assertion '.($n+1));++$n;}
function reject(array $rows):void {try{Csv::render($rows);throw new LogicException('Expected rejection');}catch(InvalidArgumentException){ck(true);}}
function decode(string $csv):array {$f=fopen('php://temp','w+b');fwrite($f,$csv);rewind($f);$rows=[];while(($row=fgetcsv($f,0,',','"',''))!==false)$rows[]=$row;fclose($f);return $rows;}
$a=['id'=>str_repeat('a',32),'title'=>'=SUM(1,2)','description'=>'Regalo "especial", café','quantity'=>2,'priority'=>3,'status'=>'desired','visibility'=>'private','link'=>'https://example.invalid/?token=secret','version'=>'123','actor'=>'hidden'];
$b=array_replace($a,['id'=>str_repeat('b',32),'title'=>'  +1','priority'=>5,'status'=>'received','visibility'=>'guests']);
$header=['wishlist_id','title','description','quantity','priority','status','visibility'];
$csv=Csv::render([$a,$b]);$rows=decode($csv);
ck($rows===[$header,['id:'.$b['id'],'text:  +1','text:Regalo "especial", café','2','5','received','guests'],['id:'.$a['id'],'text:=SUM(1,2)','text:Regalo "especial", café','2','3','desired','private']]);
ck(!str_contains($csv,'token=secret')&&!str_contains($csv,'hidden')&&!str_contains($csv,'123'));
ck(decode(Csv::render([]))===[$header]);
foreach(['=1','+1','-1','@1','123',str_repeat('A',32)] as $id)reject([array_replace($a,['id'=>$id])]);
foreach(['title'=>'','quantity'=>0,'priority'=>6,'status'=>'bad','visibility'=>'bad','link'=>'http://example.invalid'] as $k=>$v)reject([array_replace($a,[$k=>$v])]);
reject([$a,$a]);reject(['a'=>$a]);reject([null]);
foreach(['=1','+1','-1','@1','  =1','＝1',"\u{FEFF}=1",'";=1'] as $title){$row=decode(Csv::render([array_replace($a,['title'=>$title])]))[1];ck($row[1]==='text:'.$title);}
$many=[];for($i=0;$i<500;$i++)$many[]=array_replace($a,['id'=>sprintf('%032x',$i),'title'=>str_repeat('"',400),'description'=>str_repeat('"',2000)]);
$big=Csv::render($many);ck(strlen($big)<=Csv::MAX_BYTES&&count(decode($big))===501);$many[]=array_replace($a,['id'=>str_repeat('c',32)]);reject($many);
echo "$n wishlist CSV checks passed\n";
