<?php
declare(strict_types=1);
// Loopback-only synthetic fixture. Never install this under a public document root.
use Celebritte\Event\{OrganizerAccess,OrganizerBackend,OrganizerContentBackend,OrganizerDashboard,PdoOrganizerContentWriter,OwnerEventBackend,OwnerEvents};
use Celebritte\Http\{OrganizerEmitter,OrganizerResponse,OrganizerRouter};
use Celebritte\Security\{OrganizerThrottle,RateLimitStore,SessionTransport};
$root=getenv('CELEBRITTE_ORGANIZER_LAB');
if (PHP_SAPI!=='cli-server' || $root===false || realpath($root)!==$root || !is_dir($root) || (fileperms($root)&0777)!==0700
    || ($_SERVER['REMOTE_ADDR']??'')!=='127.0.0.1' || ($_SERVER['DOCUMENT_ROOT']??'')!==$root.'/web') exit(1);
$host='127.0.0.1:'.($_SERVER['SERVER_PORT']??'');
if (($_SERVER['HTTP_HOST']??'')!==$host) { http_response_code(403); exit; }
foreach (['Identity/Credentials','Security/AuthThrottle','Security/SessionTransport','Security/OrganizerThrottle','Event/OrganizerAccess','Event/RsvpSummary','Event/OrganizerRsvpCsv','Event/GoalProgress','Event/OrganizerMoneyGoals','Event/OwnerEvents','Event/EventSchedule','Event/RememberPlanner','Event/EventTiming','Event/RememberRule','Event/PdoRememberConsent','Sharing/OrganizerCalendar','Event/Wishlist','Event/OrganizerWishlistCsv','Event/GuestInbox','Event/OrganizerSettings','Event/OrganizerDashboard','Event/PdoOrganizerContentWriter','Event/OrganizerBackend','Http/OrganizerRouter'] as $file) require_once __DIR__.'/../../src/'.$file.'.php';

final class LabQuota implements RateLimitStore
{
    public function consume(array $rules): bool { return count($rules)===3; }
}
// Deliberately synthetic sequential file-backed data, not a replacement for MariaDB.
final class LabOrganizer implements OrganizerBackend, OrganizerContentBackend, OwnerEventBackend
{
    public function __construct(private readonly string $root) {}
    private function scope(string $digest,string $workspaceId,string $eventId): bool
    {
        return hash_equals(file_get_contents($this->root.'/session.digest'),bin2hex($digest)) && $workspaceId===str_repeat('b',32) && $eventId===str_repeat('c',32);
    }
    private function ownsWorkspace(string $digest,string $workspace): bool
    { return hash_equals(file_get_contents($this->root.'/session.digest'),bin2hex($digest)) && $workspace===str_repeat('b',32); }
    private function events(): array
    { $path=$this->root.'/events.json'; return is_file($path)?json_decode(file_get_contents($path),true,8,JSON_THROW_ON_ERROR):[]; }
    private function saveEvents(array $rows): void
    { $json=json_encode($rows,JSON_THROW_ON_ERROR);if (file_put_contents($this->root.'/events.json',$json,LOCK_EX)!==strlen($json)) throw new RuntimeException('Fixture write failed'); }
    public function listEvents(string $digest,string $workspace): ?array
    { return $this->ownsWorkspace($digest,$workspace)?$this->events():null; }
    public function createEvent(string $digest,string $workspace,string $slug,string $title): array
    {
        if (!$this->ownsWorkspace($digest,$workspace)) return ['result'=>'DENIED'];
        OwnerEvents::values(['slug'=>$slug,'title'=>$title]);$rows=$this->events();
        foreach ($rows as $row) if ($row['slug']===$slug) return ['result'=>'CONFLICT'];
        $id=bin2hex(random_bytes(16));$rows[]=['id'=>$id,'slug'=>$slug,'title'=>$title,'version'=>'1','lifecycle'=>'DRAFT','visibility'=>'PRIVATE'];$this->saveEvents($rows);
        return ['result'=>'CREATED','id'=>$id,'version'=>'1'];
    }
    public function editDraft(string $digest,string $workspace,string $event,string $op,int $version,array $fields): string
    {
        if (!$this->ownsWorkspace($digest,$workspace)) return 'DENIED';
        $rows=$this->events();foreach ($rows as &$row) {
            if ($row['id']!==$event) continue;
            if ($row['lifecycle']!==($op==='restore'?'ARCHIVED':'DRAFT') || $row['visibility']!=='PRIVATE') return 'DENIED';
            if ((int)$row['version']!==$version) return 'CONFLICT';
            if ($op==='update') {OwnerEvents::values($fields);foreach ($rows as $other) if ($other['id']!==$event && $other['slug']===$fields['slug']) return 'CONFLICT';$row=array_replace($row,$fields);}
            else $row['lifecycle']=$op==='restore'?'DRAFT':'ARCHIVED';
            $row['version']=(string)($version+1);unset($row);$this->saveEvents($rows);return match($op){'archive'=>'ARCHIVED','restore'=>'RESTORED','update'=>'UPDATED'};
        }
        unset($row);return 'DENIED';
    }
    public function dashboard(string $digest,string $workspaceId,string $eventId): ?array
    {
        if (!$this->scope($digest,$workspaceId,$eventId)) return null;
        $a=str_repeat('a',32); $scope=['workspaceId'=>$workspaceId,'eventId'=>$eventId];
        $rows=json_decode(file_get_contents($this->root.'/state.json'),true,8,JSON_THROW_ON_ERROR);
        $settings=$this->settings();
        $snapshot=$scope+['guestTarget'=>$settings['guestTarget'],'settings'=>$settings,'invitations'=>array_map(static fn($row)=>$scope+$row,$rows)];
        $snapshot['moneyGoals']=$this->moneyGoals();
        $snapshot['eventTiming']=$this->eventTiming();
        $snapshot['eventTitle']='Evento sintético';
        $snapshot['rememberConsent']=$this->rememberConsent();
        $snapshot['rememberRules']=array_values(array_filter($this->rememberRules(),static fn($row)=>$row['fields']!==null));
        foreach ($this->content() as $kind=>$rows) $snapshot[$kind]=array_map(static fn($item)=>$scope+$item,$rows);
        return OrganizerDashboard::build(new OrganizerAccess($a,$workspaceId,$a,$workspaceId,$eventId,true,true,true,true,'DRAFT'),$workspaceId,$eventId,$snapshot);
    }
    public function rsvp(string $digest,string $workspaceId,string $eventId,string $invitationId,int $version,string $status,int $confirmed): string
    {
        if (!$this->scope($digest,$workspaceId,$eventId)) return 'DENIED';
        $path=$this->root.'/state.json'; $rows=json_decode(file_get_contents($path),true,8,JSON_THROW_ON_ERROR); $index=null;
        foreach ($rows as $i=>$row) if ($row['id']===$invitationId) { $index=$i; break; }
        if ($index===null) return 'DENIED';
        $row=$rows[$index];
        if ($row['version']!==$version) return 'CONFLICT';
        if ($confirmed>$row['capacity']) return 'INVALID_CAPACITY';
        if ($row['status']===$status && $row['confirmed']===$confirmed) return 'UNCHANGED';
        $row['status']=$status; $row['confirmed']=$confirmed; ++$row['version']; $rows[$index]=$row;
        $json=json_encode($rows,JSON_THROW_ON_ERROR);
        if (file_put_contents($path,$json,LOCK_EX)!==strlen($json)) throw new RuntimeException('Fixture write failed');
        return 'UPDATED';
    }
    private function rememberConsent():array
    {
        $path=$this->root.'/remember-consent.json';
        return is_file($path)?json_decode(file_get_contents($path),true,8,JSON_THROW_ON_ERROR):['version'=>'0','enabled'=>false];
    }
    private function rememberRules():array
    {
        $path=$this->root.'/remember-rules.json';
        return is_file($path)?json_decode(file_get_contents($path),true,8,JSON_THROW_ON_ERROR):[];
    }
    private function eventTiming():array
    {
        $path=$this->root.'/event-timing.json';
        return is_file($path)?json_decode(file_get_contents($path),true,8,JSON_THROW_ON_ERROR):['version'=>'0','fields'=>null];
    }
    private function moneyGoals(): array
    {
        $path=$this->root.'/money-goals.json';
        return is_file($path)?json_decode(file_get_contents($path),true,8,JSON_THROW_ON_ERROR):['version'=>'0','fields'=>null];
    }
    private function settings(): array
    {
        $path=$this->root.'/settings.json';
        return is_file($path)?json_decode(file_get_contents($path),true,8,JSON_THROW_ON_ERROR):['guestTarget'=>null,'shareWishes'=>false,'version'=>0];
    }
    private function content(): array
    {
        return json_decode(file_get_contents($this->root.'/content.json'),true,16,JSON_THROW_ON_ERROR);
    }
    public function editContent(string $digest,string $workspaceId,string $eventId,string $id,string $kind,string $operation,int $version,array $fields): string
    {
        if (!$this->scope($digest,$workspaceId,$eventId)) return 'DENIED';
        PdoOrganizerContentWriter::values($kind,$id,$operation,$fields);
        if ($kind==='remember-email') {
            if ($id!==$eventId) return 'DENIED';
            $current=$this->rememberConsent();
            if ((int)$current['version']!==$version) return 'CONFLICT';
            $json=json_encode(['enabled'=>$fields['enabled'],'version'=>(string)($version+1)],JSON_THROW_ON_ERROR);
            if (file_put_contents($this->root.'/remember-consent.json',$json,LOCK_EX)!==strlen($json)) throw new RuntimeException('Fixture write failed');
            return $operation==='create'?'CREATED':'UPDATED';
        }
        if ($kind==='remember-rule') {
            $rows=$this->rememberRules();$index=null;
            foreach ($rows as $i=>$row) if ($row['id']===$id) {$index=$i;break;}
            if ($operation==='create') {
                if ($index!==null) return 'CONFLICT';
                if (count($rows)>=100) return 'LIMIT';
                $index=count($rows);
            } else {
                if ($index===null||$rows[$index]['fields']===null) return 'DENIED';
                if ((int)$rows[$index]['version']!==$version) return 'CONFLICT';
                if ($version>=1000||($operation==='update'&&$version>=999)) return 'LIMIT';
            }
            if ($operation!=='delete'&&$fields['mode']==='relative') {
                $anchor=null;
                if ($fields['anchorId']==='event') {
                    $timing=$this->eventTiming()['fields'];
                    if (($timing['zone']??null)===$fields['zone']) $anchor=$timing['start'];
                } else foreach ($this->content()['schedule'] as $item) if ($item['id']===$fields['anchorId']) $anchor=$item['start'];
                if ($anchor===null) return 'CONFLICT';
                try {\Celebritte\Event\RememberRule::occurrences($fields,$anchor);}catch(InvalidArgumentException){return 'CONFLICT';}
            }
            $rows[$index]=['id'=>$id,'version'=>(string)($version+1),'fields'=>$operation==='delete'?null:\Celebritte\Event\RememberRule::values($fields)];
            $json=json_encode($rows,JSON_THROW_ON_ERROR);
            if (file_put_contents($this->root.'/remember-rules.json',$json,LOCK_EX)!==strlen($json)) throw new RuntimeException('Fixture write failed');
            return match($operation){'create'=>'CREATED','update'=>'UPDATED','delete'=>'DELETED'};
        }
        if ($kind==='event-timing') {
            if ($id!==$eventId) return 'DENIED';
            $current=$this->eventTiming();
            if ((int)$current['version']!==$version) return 'CONFLICT';
            if ($version>=10000||($version===9999&&$fields['start']!=='')) return 'LIMIT';
            $next=\Celebritte\Event\EventTiming::projection($fields,$version+1);
            $json=json_encode($next,JSON_THROW_ON_ERROR);
            if (file_put_contents($this->root.'/event-timing.json',$json,LOCK_EX)!==strlen($json)) throw new RuntimeException('Fixture write failed');
            return $operation==='create'?'CREATED':'UPDATED';
        }
        if ($kind==='money-goals') {
            if ($id!==$eventId) return 'DENIED';
            $current=$this->moneyGoals();
            if ((int)$current['version']!==$version || ($current['fields']!==null && $current['fields']['currency']!==$fields['currency'])) return 'CONFLICT';
            if ($version>=10000) return 'LIMIT';
            $json=json_encode(['fields'=>$fields,'version'=>(string)($version+1)],JSON_THROW_ON_ERROR);
            if (file_put_contents($this->root.'/money-goals.json',$json,LOCK_EX)!==strlen($json)) throw new RuntimeException('Fixture write failed');
            return $operation==='create'?'CREATED':'UPDATED';
        }
        if ($kind==='settings') {
            if ($id!==$eventId) return 'DENIED';
            $current=$this->settings();
            if ($current['version']!==$version) return 'CONFLICT';
            $json=json_encode($fields+['version'=>$version+1],JSON_THROW_ON_ERROR);
            if (file_put_contents($this->root.'/settings.json',$json,LOCK_EX)!==strlen($json)) throw new RuntimeException('Fixture write failed');
            return $operation==='create'?'CREATED':'UPDATED';
        }
        $data=$kind==='invitation'?['invitation'=>json_decode(file_get_contents($this->root.'/state.json'),true,8,JSON_THROW_ON_ERROR)]:$this->content(); $index=null;
        foreach ($data[$kind] as $i=>$row) if ($row['id']===$id) { $index=$i; break; }
        if ($operation==='create') {
            if ($index!==null) return 'CONFLICT';
            $data[$kind][]=['id'=>$id,'version'=>1]+$fields+($kind==='invitation'?['confirmed'=>0,'status'=>'pending']:[]);
            $result='CREATED';
        } else {
            if ($index===null) return 'DENIED';
            if ($data[$kind][$index]['version']!==$version) return 'CONFLICT';
            if ($kind==='invitation' && $operation==='delete' && $data[$kind][$index]['status']!=='pending') return 'CONFLICT';
            if ($kind==='invitation' && $operation==='update' && $fields['capacity']<$data[$kind][$index]['confirmed']) return 'LIMIT';
            if ($operation==='delete') { array_splice($data[$kind],$index,1); $result='DELETED'; }
            else { $data[$kind][$index]=array_replace($data[$kind][$index],$fields,['version'=>$version+1]); $result='UPDATED'; }
        }
        $json=json_encode($kind==='invitation'?$data[$kind]:$data,JSON_THROW_ON_ERROR);
        if (file_put_contents($this->root.($kind==='invitation'?'/state.json':'/content.json'),$json,LOCK_EX)!==strlen($json)) throw new RuntimeException('Fixture write failed');
        return $result;
    }
}
$path=$_SERVER['REQUEST_URI']??'';
if (preg_match('~\A/owner-events-lab/[0-9a-f]{32}\z~D',$path) && ($_SERVER['REQUEST_METHOD']??'')==='GET') {
    header('Content-Type: text/html; charset=UTF-8'); header('Cache-Control: no-store'); header('X-Robots-Tag: noindex, nofollow'); header('Referrer-Policy: no-referrer');
    $html=file_get_contents(__DIR__.'/../../studio/owner-events.html');
    echo str_replace('data-lab-path=""','data-lab-path="'.htmlspecialchars($path,ENT_QUOTES,'UTF-8').'"',$html); exit;
}
if (preg_match('~\A/organizer-lab/[0-9a-f]{32}/[0-9a-f]{32}\z~D',$path) && ($_SERVER['REQUEST_METHOD']??'')==='GET') {
    header('Content-Type: text/html; charset=UTF-8'); header('Cache-Control: no-store'); header('X-Robots-Tag: noindex, nofollow'); header('Referrer-Policy: no-referrer');
    $html=file_get_contents(__DIR__.'/../../studio/organizer.html');
    echo str_replace('data-lab-path=""','data-lab-path="'.htmlspecialchars($path,ENT_QUOTES,'UTF-8').'"',$html); exit;
}
try {
    $backend=new LabOrganizer($root);
    $router=new OrganizerRouter($backend,new SessionTransport(hex2bin(trim(file_get_contents($root.'/csrf.hex')))),new OrganizerThrottle(new LabQuota(),hex2bin(trim(file_get_contents($root.'/quota.hex')))),$backend,true);
    // Translate only the exact loopback fixture origin/host; no TLS or production proxy claims.
    $server=$_SERVER; $server['HTTPS']='on'; $server['HTTP_HOST']='celebritte.com';
    if (($server['HTTP_ORIGIN']??null)==='http://'.$host) $server['HTTP_ORIGIN']='https://celebritte.com';
    $input=fopen('php://input','rb');
    try { $response=$router->route($server,$input,time()); } finally { fclose($input); }
} catch (Throwable) { $response=OrganizerResponse::error(503); }
OrganizerEmitter::emit($response);
