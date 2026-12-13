<?php
declare(strict_types=1);
require __DIR__.'/../src/Identity/ProfileSlug.php';
foreach(['PriceQuote','PaymentReconciliation','PdoPublicationEntitlements'] as $file) require __DIR__.'/../src/Billing/'.$file.'.php';
foreach(['Policy','PdoPublicationSnapshot','PdoPublicSitemap'] as $file) require __DIR__.'/../src/Publication/'.$file.'.php';
require __DIR__.'/../src/Sharing/PublicSitemap.php';
require __DIR__.'/../src/Studio/StudioProjectValidator.php';
use Celebritte\Publication\{PdoPublicSitemap,PdoPublishedRevision};
use Celebritte\Studio\StudioProjectValidator;
set_error_handler(static function(int $severity,string $message):never{throw new ErrorException($message,0,$severity);});
final class SitemapStatement extends PDOStatement {
    public function __construct(private mixed $value,private array $params=[]){}
    public function execute(?array $params=null):bool {if($params!==$this->params)throw new RuntimeException('Parameters differ');return true;}
    public function fetchColumn(int $column=0):mixed{return $this->value;}
    public function fetch(int $mode=PDO::FETCH_DEFAULT,int $cursorOrientation=PDO::FETCH_ORI_NEXT,int $cursorOffset=0):mixed{return $this->value;}
    public function fetchAll(int $mode=PDO::FETCH_DEFAULT,mixed ...$args):array{return $this->value;}
}
final class SitemapPdo extends PDO {
    public bool $active=false;public array $log=[];
    public function __construct(public array $steps,private bool $commitOk=true){}
    public function getAttribute(int $attribute):mixed{return match($attribute){PDO::ATTR_DRIVER_NAME=>'mysql',PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,default=>false};}
    public function inTransaction():bool{return $this->active;}
    public function beginTransaction():bool{$this->active=true;$this->log[]='begin';return true;}
    public function commit():bool{$this->log[]='commit';if(!$this->commitOk)return false;$this->active=false;return true;}
    public function rollBack():bool{$this->active=false;$this->log[]='rollback';return true;}
    private function step(string $sql):PDOStatement{$this->log[]=$sql;if(!$this->steps)throw new RuntimeException('Unexpected SQL');[$fragments,$value,$params]=array_shift($this->steps);foreach($fragments as $frag)if(!str_contains($sql,$frag))throw new RuntimeException('SQL mismatch');return new SitemapStatement($value,$params);}
    public function query(string $query,?int $fetchMode=null,mixed ...$args):PDOStatement|false{return $this->step($query);}
    public function exec(string $statement):int|false{$this->step($statement);return 0;}
    public function prepare(string $query,array $options=[]):PDOStatement|false{if(!$this->active)throw new RuntimeException('Missing transaction');return $this->step($query);}
}
$n=0;function ck(bool $ok):void{global $n;if(!$ok)throw new RuntimeException('Assertion '.($n+1));++$n;}
function failed(SitemapPdo $db,callable $f):void{try{$f();}catch(RuntimeException $e){ck($e->getMessage()==='Sitemap unavailable'&&end($db->log)==='rollback'&&!$db->active&&!$db->steps);return;}ck(false);}
$w=str_repeat('a',32);$e=str_repeat('b',32);$r=str_repeat('c',32);$now=1800000000;[$wb,$eb]=array_map(hex2bin(...),[$w,$e]);
$auto=[['@@autocommit'],1,[]];$isolation=[['SET TRANSACTION ISOLATION LEVEL REPEATABLE READ, READ ONLY'],null,[]];
$candidate=['workspace_id'=>$w,'event_id'=>$e,'profile_slug'=>'valentina','event_slug'=>'boda'];
$list=[["e.lifecycle='PUBLISHED'","e.visibility='PUBLIC'",'e.index_opt_in=1',"m.role='OWNER'","m.state='ACTIVE'","u.state='ACTIVE'",'u.email_verified_at IS NOT NULL','e.owner_user_id=p.user_id','ep.workspace_id=e.workspace_id','ORDER BY p.slug,e.slug LIMIT 501'],[$candidate],[]];
$row=['lifecycle'=>'PUBLISHED','visibility'=>'PUBLIC','index_opt_in'=>'1','policy_version'=>'1','revision_id'=>$r];
$event=[['FROM events e',"m.role='OWNER'",'u.email_verified_at IS NOT NULL','LEFT JOIN event_publications'],$row,[$wb,$eb]];
$clock=[['UNIX_TIMESTAMP()'],$now,[]];$rights=[['MAX(r.expires_at)','o.workspace_id=r.workspace_id','r.revoked_at IS NULL','r.granted_at<=?','r.expires_at>?',"o.state='APPROVED'","o.state='FREE_GRANTED'"],(string)($now+300),[$wb,$eb,'merchant','production',$now,$now]];
$raw=file_get_contents(__DIR__.'/fixtures/studio-server-sample.json');$validator=new StudioProjectValidator(json_decode($raw,true,32,JSON_THROW_ON_ERROR)['manifest']);
$project=json_decode($raw,false,32,JSON_THROW_ON_ERROR)->projects[0];
$json=$validator->validate(json_encode($project,JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE));
$payload=[['FROM event_publications p JOIN event_revisions','p.revision_id=?','r.schema_version=1','OCTET_LENGTH(r.payload_json)<=2097152'],['payload_hash'=>hash('sha256',$json,true),'payload_json'=>$json],[$wb,$eb,hex2bin($r)]];
$invoke=fn(SitemapPdo $db,bool $allow=true,string $environment='production')=>(new PdoPublicSitemap($db,'merchant',$environment,$allow,$validator))->render();
$empty=\Celebritte\Sharing\PublicSitemap::render([]);
foreach([[false,'production'],[false,'sandbox'],[true,'sandbox']] as [$allow,$env]){$db=new SitemapPdo([]);ck($invoke($db,$allow,$env)===$empty&&$db->log===[]);}
$db=new SitemapPdo([$auto,$isolation,$list,$event,$clock,$rights,$payload,$clock]);$xml=$invoke($db);ck(str_contains($xml,'<loc>https://celebritte.com/valentina/boda</loc>')&&!str_contains($xml,$w)&&!str_contains($xml,$e));ck(!$db->steps&&!$db->active&&end($db->log)==='commit');
foreach(['visibility'=>'PRIVATE','lifecycle'=>'DRAFT','index_opt_in'=>'0','revision_id'=>null] as $key=>$value){$bad=$event;$bad[1][$key]=$value;$db=new SitemapPdo([$auto,$isolation,$list,$bad,$clock,$rights,$clock]);ck($invoke($db)===$empty&&!$db->steps&&end($db->log)==='commit');}
$none=$rights;$none[1]=null;$db=new SitemapPdo([$auto,$isolation,$list,$event,$clock,$none,$clock]);ck($invoke($db)===$empty&&!$db->steps);
$gone=$event;$gone[1]=false;$db=new SitemapPdo([$auto,$isolation,$list,$gone,$clock]);ck($invoke($db)===$empty&&!$db->steps);
$later=$clock;$later[1]=$now+300;$db=new SitemapPdo([$auto,$isolation,$list,$event,$clock,$rights,$payload,$later]);ck($invoke($db)===$empty&&!$db->steps);
$noCandidates=$list;$noCandidates[1]=[];$db=new SitemapPdo([$auto,$isolation,$noCandidates,$clock]);ck($invoke($db)===$empty&&!$db->steps);
$overflow=$list;$overflow[1]=array_fill(0,501,$candidate);$db=new SitemapPdo([$auto,$isolation,$overflow]);failed($db,fn()=>$invoke($db));
$bad=$list;$bad[1][0]['profile_slug']='admin';$db=new SitemapPdo([$auto,$isolation,$bad,$event,$clock,$rights,$payload,$clock]);failed($db,fn()=>$invoke($db));
$back=$clock;$back[1]=$now-1;$db=new SitemapPdo([$auto,$isolation,$list,$event,$clock,$rights,$payload,$back]);failed($db,fn()=>$invoke($db));
$bad=$clock;$bad[1]='invalid';$db=new SitemapPdo([$auto,$isolation,$list,$event,$clock,$rights,$payload,$bad]);failed($db,fn()=>$invoke($db));
$db=new SitemapPdo([$auto,$isolation,$list,$event,$clock,$rights,$payload,$clock],false);failed($db,fn()=>$invoke($db));
$db=new SitemapPdo([]);$db->active=true;try{$invoke($db);ck(false);}catch(LogicException){ck($db->active&&$db->log===[]);}
$badHash=$payload;$badHash[1]['payload_hash']=str_repeat('x',32);
$badJson=$payload;$badJson[1]=['payload_hash'=>hash('sha256','{}',true),'payload_json'=>'{}'];
$missing=$payload;$missing[1]=false;$tooLarge=$payload;$tooLarge[1]['payload_json']=null;
foreach([$badHash,$badJson,$missing,$tooLarge] as $invalid){$db=new SitemapPdo([$auto,$isolation,$list,$event,$clock,$rights,$invalid]);failed($db,fn()=>$invoke($db));}
$db=new SitemapPdo([]);try{PdoPublishedRevision::read($db,$validator,$w,$e,$r);ck(false);}catch(LogicException){ck($db->log===[]);}
$short=$payload;$short[0][3]='OCTET_LENGTH(r.payload_json)<=1';$db=new SitemapPdo([$short]);$db->active=true;
try{PdoPublishedRevision::read($db,$validator,$w,$e,$r,1);ck(false);}catch(RuntimeException){ck(!$db->steps&&$db->active);}
$db=new SitemapPdo([$payload]);$db->active=true;$result=PdoPublishedRevision::read($db,$validator,$w,$e,$r);ck($result['bytes']===strlen($json)&&json_encode($result['project'],JSON_THROW_ON_ERROR)===json_encode($validator->publishedProjection($json),JSON_THROW_ON_ERROR)&&!$db->steps&&$db->active);
$makeSource=fn(SitemapPdo $db,bool $allow=true,string $env='production')=>new PdoPublicSitemap($db,'merchant',$env,$allow,$validator);
$index=\Celebritte\Sharing\SitemapIndex::render(true);$db=new SitemapPdo([]);ck($makeSource($db)->renderIndex()===$index&&$db->log===[]);
foreach([[false,'production'],[true,'sandbox']] as [$allow,$env]){$db=new SitemapPdo([]);$source=$makeSource($db,$allow,$env);ck($source->renderIndex()===\Celebritte\Sharing\SitemapIndex::render(false)&&$source->renderShard('bb')===$empty&&$db->log===[]);}
$shardList=$list;$shardList[0][]='e.id>=? AND e.id<=?';$shardList[2]=[hex2bin('bb'.str_repeat('0',30)),hex2bin('bb'.str_repeat('f',30))];
$db=new SitemapPdo([$auto,$isolation,$shardList,$event,$clock,$rights,$payload,$clock]);ck(str_contains($makeSource($db)->renderShard('bb'),'<loc>https://celebritte.com/valentina/boda</loc>')&&!$db->steps&&!$db->active);
$wrong=$shardList;$wrong[1][0]['event_id']=str_repeat('a',32);$db=new SitemapPdo([$auto,$isolation,$wrong]);failed($db,fn()=>$makeSource($db)->renderShard('bb'));
$overflow=$shardList;$overflow[1]=array_fill(0,501,$candidate);$db=new SitemapPdo([$auto,$isolation,$overflow]);failed($db,fn()=>$makeSource($db)->renderShard('bb'));
$none=$shardList;$none[1]=[];$db=new SitemapPdo([$auto,$isolation,$none,$clock]);ck($makeSource($db)->renderShard('bb')===$empty&&!$db->steps);
$db=new SitemapPdo([]);try{$makeSource($db)->renderShard('BB');ck(false);}catch(InvalidArgumentException){ck($db->log===[]);}
echo "$n public sitemap store checks passed (PDO double; real Studio validator)\n";
