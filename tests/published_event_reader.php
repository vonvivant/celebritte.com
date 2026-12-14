<?php
declare(strict_types=1);
foreach(['PriceQuote','PaymentReconciliation','PdoPublicationEntitlements'] as $file) require __DIR__.'/../src/Billing/'.$file.'.php';
foreach(['Policy','PdoPublicationSnapshot','PdoGuestAccess','PdoPublishedEventReader'] as $file) require __DIR__.'/../src/Publication/'.$file.'.php';
use Celebritte\Publication\{PdoPublishedEventReader};
foreach(['EventSchedule','Wishlist','PdoGuestDetails'] as $file) require __DIR__.'/../src/Event/'.$file.'.php';
use Celebritte\Event\PdoGuestDetails;
use Celebritte\Studio\StudioProjectValidator;
require __DIR__.'/../src/Identity/Credentials.php';
require __DIR__.'/../src/Identity/ProfileSlug.php';
require __DIR__.'/../src/Sharing/ShareMetadata.php';
require __DIR__.'/../src/Studio/StudioProjectValidator.php';
use Celebritte\Billing\PdoPublicationEntitlements;
final class SnapshotStatement extends PDOStatement {
    public function __construct(private mixed $value,private array $params=[],private int $affected=0){}
    public function execute(?array $params=null):bool {if($params!==$this->params)throw new RuntimeException('Parameters differ');return true;}
    public function fetchColumn(int $column=0):mixed{return $this->value;}
    public function fetch(int $mode=PDO::FETCH_DEFAULT,int $cursorOrientation=PDO::FETCH_ORI_NEXT,int $cursorOffset=0):mixed{return $this->value;}
    public function fetchAll(int $mode=PDO::FETCH_DEFAULT,mixed ...$args):array{return $this->value;}
    public function rowCount():int{return $this->affected;}
}
final class SnapshotPdo extends PDO {
    public bool $active=false;public array $log=[];
    public function __construct(public array $steps,private bool $commitOk=true){}
    public function getAttribute(int $attribute):mixed{return match($attribute){PDO::ATTR_DRIVER_NAME=>'mysql',PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,default=>false};}
    public function inTransaction():bool{return $this->active;}
    public function beginTransaction():bool{$this->active=true;$this->log[]='begin';return true;}
    public function commit():bool{$this->log[]='commit';if(!$this->commitOk)return false;$this->active=false;return true;}
    public function rollBack():bool{$this->active=false;$this->log[]='rollback';return true;}
    private function step(string $sql):PDOStatement{$this->log[]=$sql;if(!$this->steps)throw new RuntimeException('Unexpected SQL');[$fragments,$value,$params,$affected]=array_shift($this->steps);foreach($fragments as $frag)if(!str_contains($sql,$frag))throw new RuntimeException('SQL mismatch');return new SnapshotStatement($value,$params,$affected);}
    public function query(string $query,?int $fetchMode=null,mixed ...$args):PDOStatement|false{return $this->step($query);}
    public function exec(string $statement):int|false{$this->step($statement);return 0;}
    public function prepare(string $query,array $options=[]):PDOStatement|false{if(!$this->active)throw new RuntimeException('Missing transaction');return $this->step($query);}
}
$n=0;function ck(bool $ok):void{global $n;if(!$ok)throw new RuntimeException('Assertion '.($n+1));++$n;}
$raw=file_get_contents(__DIR__.'/fixtures/studio-server-sample.json');$manifest=json_decode($raw,true,32,JSON_THROW_ON_ERROR)['manifest'];$p=json_decode($raw,false,32,JSON_THROW_ON_ERROR)->projects[0];$validator=new StudioProjectValidator($manifest);
$p->title='<script>literal</script>';$p->layerGroups->botanical=[(object)['id'=>'group-1','name'=>'PRIVATE_GROUP','ids'=>['left-leaf-0','left-leaf-1']]];$p->layerLocks->botanical=['left-leaf-0'];$p->layerCopies->botanical=[(object)['id'=>'left-leaf-0-copy-1','source'=>'left-leaf-0']];$p->botanicalObjects->{'left-leaf-0-copy-1'}=(object)['x'=>10];$p->layerCopies->origami=[(object)['id'=>'origami:0-copy-1','source'=>'origami:0']];$p->plateObjects->{'origami:0-copy-1'}=(object)['rotation'=>25];
$json=$validator->validate(json_encode($p,JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE));$project=$validator->publishedProjection($json);$encoded=json_encode($project,JSON_THROW_ON_ERROR);
ck($project['title']===$p->title&&$project['art']['copies'][0]->id==='left-leaf-0-copy-1');ck(isset($project['art']['overrides']->{'left-leaf-0-copy-1'}));ck(!str_contains($encoded,'PRIVATE_GROUP')&&!str_contains($encoded,'origami:0-copy-1')&&!isset($project['layerLocks'],$project['layerGroups'],$project['image'],$project['blocks'][0]['id']));
$w=str_repeat('a',32);$e=str_repeat('b',32);$r=str_repeat('c',32);$session=str_repeat('d',64);[$wb,$eb,$rb]=array_map(hex2bin(...),[$w,$e,$r]);$now=1800000000;$v=9007199254740993;
$auto=[['@@autocommit'],1,[],0];$isolation=[['SET TRANSACTION ISOLATION LEVEL REPEATABLE READ, READ ONLY'],null,[],0];$row=['lifecycle'=>'PUBLISHED','visibility'=>'PUBLIC','index_opt_in'=>'1','policy_version'=>(string)$v,'revision_id'=>$r];$event=[['FROM events e','LEFT JOIN event_publications'],$row,[$wb,$eb],0];$clock=[['UNIX_TIMESTAMP()'],$now,[],0];$rights=[['MAX(r.expires_at)'],(string)($now+3600),[$wb,$eb,'merchant','sandbox',$now,$now],0];$payload=[['FROM event_publications p JOIN event_revisions','p.revision_id=?','OCTET_LENGTH','r.schema_version=1'],['payload_hash'=>hash('sha256',$json,true),'payload_json'=>$json],[$wb,$eb,$rb],0];
$read=fn(SnapshotPdo $db,?string $token=null,bool $index=true)=>(new PdoPublishedEventReader($db,$validator,'merchant','sandbox',$index))->read($w,$e,$token);
$base=[$auto,$isolation,$event,$clock,$rights];$db=new SnapshotPdo([...$base,$payload,$clock]);$out=$read($db);ck($out['indexable']===true&&json_encode($out['project'])===json_encode($project));ck(!$db->steps&&!$db->active&&end($db->log)==='commit');
$db=new SnapshotPdo([...$base,$payload,$clock]);$out=$read($db,null,false);ck($out['indexable']===false&&$out['project']['title']===$p->title);
$none=$event;$none[1]=false;$expired=$rights;$expired[1]=null;$draft=$event;$draft[1]['lifecycle']='DRAFT';$private=$event;$private[1]['visibility']='INVITE_ONLY';$privateBase=[$auto,$isolation,$private,$clock,$rights];
foreach([[ $auto,$isolation,$none],[$auto,$isolation,$event,$clock,$expired],[$auto,$isolation,$draft,$clock,$rights],$privateBase] as $steps){$db=new SnapshotPdo($steps);ck($read($db)===null&&!$db->steps&&!$db->active);}
$grant=[['session_digest=?','revoked_at IS NULL'],['scope'=>'INVITE_ONLY','policy_version'=>(string)$v,'expires_at'=>(string)($now+1800),'session_expires_at'=>(string)($now+900)],[$wb,$eb,hash('sha256',$session,true)],0];$db=new SnapshotPdo([...$privateBase,$grant,$payload,$clock]);$out=$read($db,$session);ck($out['indexable']===false&&$out['project']['title']===$p->title&&!$db->steps);
$stale=$grant;$stale[1]['policy_version']=(string)($v-1);$revoked=$grant;$revoked[1]=false;foreach([$stale,$revoked] as $bad){$db=new SnapshotPdo([...$privateBase,$bad]);ck($read($db,$session)===null&&!$db->steps);}
$db=new SnapshotPdo($privateBase);ck($read($db,'bad')===null&&!$db->steps);
$badHash=$payload;$badHash[1]['payload_hash']=str_repeat('z',32);$missing=$payload;$missing[1]=false;$badJson=$payload;$badJson[1]=['payload_hash'=>hash('sha256','{}',true),'payload_json'=>'{}'];
foreach([[ [...$base,$badHash],true],[ [...$base,$missing],true],[ [...$base,$badJson],true],[ [...$base,$payload,$clock],false]] as [$steps,$ok]){$db=new SnapshotPdo($steps,$ok);try{$read($db);throw new LogicException('Expected failure');}catch(RuntimeException $ex){ck($ex->getMessage()==='Published read unavailable'&&end($db->log)==='rollback'&&!$db->active&&!$db->steps);}}
$art=fn(SnapshotPdo $db,?string $token=null)=>(new PdoPublishedEventReader($db,$validator,'merchant','sandbox',false))->read($w,$e,$token,true);
$db=new SnapshotPdo($base);ck($art($db,$session)===null&&!$db->steps);
$db=new SnapshotPdo($privateBase);ck($art($db)===null&&!$db->steps);
$db=new SnapshotPdo([...$privateBase,$stale]);ck($art($db,$session)===null&&!$db->steps);
$db=new SnapshotPdo([...$privateBase,$grant,$payload,$clock]);$artOut=$art($db,$session);ck($artOut['privateArtwork']===true&&$artOut['indexable']===false&&$artOut['revisionId']===$r&&$artOut['policyVersion']===$v&&$artOut['workspace']===$w&&$artOut['event']===$e&&!$db->steps);
$artExpired=$clock;$artExpired[1]=$now+900;$db=new SnapshotPdo([...$privateBase,$grant,$payload,$artExpired]);ck($art($db,$session)===null&&!$db->steps);
echo "$n published event reader checks passed\n";

$n=0;
$agendaRow=['id'=>str_repeat('e',32),'title'=>'<b>literal</b>','start'=>'2027-01-01T12:00:00Z','end'=>'2027-01-01T13:00:00Z','visibility'=>'guests','version'=>4];
$giftRow=['id'=>str_repeat('f',32),'title'=>'Regalo','description'=>'Texto','quantity'=>'2','priority'=>'3','status'=>'desired','visibility'=>'guests','link'=>'https://example.org/gift','version'=>9];
$agendaStep=[['FROM organizer_schedule','workspace_id=? AND event_id=?',"visibility='guests'",'LIMIT 501'],[$agendaRow],[$wb,$eb],0];
$giftStep=[['FROM organizer_wishlist','workspace_id=? AND event_id=?',"visibility='guests'",'LIMIT 501'],[$giftRow],[$wb,$eb],0];
$details=fn(SnapshotPdo $db,?string $token=null)=>(new PdoGuestDetails($db,'merchant','sandbox'))->read($w,$e,$token);
$db=new SnapshotPdo([...$base,$agendaStep,$giftStep,$clock]);$out=$details($db);
ck($out===['schedule'=>[['title'=>'<b>literal</b>','start'=>$agendaRow['start'],'end'=>$agendaRow['end']]],'wishlist'=>[['title'=>'Regalo','description'=>'Texto','quantity'=>2,'status'=>'desired','link'=>'https://example.org/gift']]]);
ck(!$db->steps&&!$db->active&&end($db->log)==='commit');
$db=new SnapshotPdo($privateBase);ck($details($db)===null&&!$db->steps);
$db=new SnapshotPdo([...$privateBase,$stale]);ck($details($db,$session)===null&&!$db->steps);
$db=new SnapshotPdo([...$privateBase,$grant,$agendaStep,$giftStep,$clock]);ck($details($db,$session)===$out&&!$db->steps);
$db=new SnapshotPdo([$auto,$isolation,$event,$clock,$expired]);ck($details($db)===null&&!$db->steps);
$privateAgenda=$agendaRow;$privateAgenda['visibility']='private';$privateGift=$giftRow;$privateGift['visibility']='private';$privateGift['quantity']=2;$privateGift['priority']=3;
ck(PdoGuestDetails::project([$privateAgenda],[$privateGift])===['schedule'=>[],'wishlist'=>[]]);
echo "$n guest details checks passed\n";
$n=0;
$agenda=fn(SnapshotPdo $db,?string $token=null)=>(new PdoGuestDetails($db,'merchant','sandbox'))->calendar($w,$e,$token);
$db=new SnapshotPdo([...$base,$agendaStep,$clock]);$ics=$agenda($db);ck(is_string($ics)&&str_contains($ics,'SUMMARY:<b>literal</b>')&&!str_contains($ics,$agendaRow['id'])&&!str_contains($ics,'Regalo'));
ck(!$db->steps&&!$db->active&&end($db->log)==='commit');
$db=new SnapshotPdo($privateBase);ck($agenda($db)===null&&!$db->steps);
$db=new SnapshotPdo([...$privateBase,$stale]);ck($agenda($db,$session)===null&&!$db->steps);
$db=new SnapshotPdo([...$privateBase,$grant,$agendaStep,$clock]);ck($agenda($db,$session)===$ics&&!$db->steps);
$db=new SnapshotPdo([$auto,$isolation,$event,$clock,$expired]);ck($agenda($db)===null&&!$db->steps);
$emptyAgenda=$agendaStep;$emptyAgenda[1]=[];$db=new SnapshotPdo([...$base,$emptyAgenda]);ck($agenda($db)===null&&!$db->steps&&!$db->active);
$hiddenAgenda=$agendaStep;$hiddenAgenda[1]=[$privateAgenda];$db=new SnapshotPdo([...$base,$hiddenAgenda]);ck($agenda($db)===null&&!$db->steps);
$db=new SnapshotPdo([...$base,$agendaStep,$clock],false);try{$agenda($db);ck(false);}catch(RuntimeException){ck(end($db->log)==='rollback'&&!$db->active&&!$db->steps);}
echo "$n guest agenda store checks passed (PDO double)\n";

$n=0;
$expiredAt=$clock;$expiredAt[1]=$now+3600;$grantEnd=$clock;$grantEnd[1]=$now+900;$backwards=$clock;$backwards[1]=$now-1;
$db=new SnapshotPdo([...$base,$payload,$expiredAt]);ck($read($db)===null&&!$db->steps&&!$db->active);
$db=new SnapshotPdo([...$privateBase,$grant,$payload,$grantEnd]);ck($read($db,$session)===null&&!$db->steps);
$db=new SnapshotPdo([...$base,$agendaStep,$giftStep,$expiredAt]);ck($details($db)===null&&!$db->steps);
$db=new SnapshotPdo([...$privateBase,$grant,$agendaStep,$giftStep,$grantEnd]);ck($details($db,$session)===null&&!$db->steps);
$db=new SnapshotPdo([...$base,$agendaStep,$expiredAt]);ck($agenda($db)===null&&!$db->steps);
$db=new SnapshotPdo([...$privateBase,$grant,$agendaStep,$grantEnd]);ck($agenda($db,$session)===null&&!$db->steps);
$db=new SnapshotPdo([...$base,$payload,$backwards]);try{$read($db);ck(false);}catch(RuntimeException){ck(end($db->log)==='rollback'&&!$db->steps);}
$db=new SnapshotPdo([...$base,$agendaStep,$backwards]);try{$agenda($db);ck(false);}catch(RuntimeException){ck(end($db->log)==='rollback'&&!$db->steps);}
$slug=[['FROM profiles p','p.slug=?','e.slug=?'],['workspace_id'=>$w,'event_id'=>$e,'locale'=>'es'],['valentina','boda'],0];
$slugRead=fn(SnapshotPdo $db)=>(new PdoPublishedEventReader($db,$validator,'merchant','sandbox',false))->readPublicBySlug('valentina','boda');
$db=new SnapshotPdo([$auto,$isolation,$slug,$event,$clock,$rights,$payload,$clock]);$public=$slugRead($db);
ck($public['metadata']->url==='https://celebritte.com/valentina/boda'&&$public['metadata']->publicEvent&&!$public['metadata']->indexable&&$public['revisionId']===$r&&$public['policyVersion']===$v&&!$db->steps);
$db=new SnapshotPdo([$auto,$isolation,$slug,$event,$clock,$rights,$payload,$expiredAt]);ck($slugRead($db)===null&&!$db->steps);
echo "$n final publication clock and public slug checks passed (PDO double)\n";
