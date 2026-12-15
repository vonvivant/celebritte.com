<?php
declare(strict_types=1);

// MUTATING disposable exercise. Never run on a shared/production database. Synthetic rows retained.
if (PHP_SAPI!=='cli') { http_response_code(404); exit(1); }
ini_set('display_errors','0'); ini_set('log_errors','0'); ini_set('zend.exception_ignore_args','1');
if ($argc!==4 || ($argv[1]??'')!=='--disposable') {
    fwrite(STDERR,"Usage: publication-admin-db-lab.php --disposable DB_CONFIG WEB_ROOT\n"); exit(2);
}
use Celebritte\Infrastructure\{DatabaseConfig,MariaDbLab,MigrationPlan,PdoSchemaTopology,PdoSchemaColumns,PdoSchemaIntegrity,PdoSchemaSecurity};
use Celebritte\Admin\{AdminSeedVault,AdminTotp,AdminThrottle,PdoAdminAccess,PdoAdminProvisioner,PdoAdminPrices,PdoAdminOffers,AdminCoupon,AdminFreeCampaign,PdoAdminModeration};
use Celebritte\Identity\{Credentials,PdoPasswordSessionStore};
use Celebritte\Security\{FileRateLimitStore,SessionTransport,GuestThrottle,OrganizerThrottle};
use Celebritte\Infrastructure\PublicationLabBootstrap;
use Celebritte\Http\{PublicationLabEntry,GuestEventResponse};
use Celebritte\Billing\{PriceVersion,PdoBillingCheckout,PdoFreePublication,PdoFreeCampaignSelector};
use Celebritte\Studio\{StudioProjectValidator,PdoStudioDraftStore};
use Celebritte\Publication\{PdoEventPublication,PdoPublishedEventReader,PdoGuestAccess,PdoPublicSitemap,Visibility};

$n=0;
function expect(bool $ok):void { global $n;if (!$ok) throw new RuntimeException('Lab assertion failed');++$n; }
function writeRow(PDO $db,string $sql,#[\SensitiveParameter] array $params):void
{ $s=$db->prepare($sql); expect($s->execute($params)&&$s->rowCount()===1); }

$root=dirname(__DIR__);$stage='load';$db=null;$second=null;$held=false;$lock=null;$ok=false;$quotaDir=null;
try {
    require_once $root.'/src/identity-runtime.php';
    require_once $root.'/src/admin-runtime.php';
    require_once $root.'/src/publication-runtime.php';
    require_once $root.'/src/billing-runtime.php';
    foreach (['MariaDbLab','MigrationPlan','SchemaTopology','PdoSchemaTopology','SchemaColumns','PdoSchemaColumns','SchemaIntegrity','PdoSchemaIntegrity','SchemaSecurity','PdoSchemaSecurity'] as $class)
        require_once $root.'/src/Infrastructure/'.$class.'.php';
    $config=DatabaseConfig::load($argv[2],$argv[3],$root); MariaDbLab::target($config->database);
    $stage='connect';$db=$config->connect();
    expect($db->query('SELECT DATABASE()')->fetchColumn()===$config->database&&str_contains((string)$db->query('SELECT VERSION()')->fetchColumn(),'MariaDB'));
    $stage='lock';$lock='cele:'.substr(hash('sha256',$config->database),0,58);
    $s=$db->prepare('SELECT GET_LOCK(?,0)');expect($s->execute([$lock])&&(int)$s->fetchColumn()===1);$held=true;
    $stage='base-audit';PdoSchemaSecurity::objects($db);PdoSchemaTopology::verify($db);PdoSchemaColumns::verify($db);
    PdoSchemaIntegrity::verify($db,MigrationPlan::inventory($root.'/database/migrations'));
    $counts=[];foreach(MariaDbLab::TABLES as $table)$counts[$table]=$db->query('SELECT COUNT(*) FROM '.$table)->fetchColumn();
    MariaDbLab::emptyApplication($counts);
    $stage='draft-preflight';$ddl=[];
    // Verify every input before the first implicit DDL commit. No retries or destructive cleanup.
    foreach ([
        ['002_organizer.sql','f981299ced7096161ad4b7f9d17fa1d488607cd3',['organizer_settings','organizer_invitations','organizer_schedule','organizer_wishlist','organizer_inbox','organizer_outbox']],
        ['005_billing_checkout.sql','43767aa8be1f28737f2a70ad23579588a7bea992',['billing_price_versions','billing_price_addons','billing_coupons','billing_orders']],
        ['006_billing_reconciliation.sql','5513058308627beeefcd34df20ba5033a29e1c7e',['billing_payment_bindings','billing_payment_ledger','billing_entitlements']],
        ['007_free_publication.sql','3278efcacc0a6cf970e58e970f62bd4bba27dc4b',['billing_free_policies','billing_free_grants']],
        ['008_event_revisions.sql','f37a3571cfad63bc6b846a2ee0d037dc5f920bcb',['event_revisions','event_publications','event_drafts']],
        ['009_guest_access.sql','2fe7ec8739f337228c23bd05c4e8b8d53ec84c44',['event_guest_grants']],
        ['013_admin_access.sql','fb2d072b0446fafa86c281c34f0c9311fda9f0f6',['admin_principals','admin_sessions','admin_audit','admin_provision_audit']],
        ['014_admin_catalog_mutex.sql','e3a293ca43301bc05b7b00cc4d26c355d1677459',['admin_catalog_mutex','@mutex']],
        ['015_free_switch.sql','3cb1f2429cdc90f02fa57619747daf63cd0a276d',['billing_free_switch','@switch']],
        ['016_admin_moderation.sql','c32993973c567797ddf6a31d93cf99409e469769',['admin_user_versions']],
    ] as [$name,$hash,$tables]) {
        $sql=file_get_contents($root.'/database/drafts/'.$name);
        expect(is_string($sql)&&sha1('blob '.strlen($sql)."\0".$sql)===$hash);
        $parts=array_map('trim',explode(';',(string)preg_replace('/^--[^\r\n]*(?:\r?\n|$)/m','',$sql)));
        expect(array_pop($parts)===''&&count($parts)===count($tables));
        foreach($parts as $i=>$part){expect(match($tables[$i]){'@mutex'=>$part==='INSERT INTO admin_catalog_mutex(id) VALUES(1)','@switch'=>$part==='INSERT INTO billing_free_switch(id) VALUES(1)',default=>str_starts_with($part,'CREATE TABLE '.$tables[$i].' (')});$ddl[]=$part;}
    }
    $stage='draft-ddl';foreach($ddl as $statement)expect($db->exec($statement)!==false);
    $stage='fixtures';$second=$config->connect();expect($second->query('SELECT CONNECTION_ID()')->fetchColumn()!==$db->query('SELECT CONNECTION_ID()')->fetchColumn());
    $now=(int)$db->query('SELECT UNIX_TIMESTAMP()')->fetchColumn();
    foreach([$db,$second] as $conn)expect($conn->exec('SET timestamp='.(string)$now)!==false);
    $accounts=[];foreach(['admin','a','b'] as $name){
        [$u,$w,$e]=array_map(static fn()=>random_bytes(16),range(1,3));$bearer=Credentials::issueToken();$digest=Credentials::tokenDigest($bearer);$pass=bin2hex(random_bytes(24));
        writeRow($db,"INSERT INTO users(id,email_key,password_hash,email_verified_at,state,locale,created_at) VALUES(?,?,?,UTC_TIMESTAMP(6),'ACTIVE','es',UTC_TIMESTAMP(6))",[$u,'lab-'.bin2hex($u).'@example.invalid',Credentials::hashPassword($pass)]);
        writeRow($db,'INSERT INTO sessions(token_digest,user_id,created_at,expires_at) VALUES(?,?,UTC_TIMESTAMP(6),UTC_TIMESTAMP(6)+INTERVAL 1 HOUR)',[$digest,$u]);
        if($name!=='admin'){
            writeRow($db,'INSERT INTO workspaces(id,created_at) VALUES(?,UTC_TIMESTAMP(6))',[$w]);
            writeRow($db,"INSERT INTO memberships(workspace_id,user_id,role,state,created_at) VALUES(?,?,'OWNER','ACTIVE',UTC_TIMESTAMP(6))",[$w,$u]);
            writeRow($db,'INSERT INTO profiles(user_id,workspace_id,slug,public_opt_in,created_at) VALUES(?,?,?,1,UTC_TIMESTAMP(6))',[$u,$w,'lab-owner-'.$name]);
            writeRow($db,"INSERT INTO events(id,workspace_id,owner_user_id,slug,title,lifecycle,visibility,created_at) VALUES(?,?,?,'lab-event','Synthetic event','DRAFT','PRIVATE',UTC_TIMESTAMP(6))",[$e,$w,$u]);
        }
        $accounts[$name]=['id'=>bin2hex($u),'w'=>bin2hex($w),'e'=>bin2hex($e),'d'=>$digest,'bearer'=>$bearer,'pass'=>$pass,'slug'=>'lab-owner-'.$name];
    }
    $a=$accounts['a'];$b=$accounts['b'];$operator=$accounts['admin'];$d=$operator['d'];$key=static fn()=>bin2hex(random_bytes(16));
    $stage='admin';$quotaDir=dirname($argv[2]).'/publication-lab-quota-'.bin2hex(random_bytes(12));
    expect(mkdir($quotaDir,0700));expect(file_put_contents($quotaDir.'/quota.lock','')===0&&chmod($quotaDir.'/quota.lock',0600));
    $initial='{"last":0,"buckets":[]}';expect(file_put_contents($quotaDir.'/quota.json',$initial)===strlen($initial)&&chmod($quotaDir.'/quota.json',0600));
    $vault=new AdminSeedVault(random_bytes(32));$quota=new AdminThrottle(new FileRateLimitStore($quotaDir),random_bytes(32));
    $provision=new PdoAdminProvisioner($db,$vault);$access=new PdoAdminAccess($db,$vault,$quota);$access2=new PdoAdminAccess($second,$vault,$quota);
    $counter=intdiv($now,30);do{$seed=random_bytes(20);$codes=array_map(fn($c)=>AdminTotp::code($seed,$c),[$counter-1,$counter,$counter+1]);}while(count(array_unique($codes))!==3);
    expect($provision->enroll($operator['id'],'SUPERADMIN',0,$seed,$codes[0],'Synthetic enrollment',1000)==='ENROLL');
    $session=$access->elevate($d,$operator['pass'],$codes[1],'127.0.0.1');expect(is_array($session));
    $admin=Credentials::tokenDigest($session['token']);
    $prices=new PdoAdminPrices($db,$access);$offers=new PdoAdminOffers($db,$access);$offers2=new PdoAdminOffers($second,$access2);$mod=new PdoAdminModeration($second,$access2);
    $stage='offers';
    $p=new PriceVersion($key(),'lab-free','AR','ARS',0,0,7,$now-60,$now+3600);
    $paid=new PriceVersion($key(),'lab-paid','AR','ARS',1000,0,7,$now-60,$now+3600);
    foreach([[$p,true],[$paid,false]] as [$v,$free]){
        expect($prices->create($admin,$d,$v,$free,'Synthetic price')['result']==='CREATED');
        expect($prices->availability($admin,$d,$v->id,'1',false,true,'Synthetic activation')['result']==='SAVED');
    }
    $coupon=new AdminCoupon($key(),$paid->id,'fixed',100,$now+1800,1);
    expect($offers->createCoupon($admin,$d,$coupon,'Synthetic coupon')['result']==='CREATED');
    expect($offers2->availability($admin,$d,'coupon',$paid->id,$coupon->id,'1',false,true,'Synthetic activation')['result']==='SAVED');
    $campaign=new AdminFreeCampaign($key(),$p->id,$now-30,$now+1800,2,1);
    $overlap=new AdminFreeCampaign($key(),$p->id,$now-10,$now+1200,2,1);
    expect($offers->createCampaign($admin,$d,$campaign,'Synthetic campaign')['result']==='CREATED');
    expect($offers2->availability($admin,$d,'campaign',$p->id,$campaign->id,'1',false,true,'Synthetic activation')['result']==='SAVED');
    expect($offers->createCampaign($admin,$d,$overlap,'Synthetic overlap')['result']==='CREATED');
    expect($offers2->availability($admin,$d,'campaign',$p->id,$overlap->id,'1',false,true,'Synthetic overlap')['result']==='OVERLAP');
    expect($offers2->list($admin,$d,$p->id)['global']===['enabled'=>false,'version'=>'1']);
    $checkout=new PdoBillingCheckout($db,'lab','sandbox','AR','ARS',true,new PdoFreeCampaignSelector($db));
    $free=new PdoFreePublication($second,'lab','sandbox','AR','ARS',null,true,new PdoFreeCampaignSelector($second));
    $create=static fn(array $x,string $price,?string $coupon=null)=>$checkout->create($x['d'],$x['w'],$x['e'],$key(),$price,[],$coupon);
    expect($create($a,$p->id)['result']==='FREE_UNAVAILABLE');
    $discount=$create($a,$paid->id,$coupon->id);expect($discount['result']==='CREATED'&&$discount['quote']['totalMinor']===900);
    expect($create($b,$paid->id,$coupon->id)['result']==='COUPON_UNAVAILABLE');
    expect($checkout->cancelDraft($a['d'],$a['w'],$a['e'],$discount['id'])['result']==='CANCELLED');
    expect($offers2->list($admin,$d,$paid->id)['coupons'][0]['used']===0);
    $stage='coupon-race';require_once __DIR__.'/guest-race-fixture.php';
    $race=static fn(array $x,string $op)=>['w'=>$x['w'],'e'=>$x['e'],'token'=>$x['bearer'],'op'=>$op];
    $terms=['price'=>$paid->id,'coupon'=>$coupon->id];
    expect(raceGuest($db,$argv[2],$argv[3],$race($a,'checkout')+$terms+['request'=>$key()],$race($b,'checkout')+$terms+['request'=>$key()])===['COUPON_UNAVAILABLE','CREATED']);
    $rows=$db->query("SELECT LOWER(HEX(id)) AS id,LOWER(HEX(event_id)) AS event FROM billing_orders WHERE state='DRAFT_ORDER'")->fetchAll(PDO::FETCH_ASSOC);
    expect(count($rows)===1&&$offers2->list($admin,$d,$paid->id)['coupons'][0]['used']===1);
    $winner=$rows[0]['event']===$a['e']?$a:$b;expect($winner['e']===$rows[0]['event']);
    expect($checkout->cancelDraft($winner['d'],$winner['w'],$winner['e'],$rows[0]['id'])['result']==='CANCELLED');
    expect($offers2->list($admin,$d,$paid->id)['coupons'][0]['used']===0);
    expect($offers->globalFree($admin,$d,'1',false,true,'Synthetic enable')['result']==='SAVED');
    $oa=$create($a,$p->id);expect($oa['result']==='CREATED');
    expect($offers2->globalFree($admin,$d,'2',true,false,'Synthetic disable')['result']==='SAVED');
    expect($free->grant($a['d'],$a['w'],$a['e'],$oa['id'])==='DISABLED');
    expect($offers2->globalFree($admin,$d,'2',true,false,'Synthetic stale')['result']==='CONFLICT');
    expect($offers->globalFree($admin,$d,'3',false,true,'Synthetic enable')['result']==='SAVED');
    expect($free->grant($a['d'],$a['w'],$a['e'],$oa['id'])==='FREE_GRANTED');
    $ob=$create($b,$p->id);expect($ob['result']==='CREATED'&&$free->grant($b['d'],$b['w'],$b['e'],$ob['id'])==='FREE_GRANTED');
    expect($free->grant($a['d'],$a['w'],$a['e'],$oa['id'])==='ALREADY_GRANTED');
    expect($create($a,$p->id)['result']==='FREE_UNAVAILABLE');
    $stage='real-studio-project';
    // Only the trusted generator's bounded image-free factory payload is accepted via stdin.
    $raw=stream_get_contents(STDIN,2097153);expect(is_string($raw)&&strlen($raw)<=2097152);
    $projects=json_decode($raw,false,32,JSON_THROW_ON_ERROR);expect(is_array($projects)&&count($projects)===50);
    $project=$projects[0];$project->title='Synthetic original';$project->intro='Synthetic public description';
    $validator=StudioProjectValidator::fromCatalog();$json=json_encode($project,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
    $canonical=$validator->validate($json,true);
    $draft=new PdoStudioDraftStore($db,$validator);$draft2=new PdoStudioDraftStore($second,$validator);
    $publish=new PdoEventPublication($db,$validator,'lab','sandbox');
    $reader=new PdoPublishedEventReader($second,$validator,'lab','sandbox',false);
    $guest=new PdoGuestAccess($db,'lab','sandbox');
    expect($draft2->save($b['d'],$a['w'],$a['e'],0,$json)['result']==='DENIED');
    $first=$draft->save($a['d'],$a['w'],$a['e'],0,$json);
    expect($first['result']==='SAVED'&&$draft2->load($a['d'],$a['w'],$a['e'])['project']===$canonical);
    $r=$first['revisionId'];expect($draft2->save($a['d'],$a['w'],$a['e'],1,$json)['result']==='UNCHANGED');
    expect($reader->read($a['w'],$a['e'])===null&&$reader->readPublicBySlug($a['slug'],'lab-event')===null);
    expect($publish->publish($b['d'],$a['w'],$a['e'],$r,1,1,Visibility::Public)['result']==='DENIED');
    expect($publish->publish($a['d'],$a['w'],$a['e'],$r,1,1,Visibility::Public,true)['result']==='PUBLISHED');
    $public=$reader->readPublicBySlug($a['slug'],'lab-event');
    expect($public['project']['title']==='Synthetic original'&&$public['metadata']->indexable===false&&$public['revisionId']===$r);
    expect($publish->publish($a['d'],$a['w'],$a['e'],$r,1,2,Visibility::Public,true)['result']==='UNCHANGED');
    expect(!str_contains((new PdoPublicSitemap($second,'lab','sandbox',true,$validator))->render(),'lab-event'));
    $stage='http-public';
    // Exercise the actual mounting boundary, quota store, CSRF and PDO backend together.
    // Synthetic server metadata is not evidence of a deployed TLS listener.
    $transport=new SessionTransport(random_bytes(32));$store=new FileRateLimitStore($quotaDir);
    $gq=new GuestThrottle($store,random_bytes(32));$oq=new OrganizerThrottle($store,random_bytes(32));
    $factory=fn()=>PublicationLabBootstrap::assemble($second,$validator,$transport,$gq,$oq,'lab');
    $http=static function(string $path,string $method='GET',string $cookie='',string $body='',array $headers=[])use($factory,$now):GuestEventResponse{
        $server=array_replace(['HTTPS'=>'on','HTTP_HOST'=>'celebritte.com','REQUEST_URI'=>$path,'REQUEST_METHOD'=>$method,'REMOTE_ADDR'=>'192.0.2.1','HTTP_COOKIE'=>$cookie,'CONTENT_LENGTH'=>(string)strlen($body)],$method==='POST'?['HTTP_ORIGIN'=>'https://celebritte.com','HTTP_SEC_FETCH_SITE'=>'same-origin','CONTENT_TYPE'=>'application/json']:[],$headers);
        $input=fopen('php://temp','w+b');if(!is_resource($input))throw new RuntimeException('Fixture stream unavailable');
        try{if(fwrite($input,$body)!==strlen($body)||!rewind($input))throw new RuntimeException('Fixture write unavailable');return PublicationLabEntry::dispatch(true,$server,$input,$now,$factory);}finally{fclose($input);}
    };
    $ownerA=SessionTransport::SESSION.'='.$a['bearer'];$ownerB=SessionTransport::SESSION.'='.$b['bearer'];
    $ownerPath='/owner-publication-lab/'.$a['w'].'/'.$a['e'];
    $guestPath='/guest-event-lab/'.$a['w'].'/'.$a['e'];$publicPath='/public-event-lab/'.$a['slug'].'/lab-event';
    $decode=static fn(GuestEventResponse $response)=>json_decode($response->body(),true,32,JSON_THROW_ON_ERROR);
    $post=static fn(string $path,string $cookie,array $fields,string $csrf)=>$http($path,'POST',$cookie,json_encode($fields,JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES),['HTTP_X_CELEBRITTE_CSRF'=>$csrf]);
    expect($http($ownerPath.'/draft')->status===403&&$http($ownerPath.'/draft','GET',$ownerB)->status===404);
    $ownerRead=$http($ownerPath.'/draft','GET',$ownerA);expect($ownerRead->status===200&&$decode($ownerRead)['project']['title']==='Synthetic original'&&in_array(['Cache-Control','no-store'],$ownerRead->headers(),true));
    $publicationCsrf=$decode($ownerRead)['publicationCsrf'];
    $publicPage=$http($publicPath);expect($publicPage->status===200&&str_contains($publicPage->body(),'Synthetic original')&&in_array(['X-Robots-Tag','noindex, nofollow'],$publicPage->headers(),true));
    $qr=$http($publicPath.'/qr.png');expect($qr->status===200&&str_starts_with($qr->body(),"\x89PNG\r\n\x1a\n"));
    expect($http($publicPath.'/card/artwork-square')->status===200);
    $stage='revision';
    $project->title='Synthetic private draft';$json2=json_encode($project,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
    $next=$draft->save($a['d'],$a['w'],$a['e'],1,$json2);expect($next['result']==='SAVED');
    expect($draft2->save($a['d'],$a['w'],$a['e'],1,$json)['result']==='CONFLICT');
    expect($reader->readPublicBySlug($a['slug'],'lab-event')['project']['title']==='Synthetic original');
    expect($publish->publish($a['d'],$a['w'],$a['e'],$r,1,2,Visibility::Private)['result']==='CONFLICT');
    $changeVisibility=['revisionId'=>$next['revisionId'],'draftVersion'=>'2','policyVersion'=>'2','visibility'=>'PRIVATE','indexOptIn'=>false];
    expect($post($ownerPath.'/publish',$ownerA,$changeVisibility,$decode($ownerRead)['csrf'])->status===403);
    expect($post($ownerPath.'/publish',$ownerB,$changeVisibility,$publicationCsrf)->status===403);
    $res=$post($ownerPath.'/publish',$ownerA,$changeVisibility,$publicationCsrf);
    expect($res->status===200&&$decode($res)['result']==='PUBLISHED');
    expect($http($publicPath)->status===404&&$http($publicPath.'/qr.png')->status===404);
    expect($http($guestPath)->status===404&&$http($guestPath.'/card/artwork-square')->status===404);
    expect($reader->readPublicBySlug($a['slug'],'lab-event')===null&&$reader->read($a['w'],$a['e'])===null);
    $stage='http-private';
    $grants=$http($ownerPath.'/grants','GET',$ownerA);expect($grants->status===200);
    $issue=$post($ownerPath.'/issue',$ownerA,['invitationId'=>null,'ttl'=>1800],$decode($grants)['csrf']);expect($issue->status===200);
    $g=$decode($issue);$code='token='.$g['token'];
    expect($http($guestPath.'/redeem','GET','','',[])->status===405);
    expect($http($guestPath.'/redeem','POST','',$code,['CONTENT_TYPE'=>'application/x-www-form-urlencoded','HTTP_ORIGIN'=>'https://other.invalid'])->status===403);
    $redeemed=$http($guestPath.'/redeem','POST','',$code,['CONTENT_TYPE'=>'application/x-www-form-urlencoded']);expect($redeemed->status===204&&$redeemed->body()==='');
    $cookies=array_values(array_filter($redeemed->headers(),fn($h)=>$h[0]==='Set-Cookie'));expect(count($cookies)===1);
    $cookie=$cookies[0][1];expect(str_contains($cookie,'Secure; HttpOnly; SameSite=Strict')&&str_contains($cookie,'Path=/'));
    $guestCookie=explode(';',$cookie,2)[0];$gs=['session'=>explode('=',$guestCookie,2)[1]];
    expect($http($guestPath.'/redeem','POST','',$code,['CONTENT_TYPE'=>'application/x-www-form-urlencoded'])->status===404);
    $private=$http($guestPath,'GET',$guestCookie);expect($private->status===200&&$decode($private)['project']['title']==='Synthetic private draft'&&$decode($private)['privateArtwork']===true&&in_array(['Cache-Control','no-store'],$private->headers(),true));
    expect($http($guestPath.'/card/artwork-square','GET',$guestCookie)->status===200);
    expect($http('/guest-event-lab/'.$b['w'].'/'.$b['e'],'GET',$guestCookie)->status===404);
    expect($http($ownerPath.'/draft','GET',$guestCookie)->status===403);
    expect($reader->read($a['w'],$a['e'],$gs['session'])['project']['title']==='Synthetic private draft');
    expect($reader->read($b['w'],$b['e'],$gs['session'])===null);
    expect($draft2->restore($a['d'],$a['w'],$a['e'],2,$r)['result']==='SAVED');
    expect($reader->read($a['w'],$a['e'],$gs['session'])['project']['title']==='Synthetic private draft');
    $history=$draft2->history($a['d'],$a['w'],$a['e']);expect($history['version']==='3'&&count($history['revisions'])===2);
    expect($publish->publish($a['d'],$a['w'],$a['e'],$r,3,3,Visibility::Private)['result']==='PUBLISHED');
    expect($reader->read($a['w'],$a['e'],$gs['session'])===null);
    expect($http($guestPath,'GET',$guestCookie)->status===404);
    $stage='moderation';
    $g=$guest->issue($a['d'],$a['w'],$a['e'],null,1800);$gs=$guest->redeem($a['w'],$a['e'],$g['token']);expect(is_array($gs));
    expect($mod->revokeFree($admin,$d,$b['w'],$b['e'],$oa['id'],'Synthetic cross scope')['result']==='NOT_FOUND');
    expect($mod->revokeFree($admin,$d,$a['w'],$a['e'],$oa['id'],'Synthetic revocation')['withdrawn']===true);
    expect($mod->revokeFree($admin,$d,$a['w'],$a['e'],$oa['id'],'Synthetic replay')['result']==='ALREADY_REVOKED');
    expect($reader->read($a['w'],$a['e'],$gs['session'])===null&&$publish->publish($a['d'],$a['w'],$a['e'],$r,3,5,Visibility::Public)['result']==='RIGHT_REQUIRED');
    $br=$draft->save($b['d'],$b['w'],$b['e'],0,$json);expect($br['result']==='SAVED');
    expect($publish->publish($b['d'],$b['w'],$b['e'],$br['revisionId'],1,1,Visibility::Public)['result']==='PUBLISHED');
    expect($mod->withdrawEvent($admin,$d,$b['w'],$b['e'],'1','Synthetic stale')['result']==='CONFLICT');
    expect($mod->withdrawEvent($admin,$d,$b['w'],$b['e'],'2','Synthetic withdraw')['result']==='SAVED');
    expect($reader->readPublicBySlug($b['slug'],'lab-event')===null);
    expect($publish->publish($b['d'],$b['w'],$b['e'],$br['revisionId'],1,3,Visibility::Public)['result']==='PUBLISHED');
    expect($mod->changeUser($admin,$d,$operator['id'],'1','suspend','Synthetic self')['result']==='DENIED');
    expect($mod->changeUser($admin,$d,$b['id'],'1','suspend','Synthetic suspend')['withdrawn']===1);
    expect($reader->readPublicBySlug($b['slug'],'lab-event')===null&&$draft2->load($b['d'],$b['w'],$b['e'])===null);
    expect($mod->changeUser($admin,$d,$b['id'],'1','reactivate','Synthetic stale')['result']==='CONFLICT');
    expect($mod->changeUser($admin,$d,$b['id'],'2','reactivate','Synthetic restore')['state']==='ACTIVE');
    expect($reader->readPublicBySlug($b['slug'],'lab-event')===null&&$draft2->load($b['d'],$b['w'],$b['e'])===null);
    expect(count($mod->users($admin,$d,null)['users'])===3&&count($mod->events($admin,$d,null)['events'])===2);
    expect(count($mod->freeRights($admin,$d,$a['w'],$a['e'],null)['rights'])===1);
    expect(count($mod->audit($admin,$d,null)['audit'])>=15);
    expect((int)$db->query('SELECT COUNT(*) FROM event_publications')->fetchColumn()===0);
    expect((int)$db->query('SELECT COUNT(*) FROM billing_free_grants')->fetchColumn()===2);
    expect((int)$db->query('SELECT COUNT(*) FROM billing_entitlements WHERE revoked_at IS NOT NULL')->fetchColumn()===1);
    $stage='last-free-slot-race';
    // Two distinct tenants, both eligible when orders are quoted; one global grant slot remains.
    $racePrice=new PriceVersion($key(),'lab-race','AR','ARS',0,0,7,$now-60,$now+3600);
    expect($prices->create($admin,$d,$racePrice,true,'Synthetic race price')['result']==='CREATED');
    expect($prices->availability($admin,$d,$racePrice->id,'1',false,true,'Synthetic activation')['result']==='SAVED');
    $last=new AdminFreeCampaign($key(),$racePrice->id,$now-30,$now+1800,1,1);
    expect($offers->createCampaign($admin,$d,$last,'Synthetic final slot')['result']==='CREATED');
    expect($offers2->availability($admin,$d,'campaign',$racePrice->id,$last->id,'1',false,true,'Synthetic activation')['result']==='SAVED');
    $contestants=[];
    foreach([$a,$b] as $x){
        $x['bearer']=Credentials::issueToken();$x['d']=Credentials::tokenDigest($x['bearer']);$x['e']=$key();
        writeRow($db,'INSERT INTO sessions(token_digest,user_id,created_at,expires_at) VALUES(?,?,UTC_TIMESTAMP(6),UTC_TIMESTAMP(6)+INTERVAL 1 HOUR)',[$x['d'],hex2bin($x['id'])]);
        writeRow($db,"INSERT INTO events(id,workspace_id,owner_user_id,slug,title,lifecycle,visibility,created_at) VALUES(?,?,?,'lab-race','Synthetic race','DRAFT','PRIVATE',UTC_TIMESTAMP(6))",[hex2bin($x['e']),hex2bin($x['w']),hex2bin($x['id'])]);
        $order=$create($x,$racePrice->id);expect($order['result']==='CREATED');
        $contestants[]=$race($x,'grant')+['order'=>$order['id']];
    }
    expect(raceGuest($db,$argv[2],$argv[3],$contestants[0],$contestants[1])===['FREE_GRANTED','LIMIT']);
    expect($offers2->list($admin,$d,$racePrice->id)['campaigns'][0]['used']===1);
    $q=$db->prepare('SELECT COUNT(*) FROM billing_free_grants WHERE policy_id=?');expect($q->execute([hex2bin($last->id)])&&(int)$q->fetchColumn()===1);
    expect((int)$db->query('SELECT COUNT(*) FROM billing_entitlements')->fetchColumn()===3);
    // Leave exactly one public synthetic event for the independent read-only account exercise.
    $stage='reader-fixture';
    foreach([$db,$second] as $conn)expect($conn->exec('SET timestamp=0')!==false);
    $q=$db->prepare('SELECT LOWER(HEX(event_id)) FROM billing_free_grants WHERE policy_id=?');
    expect($q->execute([hex2bin($last->id)]));$winnerId=$q->fetchColumn();
    expect(is_string($winnerId)&&in_array($winnerId,array_column($contestants,'e'),true));
    foreach($contestants as $candidate){
        $digest=Credentials::tokenDigest($candidate['token']);
        $saved=$draft->save($digest,$candidate['w'],$candidate['e'],0,$candidate['e']===$winnerId?$json:$json2);
        expect($saved['result']==='SAVED');
        if($candidate['e']===$winnerId)expect($publish->publish($digest,$candidate['w'],$candidate['e'],$saved['revisionId'],1,1,Visibility::Public,true)['result']==='PUBLISHED');
    }
    expect((int)$db->query('SELECT COUNT(*) FROM event_publications')->fetchColumn()===1);
    $ok=true;
} catch(Throwable) {fwrite(STDERR,"Publication/admin DB lab not confirmed at ".$stage."; assertion ".($n+1)."; discard isolated schema; no provider call or deploy\n");}
finally {
    foreach([$second,$db] as $connection)if($connection instanceof PDO&&$connection->inTransaction()){try{if(!$connection->rollBack())$ok=false;}catch(Throwable){$ok=false;}}
    if($held&&$db instanceof PDO){try{$stmt=$db->prepare('SELECT RELEASE_LOCK(?)');if(!$stmt->execute([$lock])||(int)$stmt->fetchColumn()!==1)$ok=false;}catch(Throwable){$ok=false;}}
    if($quotaDir!==null&&is_dir($quotaDir)){
        foreach(['quota.json','quota.lock'] as $name)if(is_file($quotaDir.'/'.$name)&&!unlink($quotaDir.'/'.$name))$ok=false;
        if(!rmdir($quotaDir))$ok=false;
    }
}
if(!$ok)exit(1);
echo "PUBLICATION_ADMIN_DB_LAB_OK; $n assertions; actual Studio factory, no provider call or production approval\n";
