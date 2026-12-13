<?php
declare(strict_types=1);
require __DIR__.'/../src/Billing/PriceQuote.php';
require __DIR__.'/../src/Studio/StudioProjectValidator.php';
require __DIR__.'/../src/Studio/PdoStudioDraftStore.php';
use Celebritte\Studio\{StudioProjectValidator,PdoStudioDraftStore};
final class DraftStatement extends PDOStatement {
    public function __construct(private mixed $value,private array $params=[],private int $affected=0){}
    public function execute(?array $params=null):bool {if(($this->params[0]??null)==='RANDOM'){if(!is_string($params[0])||strlen($params[0])!==16)throw new RuntimeException('Invalid generated ID');$this->params[0]=$params[0];$GLOBALS['generatedRevision']=$params[0];}if(($this->params[0]??null)==='GENERATED')$this->params[0]=$GLOBALS['generatedRevision'];if(($this->params[2]??null)==='GENERATED')$this->params[2]=$GLOBALS['generatedRevision'];if($params!==$this->params)throw new RuntimeException('Parameters differ');return true;}
    public function fetchColumn(int $column=0):mixed{return $this->value;}
    public function fetch(int $mode=PDO::FETCH_DEFAULT,int $cursorOrientation=PDO::FETCH_ORI_NEXT,int $cursorOffset=0):mixed{return $this->value;}
    public function fetchAll(int $mode=PDO::FETCH_DEFAULT,mixed ...$args):array{return $this->value;}
    public function rowCount():int{return $this->affected;}
}
final class DraftPdo extends PDO {
    public bool $active=false;public array $log=[];
    public function __construct(public array $steps,private bool $commitOk=true){}
    public function getAttribute(int $attribute):mixed{return match($attribute){PDO::ATTR_DRIVER_NAME=>'mysql',PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,default=>false};}
    public function inTransaction():bool{return $this->active;}
    public function beginTransaction():bool{$this->active=true;$this->log[]='begin';return true;}
    public function commit():bool{$this->log[]='commit';if(!$this->commitOk)return false;$this->active=false;return true;}
    public function rollBack():bool{$this->active=false;$this->log[]='rollback';return true;}
    private function step(string $sql):PDOStatement{$this->log[]=$sql;if(!$this->steps)throw new RuntimeException('Unexpected SQL');[$fragments,$value,$params,$affected]=array_shift($this->steps);foreach($fragments as $frag)if(!str_contains($sql,$frag))throw new RuntimeException('SQL mismatch');return new DraftStatement($value,$params,$affected);}
    public function query(string $query,?int $fetchMode=null,mixed ...$args):PDOStatement|false{return $this->step($query);}
    public function exec(string $statement):int|false{$this->step($statement);return 0;}
    public function prepare(string $query,array $options=[]):PDOStatement|false{if(!$this->active)throw new RuntimeException('Missing transaction');return $this->step($query);}
}
$n=0;function ck(bool $ok):void{global $n;if(!$ok)throw new RuntimeException('Assertion '.($n+1));++$n;}
function reject(callable $f):void{try{$f();throw new LogicException('Expected rejection');}catch(InvalidArgumentException){ck(true);}}
$raw=file_get_contents(__DIR__.'/fixtures/studio-server-sample.json');$fixture=json_decode($raw,true,32,JSON_THROW_ON_ERROR);$projects=json_decode($raw,false,32,JSON_THROW_ON_ERROR)->projects;
$validator=new StudioProjectValidator($fixture['manifest']);$encode=fn($p)=>json_encode($p,JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE);$copy=fn($p)=>json_decode($encode($p),false,32,JSON_THROW_ON_ERROR);
foreach($projects as $p)ck($validator->validate($encode($p))===$encode($p));
$p=$copy($projects[0]);$p->bg='#aabbcc';$p->font='lib:0xproto';$p->title='<script>literal</script>'; $p->radius=4.5;
$p->layerCopies->botanical=[(object)['id'=>'left-leaf-0-copy-1','source'=>'left-leaf-0']];$p->layerLocks->botanical=['left-leaf-0-copy-1'];$p->layerGroups->botanical=[(object)['id'=>'group-1','name'=>'Rosas & luz 🌿','ids'=>['left-leaf-0','left-leaf-0-copy-1']]];$p->botanicalObjects->{'left-leaf-0-copy-1'}=(object)['x'=>10,'color'=>'#aabbcc'];$p->layerCopies->origami=[(object)['id'=>'origami:0-copy-1','source'=>'origami:0']];$p->plateObjects->{'origami:0-copy-1'}=(object)['rotation'=>25];
$canonical=$validator->validate($encode($p));$normalized=json_decode($canonical);ck($normalized->bg==='#AABBCC'&&$normalized->title===$p->title&&$normalized->radius===4.5);ck($normalized->botanicalObjects->{'left-leaf-0-copy-1'}->color==='#AABBCC'&&$normalized->botanicalObjects->{'left-leaf-0-copy-1'}->scale===100&&$normalized->plateObjects->{'origami:0-copy-1'}->rotation===25);ck($validator->validate($canonical)===$canonical);
foreach(['schemaVersion'=>2,'id'=>'unknown','font'=>'url(https://example.invalid)','style'=>'unknown','bg'=>'red;url(x)','title'=>str_repeat('🌿',61),'space'=>49,'image'=>'data:image/png;base64,AAAA','layerLocks'=>[],'blocks'=>(object)[],'html'=>'<script>'] as $key=>$value){$bad=$copy($p);$bad->$key=$value;reject(fn()=>$validator->validate($encode($bad)));}
foreach(['',' leading','trailing ',str_repeat('🌿',25),"a\nb","a\u{202E}b"] as $name){$bad=$copy($p);$bad->layerGroups->botanical[0]->name=$name;reject(fn()=>$validator->validate($encode($bad)));}
foreach([function($q){$q->layerCopies->botanical[0]->source='bad';},function($q){$q->layerCopies->botanical[0]->id='left-leaf-0-copy-55';},function($q){$q->layerLocks->botanical[]='left-leaf-0-copy-1';},function($q){$q->layerGroups->botanical[0]->ids[]='left-leaf-0';},function($q){$q->layerGroups->botanical[]=(object)['id'=>'group-2','name'=>'Other','ids'=>['left-leaf-0','left-leaf-1']];},function($q){$q->plateObjects->{'origami:0-copy-1'}->x=101;},function($q){$q->plateObjects->bad=(object)[];},function($q){$q->blocks[1]->id=$q->blocks[0]->id;},function($q){$q->blocks[0]->image='https://example.invalid';},function($q){unset($q->title);}] as $mutate){$bad=$copy($p);$mutate($bad);reject(fn()=>$validator->validate($encode($bad)));}
reject(fn()=>$validator->validate('['.str_repeat('0,',140001).'0]'));reject(fn()=>$validator->validate(str_repeat(' ',StudioProjectValidator::MAX_BYTES+1)));reject(fn()=>$validator->validate('{"title":"\ud800"}'));
$w=str_repeat('a',32);$e=str_repeat('b',32);$rid=str_repeat('c',32);$u=hex2bin(str_repeat('d',32));$digest=str_repeat('x',32);$now=1800000000;[$wb,$eb]=array_map(hex2bin(...),[$w,$e]);$hash=hash('sha256',$canonical,true);
$auto=[['@@autocommit'],1,[],0];$owner=[['JOIN sessions',"m.role='OWNER'",'FOR UPDATE'],$u,[$wb,$eb,$digest],0];$denied=$owner;$denied[1]=false;
$prior=[['FROM event_drafts','FOR UPDATE'],false,[$wb,$eb],0];$usage=[['COUNT(*) AS revisions','SUM(OCTET_LENGTH(payload_json))'],['revisions'=>'0','bytes'=>'0'],[$wb,$eb],0];$clock=[['UNIX_TIMESTAMP()'],$now,[],0];
$insert=[['INSERT INTO event_revisions','schema_version'],false,['RANDOM',$wb,$eb,$u,$canonical,$hash,$now],1];$pointer=[['INSERT INTO event_drafts'],false,[$wb,$eb,'GENERATED',$now],1];
$invoke=fn(DraftPdo $db,int $version=0)=>(new PdoStudioDraftStore($db,$validator))->save($digest,$w,$e,$version,$encode($p));
$create=[$auto,$owner,$prior,$usage,$clock,$insert,$pointer];$db=new DraftPdo($create);$out=$invoke($db);ck($out['result']==='SAVED'&&$out['version']==='1'&&$out['revisionId']===bin2hex($GLOBALS['generatedRevision']));ck(!$db->steps&&!$db->active&&end($db->log)==='commit');
$existing=$prior;$existing[1]=['revision_id'=>$rid,'version'=>'9007199254740993','payload_hash'=>$hash];$db=new DraftPdo([$auto,$owner,$existing]);ck($invoke($db,9007199254740993)===['result'=>'UNCHANGED','version'=>'9007199254740993','revisionId'=>$rid]);
$changed=$existing;$changed[1]['payload_hash']=str_repeat('z',32);$update=[['UPDATE event_drafts SET revision_id=?','version=version+1','version=?'],false,['GENERATED',$now,$wb,$eb,9007199254740993],1];$db=new DraftPdo([$auto,$owner,$changed,$usage,$clock,$insert,$update]);$out=$invoke($db,9007199254740993);ck($out['result']==='SAVED'&&$out['version']==='9007199254740994'&&!$db->steps);
$full=$usage;$full[1]['revisions']='100';$large=$usage;$large[1]['bytes']='67108864';
foreach([[[$auto,$denied],0,'DENIED'],[[$auto,$owner,$prior],1,'CONFLICT'],[[$auto,$owner,$existing],0,'CONFLICT'],[[$auto,$owner,$prior,$full],0,'LIMIT'],[[$auto,$owner,$prior,$large],0,'LIMIT']] as [$steps,$v,$expected]){$db=new DraftPdo($steps);ck($invoke($db,$v)===['result'=>$expected]&&!$db->steps&&!$db->active&&end($db->log)==='commit');}
$badPointer=$pointer;$badPointer[3]=0;foreach([[[$auto,$owner,$prior,$usage,$clock,$insert,$badPointer],true],[$create,false]] as [$steps,$ok]){$db=new DraftPdo($steps,$ok);try{$invoke($db);throw new LogicException('Expected rollback');}catch(RuntimeException $ex){ck($ex->getMessage()==='Studio operation not confirmed; reload before retry'&&end($db->log)==='rollback'&&!$db->steps);}}
$readOwner=$owner;$readOwner[0]=['JOIN sessions','s.revoked_at IS NULL'];$isolation=[['REPEATABLE READ, READ ONLY'],null,[],0];$read=[['FROM event_drafts','CASE WHEN OCTET_LENGTH'],['revision_id'=>$rid,'version'=>'1','payload_hash'=>$hash,'payload_json'=>$canonical],[$wb,$eb],0];
$load=fn(DraftPdo $db)=>(new PdoStudioDraftStore($db,$validator))->load($digest,$w,$e);$db=new DraftPdo([$auto,$isolation,$readOwner,$read]);ck($load($db)===['version'=>'1','revisionId'=>$rid,'project'=>$canonical]&&!$db->steps);
$empty=$read;$empty[1]=false;$db=new DraftPdo([$auto,$isolation,$readOwner,$empty]);ck($load($db)===['version'=>'0','revisionId'=>null,'project'=>null]);$readDenied=$readOwner;$readDenied[1]=false;$db=new DraftPdo([$auto,$isolation,$readDenied]);ck($load($db)===null&&!$db->steps);
$bad=$read;$bad[1]['payload_hash']=str_repeat('z',32);$db=new DraftPdo([$auto,$isolation,$readOwner,$bad]);try{$load($db);throw new LogicException('Expected rollback');}catch(RuntimeException){ck(end($db->log)==='rollback'&&!$db->steps);}
$db=new DraftPdo([]);reject(fn()=>(new PdoStudioDraftStore($db,$validator))->save($digest,$w,$e,0,'{}'));ck($db->log===[]);
echo "$n Studio server draft checks passed\n";

$n=0;
$readOwner=$owner;$readOwner[0]=['JOIN sessions',"m.role='OWNER'"];
$iso=[['SET TRANSACTION ISOLATION LEVEL REPEATABLE READ, READ ONLY'],null,[],0];
$currentId=str_repeat('e',32);$oldId=str_repeat('f',32);
$current=[['FROM event_drafts'],['revision_id'=>$currentId,'version'=>'9'],[$wb,$eb],0];
$published=[['FROM event_publications'],$oldId,[$wb,$eb],0];
$rows=[['FROM event_revisions','LIMIT 101'],[['id'=>$currentId,'created_at'=>(string)$now,'bytes'=>(string)strlen($canonical)],['id'=>$oldId,'created_at'=>(string)($now-1),'bytes'=>(string)strlen($canonical)]],[$wb,$eb],0];
$db=new DraftPdo([$auto,$iso,$readOwner,$current,$published,$rows]);$store=new PdoStudioDraftStore($db,$validator);
$out=$store->history($digest,$w,$e);ck($out['version']==='9'&&$out['revisions'][0]['current']===true&&$out['revisions'][1]['published']===true&&!$db->steps);
$locked=$current;$locked[0][]='FOR UPDATE';
$revisionRow=[['FROM event_revisions','id=?'],['payload_json'=>$canonical,'payload_hash'=>$hash],[$wb,$eb,hex2bin($oldId)],0];
$restorePointer=[['UPDATE event_drafts','version=version+1'],false,[hex2bin($oldId),$now,$wb,$eb,9],1];
$db=new DraftPdo([$auto,$owner,$locked,$revisionRow,$clock,$restorePointer]);$store=new PdoStudioDraftStore($db,$validator);ck($store->restore($digest,$w,$e,9,$oldId)===['result'=>'SAVED','version'=>'10','revisionId'=>$oldId]&&!$db->steps);
$db=new DraftPdo([$auto,$owner,$locked]);$store=new PdoStudioDraftStore($db,$validator);ck($store->restore($digest,$w,$e,8,$oldId)===['result'=>'CONFLICT']&&!$db->steps);
$absent=$revisionRow;$absent[1]=false;$db=new DraftPdo([$auto,$owner,$locked,$absent]);$store=new PdoStudioDraftStore($db,$validator);ck($store->restore($digest,$w,$e,9,$oldId)===['result'=>'DENIED']&&!$db->steps);
echo "$n Studio history/restore checks passed\n";

$n=0;
$chunk=static fn(string $type,string $data)=>pack('N',strlen($data)).$type.$data.hash('crc32b',$type.$data,true);
$png="\x89PNG\r\n\x1a\n".$chunk('IHDR',pack('NNCCCCC',1,1,8,6,0,0,0)).$chunk('tEXt',"Comment\0PRIVATE").$chunk('IDAT',gzcompress("\0\xff\0\0\xff")).$chunk('IEND','');
$withPhoto=$copy($projects[0]);$withPhoto->image='data:image/png;base64,'.base64_encode($png);$withPhoto->blocks[0]->image=$withPhoto->image;
reject(fn()=>$validator->validate($encode($withPhoto)));
$normalizedPhoto=$validator->validate($encode($withPhoto),true);$photo=json_decode($normalizedPhoto);
ck($validator->validate($normalizedPhoto)===$normalizedPhoto&&$photo->image!==$withPhoto->image&&$photo->blocks[0]->image===$photo->image);
$projection=$validator->publishedProjection($normalizedPhoto);
ck($projection['media']['image']===$photo->image&&$projection['media']['blocks'][0]===$photo->image&&!isset($projection['image']));
$bad=$copy($withPhoto);$bad->image='data:image/jpeg;base64,AAAA';reject(fn()=>$validator->validate($encode($bad),true));
echo "$n Studio integrated media checks passed\n";
