<?php
declare(strict_types=1);
require __DIR__.'/../src/Billing/PriceQuote.php';
require __DIR__.'/../src/Studio/StudioProjectValidator.php';
require __DIR__.'/../src/Billing/PaymentReconciliation.php';
require __DIR__.'/../src/Billing/PdoPublicationEntitlements.php';
require __DIR__.'/../src/Publication/Policy.php';
require __DIR__.'/../src/Publication/PdoEventPublication.php';
use Celebritte\Studio\StudioProjectValidator;
use Celebritte\Publication\{PdoEventPublication,Policy,Visibility};
final class DraftStatement extends PDOStatement {
    public function __construct(private mixed $value,private array $params=[],private int $affected=0){}
    public function execute(?array $params=null):bool {if(($this->params[0]??null)==='RANDOM'){if(!is_string($params[0])||strlen($params[0])!==16)throw new RuntimeException('Invalid generated ID');$this->params[0]=$params[0];$GLOBALS['generatedRevision']=$params[0];}if(($this->params[0]??null)==='GENERATED')$this->params[0]=$GLOBALS['generatedRevision'];if(($this->params[2]??null)==='GENERATED')$this->params[2]=$GLOBALS['generatedRevision'];if($params!==$this->params)throw new RuntimeException('Parameters differ');return true;}
    public function fetchColumn(int $column=0):mixed{return $this->value;}
    public function fetch(int $mode=PDO::FETCH_DEFAULT,int $cursorOrientation=PDO::FETCH_ORI_NEXT,int $cursorOffset=0):mixed{return $this->value;}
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
$raw=file_get_contents(__DIR__.'/fixtures/studio-server-sample.json');$fixture=json_decode($raw,true,32,JSON_THROW_ON_ERROR);$project=json_decode($raw,false,32,JSON_THROW_ON_ERROR)->projects[0];$validator=new StudioProjectValidator($fixture['manifest']);$json=$validator->validate(json_encode($project,JSON_THROW_ON_ERROR));
$w=str_repeat('a',32);$e=str_repeat('b',32);$r=str_repeat('c',32);$digest=str_repeat('x',32);$now=1800000000;[$wb,$eb,$rb]=array_map(hex2bin(...),[$w,$e,$r]);$until=$now+300;
$auto=[['@@autocommit'],1,[],0];$owner=[['JOIN sessions',"m.role='OWNER'",'FOR UPDATE'],['lifecycle'=>'DRAFT','visibility'=>'PRIVATE','index_opt_in'=>0,'policy_version'=>'1'],[$wb,$eb,$digest],0];$draft=[['FROM event_drafts','FOR UPDATE'],['revision_id'=>$r,'version'=>'2','payload_hash'=>hash('sha256',$json,true),'payload_json'=>$json],[$wb,$eb],0];$clock=[['UNIX_TIMESTAMP()'],$now,[],0];$right=[['billing_entitlements',"o.state='APPROVED'","o.state='FREE_GRANTED'"],$until,[$wb,$eb,'merchant','sandbox',$now,$now],0];$pointer=[['SELECT revision_id FROM event_publications','FOR UPDATE'],false,[$wb,$eb],0];$insert=[['INSERT INTO event_publications'],false,[$wb,$eb,$rb,$now],1];$change=[["SET lifecycle='PUBLISHED'",'policy_version=policy_version+1'],false,['PUBLIC',1,$wb,$eb,1],1];
$service=fn(DraftPdo $db)=>new PdoEventPublication($db,$validator,'merchant','sandbox');$publish=fn(DraftPdo $db)=>$service($db)->publish($digest,$w,$e,$r,2,1,Visibility::Public,true);
$base=[$auto,$owner,$draft,$clock,$right,$pointer,$insert,$change,$owner,$clock];$db=new DraftPdo($base);ck($publish($db)===['result'=>'PUBLISHED','policyVersion'=>'2','revisionId'=>$r,'activeUntil'=>$until]&&!$db->steps&&end($db->log)==='commit');
$denied=$owner;$denied[1]=false;$stale=$owner;$stale[1]['policy_version']='2';$old=$draft;$old[1]['version']='1';$missing=$draft;$missing[1]=false;$noright=$right;$noright[1]=null;
foreach([[[$auto,$denied],'DENIED'],[[$auto,$stale],'CONFLICT'],[[$auto,$owner,$old],'CONFLICT'],[[$auto,$owner,$missing],'CONFLICT'],[[$auto,$owner,$draft,$clock,$noright],'RIGHT_REQUIRED']] as [$steps,$result]){$db=new DraftPdo($steps);ck($publish($db)===['result'=>$result]&&!$db->steps&&end($db->log)==='commit');}
$live=$owner;$live[1]['lifecycle']='PUBLISHED';$live[1]['visibility']='PUBLIC';$live[1]['index_opt_in']=1;$existing=$pointer;$existing[1]=$rb;$db=new DraftPdo([$auto,$live,$draft,$clock,$right,$existing,$live,$clock]);ck($publish($db)['result']==='UNCHANGED'&&!$db->steps);
$privateChange=$change;$privateChange[2]=['PRIVATE',0,$wb,$eb,1];$db=new DraftPdo([$auto,$live,$draft,$clock,$right,$existing,$privateChange,$live,$clock]);ck($service($db)->publish($digest,$w,$e,$r,2,1,Visibility::Private)['policyVersion']==='2'&&!$db->steps);
$other=$existing;$other[1]=str_repeat('z',16);$update=[['UPDATE event_publications','revision_id=?'],false,[$rb,$now,$wb,$eb,$other[1]],1];$db=new DraftPdo([$auto,$live,$draft,$clock,$right,$other,$update,$change,$live,$clock]);ck($publish($db)['result']==='PUBLISHED'&&!$db->steps);
$bad=$draft;$bad[1]['payload_hash']=str_repeat('q',32);$badWrite=$change;$badWrite[3]=0;
foreach([[[$auto,$owner,$bad],true],[[$auto,$owner,$draft,$clock,$right,$pointer,$insert,$badWrite],true],[$base,false]] as [$steps,$commit]){$db=new DraftPdo($steps,$commit);try{$publish($db);throw new LogicException('Expected failure');}catch(RuntimeException $ex){ck($ex->getMessage()==='Publication operation not confirmed; reload before retry'&&end($db->log)==='rollback'&&!$db->steps);}}
$delete=[['DELETE FROM event_publications'],false,[$wb,$eb,$rb],1];$withdraw=[["SET lifecycle='UNPUBLISHED'",'index_opt_in=0'],false,[2,$wb,$eb,1],1];$db=new DraftPdo([$auto,$live,$existing,$delete,$withdraw]);ck($service($db)->unpublish($digest,$w,$e,1)===['result'=>'UNPUBLISHED','policyVersion'=>'2']&&!$db->steps);
$db=new DraftPdo([$auto,$owner,$pointer]);ck($service($db)->unpublish($digest,$w,$e,1)['result']==='UNCHANGED'&&!$db->steps);
$ceiling=$live;$ceiling[1]['policy_version']=(string)Policy::MAX_POLICY_VERSION;$db=new DraftPdo([$auto,$ceiling]);ck($service($db)->publish($digest,$w,$e,$r,2,Policy::MAX_POLICY_VERSION,Visibility::Public)['result']==='LIMIT'&&!$db->steps);
$withdraw[2]=[Policy::MAX_POLICY_VERSION,$wb,$eb,Policy::MAX_POLICY_VERSION];$db=new DraftPdo([$auto,$ceiling,$existing,$delete,$withdraw]);ck($service($db)->unpublish($digest,$w,$e,Policy::MAX_POLICY_VERSION)['policyVersion']===(string)Policy::MAX_POLICY_VERSION&&!$db->steps);
$db=new DraftPdo([]);try{$service($db)->publish($digest,$w,$e,$r,2,1,Visibility::Private,true);throw new LogicException('Expected rejection');}catch(InvalidArgumentException){ck($db->log===[]);}
$late=$clock;$late[1]=$until;
$expired=$base;$expired[count($expired)-1]=$late;$db=new DraftPdo($expired);
ck($publish($db)===['result'=>'RIGHT_REQUIRED']&&!$db->steps&&!$db->active&&end($db->log)==='rollback');
$expired=$base;$expired[count($expired)-2]=$denied;$db=new DraftPdo($expired);
ck($publish($db)===['result'=>'DENIED']&&!$db->steps&&!$db->active&&end($db->log)==='rollback');
$db=new DraftPdo([$auto,$live,$draft,$clock,$right,$existing,$live,$late]);ck($publish($db)===['result'=>'RIGHT_REQUIRED']&&!$db->steps&&end($db->log)==='rollback');
$regressed=$clock;$regressed[1]=$now-1;$expired=$base;$expired[count($expired)-1]=$regressed;$db=new DraftPdo($expired);
try{$publish($db);throw new LogicException('Expected failure');}catch(RuntimeException $ex){ck($ex->getMessage()==='Publication operation not confirmed; reload before retry'&&end($db->log)==='rollback'&&!$db->steps);}
echo "$n publication transition checks passed\n";
