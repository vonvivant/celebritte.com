<?php
declare(strict_types=1);
require __DIR__.'/../src/Event/RsvpSummary.php';
require __DIR__.'/../src/Event/OrganizerRsvpCsv.php';
use Celebritte\Event\OrganizerRsvpCsv;
$n=0;
function check(bool $ok): void {global $n;if (!$ok) throw new RuntimeException('Assertion failed at '.($n+1));++$n;}
function reject(array $rows): void {try {OrganizerRsvpCsv::render($rows);throw new LogicException('Expected rejection');}catch (InvalidArgumentException) {check(true);}}
$a=['id'=>str_repeat('1',32),'status'=>'confirmed','capacity'=>4,'confirmed'=>2,'version'=>'9007199254740993','email'=>'private@example.invalid','body'=>'=CMD()'];
$b=array_replace($a,['id'=>str_repeat('b',32),'status'=>'pending','capacity'=>3,'confirmed'=>0]);
$c=array_replace($a,['id'=>str_repeat('c',32),'status'=>'declined','capacity'=>5,'confirmed'=>0]);
$header="invitation_id,status,capacity,confirmed,declined,pending\r\n";
$csv=OrganizerRsvpCsv::render([$a,$b,$c]);
check($csv===$header.'id:'.$a['id'].",confirmed,4,2,2,0\r\n".'id:'.$b['id'].",pending,3,0,0,3\r\n".'id:'.$c['id'].",declined,5,0,5,0\r\n");
check(OrganizerRsvpCsv::render([])===$header);
check(!str_contains($csv,'private')&&!str_contains($csv,'CMD')&&!str_contains($csv,$a['version']));
foreach (['=1','+1','-1','@1',"\t1",'123','A'.str_repeat('1',31)] as $id) reject([array_replace($a,['id'=>$id])]);
foreach (['capacity'=>0,'confirmed'=>5,'status'=>'=1'] as $key=>$value) reject([array_replace($a,[$key=>$value])]);
reject([array_replace($a,['status'=>'pending'])]);reject([$a,$a]);reject(['one'=>$a]);reject([null]);
$many=[];for($i=0;$i<OrganizerRsvpCsv::MAX_ROWS;$i++) $many[]=array_replace($b,['id'=>sprintf('%032x',$i),'capacity'=>200]);
$large=OrganizerRsvpCsv::render($many);
check(substr_count($large,"\r\n")===5001&&strlen($large)<=OrganizerRsvpCsv::MAX_BYTES);
$many[]=array_replace($b,['id'=>sprintf('%032x',5000)]);reject($many);
$many=array_slice($many,0,5000);$many[0]['capacity']=201;reject($many);
echo "$n organizer RSVP CSV checks passed\n";
