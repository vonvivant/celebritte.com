<?php
declare(strict_types=1);
namespace Celebritte\Http;

use Celebritte\Event\{OrganizerBackend,OrganizerContentBackend,PdoOrganizerContentWriter,OwnerEventBackend,OwnerEvents,OrganizerRsvpCsv,OrganizerWishlistCsv,RememberPlanner,EventTiming,RememberRule};
use Celebritte\Identity\Credentials;
use Celebritte\Sharing\OrganizerCalendar;
use Celebritte\Security\{OrganizerThrottle,SessionTransport};

/** Private response descriptor. Never log its body or serialize this object. */
final readonly class OrganizerResponse
{
    private function __construct(public int $status,#[\SensitiveParameter] private string $payload,private string $allow='',private string $attachment='') {}
    public static function error(int $status,string $allow=''): self { return new self($status,'',$allow); }
    public static function json(#[\SensitiveParameter] array $data): self
    {
        $body=json_encode($data,JSON_THROW_ON_ERROR|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT);
        if (strlen($body)>33554432) throw new \RuntimeException('Dashboard response exceeds budget');
        return new self(200,$body);
    }
    public static function calendar(#[\SensitiveParameter] string $body): self
    {
        if ($body==='' || strlen($body)>OrganizerCalendar::MAX_BYTES) throw new \RuntimeException('Calendar response exceeds budget');
        return new self(200,$body,'','calendar');
    }
    public static function eventCalendar(#[\SensitiveParameter] string $body):self
    {
        if ($body===''||strlen($body)>OrganizerCalendar::MAX_BYTES) throw new \RuntimeException('Calendar response exceeds budget');
        return new self(200,$body,'','event-calendar');
    }
    public static function rsvpCsv(#[\SensitiveParameter] string $body): self
    {
        if ($body==='' || strlen($body)>OrganizerRsvpCsv::MAX_BYTES) throw new \RuntimeException('RSVP export response exceeds budget');
        return new self(200,$body,'','rsvp');
    }
    public static function wishlistCsv(#[\SensitiveParameter] string $body): self
    {
        if ($body==='' || strlen($body)>OrganizerWishlistCsv::MAX_BYTES) throw new \RuntimeException('Wishlist export response exceeds budget');
        return new self(200,$body,'','wishlist');
    }
    public function body(): string { return $this->payload; }
    public function headers(): array
    {
        $headers=[['Cache-Control','no-store'],['X-Robots-Tag','noindex, nofollow'],['Referrer-Policy','no-referrer'],['X-Content-Type-Options','nosniff'],['Content-Security-Policy',"default-src 'none'; frame-ancestors 'none'; base-uri 'none'"],['Content-Type',match($this->attachment){'calendar','event-calendar'=>'text/calendar; charset=UTF-8','rsvp','wishlist'=>'text/csv; charset=UTF-8',default=>'application/json; charset=UTF-8'}],['Content-Length',(string)strlen($this->payload)]];
        if ($this->attachment==='calendar') $headers[]=['Content-Disposition','attachment; filename="celebritte-cronograma.ics"'];
        if ($this->attachment==='event-calendar') $headers[]=['Content-Disposition','attachment; filename="celebritte-evento.ics"'];
        if ($this->attachment==='rsvp') $headers[]=['Content-Disposition','attachment; filename="celebritte-rsvp.csv"'];
        if ($this->attachment==='wishlist') $headers[]=['Content-Disposition','attachment; filename="celebritte-wishlist.csv"'];
        if ($this->status===405) $headers[]=['Allow',$this->allow];
        return $headers;
    }
    public function __debugInfo(): array { return ['status'=>$this->status,'response'=>'[redacted]']; }
    public function __serialize(): array { throw new \LogicException('Response cannot be serialized'); }
}

/** Fixed public rejection; storage failures are never reported as malformed requests. */
final class OrganizerBadRequest extends \RuntimeException {}

/** Direct HTTPS owner-only laboratory router. Public index remains locked. */
final class OrganizerRouter
{
    private const ACTION='organizer_rsvp_update';
    private const CONTENT_ACTION='organizer_content_update';
    private const REMEMBER_ACTION='organizer_remember_preview';
    private const EVENT_ACTION='owner_event_mutation';
    public function __construct(private readonly OrganizerBackend $backend,private readonly SessionTransport $transport,private readonly OrganizerThrottle $throttle,private readonly ?OwnerEventBackend $events=null,private readonly bool $rememberPreview=false) {}

    /** Server context and blocking input stream must be provided by trusted deployment code. */
    public function route(#[\SensitiveParameter] array $server,#[\SensitiveParameter] mixed $input,int $now): OrganizerResponse
    {
        try {
            if (($server['HTTPS']??null)!=='on' || ($server['HTTP_HOST']??null)!=='celebritte.com') return OrganizerResponse::error(403);
            foreach ($server as $name=>$value) {
                if (is_string($name) && (str_starts_with($name,'HTTP_X_FORWARDED_') || in_array($name,['HTTP_FORWARDED','HTTP_X_REAL_IP','HTTP_X_HTTP_METHOD_OVERRIDE','HTTP_X_METHOD_OVERRIDE','HTTP_TRANSFER_ENCODING','HTTP_CONTENT_ENCODING','CONTENT_ENCODING'],true))) return OrganizerResponse::error(400);
            }
            $uri=$server['REQUEST_URI']??null;
            if (!is_string($uri)) return OrganizerResponse::error(404);
            $ownerRoute=preg_match('~\A/owner-events/([0-9a-f]{32})(?:/([0-9a-f]{32}))?\z~D',$uri,$path)===1;
            $calendarRoute=false; $eventCalendarRoute=false; $rsvpExportRoute=false; $wishlistExportRoute=false; $rememberRoute=false;
            if ($ownerRoute) {
                if ($this->events===null) return OrganizerResponse::error(404);
                $method=$server['REQUEST_METHOD']??null;
                if (!in_array($method,isset($path[2])?['POST']:['GET','POST'],true)) return OrganizerResponse::error(405,isset($path[2])?'POST':'GET, POST');
                $mutation=$method==='POST'; $content=false;
            } else {
                $rememberRoute=preg_match('~\\A/organizer/([0-9a-f]{32})/([0-9a-f]{32})/remember-preview\\z~D',$uri,$path)===1;
                if ($rememberRoute && !$this->rememberPreview) return OrganizerResponse::error(404);
                if (!$rememberRoute) $eventCalendarRoute=preg_match('~\A/organizer/([0-9a-f]{32})/([0-9a-f]{32})/event-calendar\.ics\z~D',$uri,$path)===1;
                if (!$rememberRoute && !$eventCalendarRoute) $calendarRoute=preg_match('~\A/organizer/([0-9a-f]{32})/([0-9a-f]{32})/calendar\.ics\z~D',$uri,$path)===1;
                if (!$rememberRoute && !$eventCalendarRoute && !$calendarRoute) $rsvpExportRoute=preg_match('~\A/organizer/([0-9a-f]{32})/([0-9a-f]{32})/rsvp\.csv\z~D',$uri,$path)===1;
                if (!$rememberRoute && !$eventCalendarRoute && !$calendarRoute && !$rsvpExportRoute) $wishlistExportRoute=preg_match('~\A/organizer/([0-9a-f]{32})/([0-9a-f]{32})/wishlist\.csv\z~D',$uri,$path)===1;
                if (!$rememberRoute && !$eventCalendarRoute && !$calendarRoute && !$rsvpExportRoute && !$wishlistExportRoute && !preg_match('~\A/organizer/([0-9a-f]{32})/([0-9a-f]{32})(?:/(rsvp|schedule|wishlist|inbox|invitation|settings|notifications|money-goals|event-timing|remember-rule|remember-email)/([0-9a-f]{32}))?\z~D',$uri,$path)) return OrganizerResponse::error(404);
                if (in_array($path[3]??null,['settings','notifications','money-goals','event-timing','remember-email'],true) && $path[4]!==$path[2]) return OrganizerResponse::error(404);
                $mutation=$rememberRoute||isset($path[4]); $content=$mutation && !$rememberRoute && $path[3]!=='rsvp'; $method=$mutation?'POST':'GET';
                if (($server['REQUEST_METHOD']??null)!==$method) return OrganizerResponse::error(405,$method);
            }
            $peer=$server['REMOTE_ADDR']??null;
            if (!is_string($peer) || @inet_pton($peer)===false) return OrganizerResponse::error(400);
            $cookie=self::header($server,'HTTP_COOKIE',8192)??'';
            $origin=self::header($server,'HTTP_ORIGIN',256); $site=self::header($server,'HTTP_SEC_FETCH_SITE',32);
            if (($origin!==null && $origin!=='https://celebritte.com') || ($site!==null && !in_array($site,['same-origin','none'],true))) return OrganizerResponse::error(403);
            $token=SessionTransport::readCookie($cookie,SessionTransport::SESSION);
            if ($token===null) return OrganizerResponse::error(403);
            $digest=Credentials::tokenDigest($token);
            if (!is_resource($input) || get_resource_type($input)!=='stream' || $now<1) return OrganizerResponse::error(503);
            if ($mutation) {
                if (($server['CONTENT_TYPE']??null)!=='application/x-www-form-urlencoded') return OrganizerResponse::error(415);
                $length=$server['CONTENT_LENGTH']??null;
                if ($length===null) return OrganizerResponse::error(411);
                if (!is_string($length) || !preg_match('/\A(?:0|[1-9][0-9]{0,9})\z/D',$length)) return OrganizerResponse::error(400);
                $max=$ownerRoute?4096:($content?20000:2048);
                if ((int)$length>$max) return OrganizerResponse::error(413);
                $body=@stream_get_contents($input,$max+1);
                if ($body===false) return OrganizerResponse::error(503);
                if (strlen($body)>$max) return OrganizerResponse::error(413);
                if ((int)$length!==strlen($body)) return OrganizerResponse::error(400);
                if ($rememberRoute) return $this->previewRemember($path,$body,$origin,$site,$token,$digest,$peer,$now);
                if ($ownerRoute) return $this->ownerMutation($path,$body,$origin,$site,$token,$digest,$peer,$now);
                if ($content) {
                    if (!$this->backend instanceof OrganizerContentBackend) return OrganizerResponse::error(503);
                    [$fields,$operation,$version,$csrf]=self::contentFields($path[3],$body);
                    if (!$this->transport->permits('POST',$origin,$site,SessionTransport::SESSION,$token,self::CONTENT_ACTION,$csrf,$now)) return OrganizerResponse::error(403);
                    try { PdoOrganizerContentWriter::values($path[3],$path[4],$operation,$fields); }
                    catch (\InvalidArgumentException) { return OrganizerResponse::error(400); }
                    if (!$this->throttle->allow('POST',$peer,$digest)) return OrganizerResponse::error(429);
                    return match($this->backend->editContent($digest,$path[1],$path[2],$path[4],$path[3],$operation,$version,$fields)) {
                        'CREATED'=>OrganizerResponse::json(['result'=>'CREATED']),
                        'UPDATED'=>OrganizerResponse::json(['result'=>'UPDATED']),
                        'DELETED'=>OrganizerResponse::json(['result'=>'DELETED']),
                        'DENIED'=>OrganizerResponse::error(404), 'CONFLICT','LIMIT'=>OrganizerResponse::error(409),default=>OrganizerResponse::error(503),
                    };
                }
                $fields=self::fields($body);
                if (!$this->transport->permits('POST',$origin,$site,SessionTransport::SESSION,$token,self::ACTION,$fields['csrf'],$now)) return OrganizerResponse::error(403);
                if (!preg_match('/\A[1-9][0-9]{0,17}\z/D',$fields['version']) || (int)$fields['version']>=999999999999999999 || !preg_match('/\A(?:0|[1-9][0-9]{0,6})\z/D',$fields['confirmed'])
                    || !in_array($fields['status'],['pending','confirmed','declined'],true)) return OrganizerResponse::error(400);
                $confirmed=(int)$fields['confirmed'];
                if ($confirmed>1000000 || ($fields['status']==='confirmed'?$confirmed<1:$confirmed!==0)) return OrganizerResponse::error(400);
                if (!$this->throttle->allow('POST',$peer,$digest)) return OrganizerResponse::error(429);
                $result=$this->backend->rsvp($digest,$path[1],$path[2],$path[4],(int)$fields['version'],$fields['status'],$confirmed);
                return match($result) {
                    'UPDATED','UNCHANGED'=>OrganizerResponse::json(['result'=>$result]),
                    'DENIED'=>OrganizerResponse::error(404), 'CONFLICT'=>OrganizerResponse::error(409),
                    'INVALID_CAPACITY'=>OrganizerResponse::error(400),default=>OrganizerResponse::error(503),
                };
            }
            $byte=@fread($input,1);
            if ($byte===false || ($byte==='' && !feof($input))) return OrganizerResponse::error(503);
            if ($byte!=='' || !in_array($server['CONTENT_LENGTH']??'0',['','0'],true)) return OrganizerResponse::error(400);
            if (!$this->throttle->allow('GET',$peer,$digest)) return OrganizerResponse::error(429);
            if ($ownerRoute) {
                $events=$this->events->listEvents($digest,$path[1]);
                if ($events===null) return OrganizerResponse::error(404);
                return OrganizerResponse::json(['events'=>$events,'eventCsrf'=>$this->transport->csrf(SessionTransport::SESSION,$token,self::EVENT_ACTION,$now)]);
            }
            $dashboard=$this->backend->dashboard($digest,$path[1],$path[2]);
            if ($dashboard===null) return OrganizerResponse::error(404);
            if ($rsvpExportRoute) {
                $rows=$dashboard['invitations']??null;
                if (!is_array($rows)) return OrganizerResponse::error(503);
                return OrganizerResponse::rsvpCsv(OrganizerRsvpCsv::render($rows));
            }
            if ($wishlistExportRoute) {
                $rows=$dashboard['wishlist']??null;
                if (!is_array($rows)) return OrganizerResponse::error(503);
                return OrganizerResponse::wishlistCsv(OrganizerWishlistCsv::render($rows));
            }
            if ($eventCalendarRoute) {
                if (!isset($dashboard['eventTiming'])) return OrganizerResponse::error(404);
                $timing=EventTiming::normalize($dashboard['eventTiming']);
                if ($timing['fields']===null) return OrganizerResponse::error(404);
                if (!is_string($dashboard['eventTitle']??null)) return OrganizerResponse::error(503);
                return OrganizerResponse::eventCalendar(OrganizerCalendar::renderEvent($path[1],$path[2],$dashboard['eventTitle'],$timing,$now));
            }
            if ($calendarRoute) {
                $rows=$dashboard['schedule']['items']??null;
                if (!is_array($rows)) return OrganizerResponse::error(503);
                if ($rows===[]) return OrganizerResponse::error(404);
                return OrganizerResponse::calendar(OrganizerCalendar::render($path[1],$path[2],$rows,$now));
            }
            $response=['dashboard'=>$dashboard,'csrf'=>$this->transport->csrf(SessionTransport::SESSION,$token,self::ACTION,$now)];
            if ($this->backend instanceof OrganizerContentBackend) $response['contentCsrf']=$this->transport->csrf(SessionTransport::SESSION,$token,self::CONTENT_ACTION,$now);
            if ($this->rememberPreview) $response['rememberCsrf']=$this->transport->csrf(SessionTransport::SESSION,$token,self::REMEMBER_ACTION,$now);
            return OrganizerResponse::json($response);
        } catch (OrganizerBadRequest) { return OrganizerResponse::error(400); }
        catch (\Throwable) { return OrganizerResponse::error(503); }
    }
    /** Read-only preview: a relative anchor must belong to the freshly authorized event snapshot. */
    private function previewRemember(array $path,#[\SensitiveParameter] string $body,?string $origin,?string $site,#[\SensitiveParameter] string $token,#[\SensitiveParameter] string $digest,string $peer,int $now): OrganizerResponse
    {
        $base=['csrf'=>85,'mode'=>8,'zone'=>80,'fold'=>7,'quietStart'=>5,'quietEnd'=>5];
        $absolute=['local'=>19,'frequency'=>7,'interval'=>3,'count'=>3];
        $relative=['anchorId'=>32,'offset'=>5,'unit'=>5];
        $f=self::fields($body,$base+$absolute+$relative,false);
        $mode=$f['mode']??null;
        $expected=$base+match($mode){'absolute'=>$absolute,'relative'=>$relative,default=>throw new OrganizerBadRequest('Invalid preview mode')};
        if (count($f)!==count($expected)||array_diff_key($expected,$f)) return OrganizerResponse::error(400);
        if (!$this->transport->permits('POST',$origin,$site,SessionTransport::SESSION,$token,self::REMEMBER_ACTION,$f['csrf'],$now)) return OrganizerResponse::error(403);
        if (!$this->throttle->allow('POST',$peer,$digest)) return OrganizerResponse::error(429);
        $dashboard=$this->backend->dashboard($digest,$path[1],$path[2]);
        if ($dashboard===null) return OrganizerResponse::error(404);
        $quiet=$f['quietStart']===''&&$f['quietEnd']===''?null:['start'=>$f['quietStart'],'end'=>$f['quietEnd']];
        try {
            if ($mode==='absolute') {
                foreach (['interval','count'] as $key) if (!preg_match('/\A[1-9][0-9]{0,2}\z/D',$f[$key])) return OrganizerResponse::error(400);
                $rows=RememberPlanner::recurring($f['local'],$f['zone'],$f['frequency'],(int)$f['interval'],(int)$f['count'],$f['fold'],$quiet);
            } else {
                if (($f['anchorId']!=='event'&&!preg_match('/\A[0-9a-f]{32}\z/D',$f['anchorId']))||!preg_match('/\A(?:0|-?[1-9][0-9]{0,3})\z/D',$f['offset'])) return OrganizerResponse::error(400);
                $anchor=null;
                if ($f['anchorId']==='event') {
                    if (!isset($dashboard['eventTiming'])) return OrganizerResponse::error(404);
                    $timing=EventTiming::normalize($dashboard['eventTiming']);
                    $anchor=$timing['fields']['start']??null;
                    if ($anchor!==null&&$f['zone']!==$timing['fields']['zone']) return OrganizerResponse::error(400);
                } else {
                    $items=$dashboard['schedule']['items']??null;
                    if (!is_array($items)) return OrganizerResponse::error(503);
                    foreach ($items as $item) if (($item['id']??null)===$f['anchorId']) {if ($anchor!==null||!is_string($item['start']??null)) return OrganizerResponse::error(503);$anchor=$item['start'];}
                }
                if ($anchor===null) return OrganizerResponse::error(404);
                $rows=[RememberPlanner::relative($anchor,$f['zone'],(int)$f['offset'],$f['unit'],$f['fold'],$quiet)];
            }
        } catch (\InvalidArgumentException) {return OrganizerResponse::error(400);}
        return OrganizerResponse::json(['previewOnly'=>true,'zone'=>$f['zone'],'occurrences'=>$rows]);
    }
    /** No public state or actor fields are accepted. All mutations revalidate in the backend. */
    private function ownerMutation(array $path,#[\SensitiveParameter] string $body,?string $origin,?string $site,#[\SensitiveParameter] string $token,#[\SensitiveParameter] string $digest,string $peer,int $now): OrganizerResponse
    {
        $fields=self::fields($body,['csrf'=>85,'op'=>7,'version'=>18,'slug'=>80,'title'=>800],false);
        $op=$fields['op']??''; $version=$fields['version']??''; $csrf=$fields['csrf']??null;
        $create=!isset($path[2]);
        if ($csrf===null || ($create?($op!=='create'||$version!=='0'):(!in_array($op,['update','archive','restore'],true)||!preg_match('/\A[1-9][0-9]{0,17}\z/D',$version)||(int)$version>=OwnerEvents::MAX_VERSION))) return OrganizerResponse::error(400);
        unset($fields['csrf'],$fields['op'],$fields['version']);
        if (!$this->transport->permits('POST',$origin,$site,SessionTransport::SESSION,$token,self::EVENT_ACTION,$csrf,$now)) return OrganizerResponse::error(403);
        try {
            if (in_array($op,['archive','restore'],true)) {if ($fields!==[]) return OrganizerResponse::error(400);}
            else [$slug,$title]=OwnerEvents::values($fields);
        } catch (\InvalidArgumentException) {return OrganizerResponse::error(400);}
        if (!$this->throttle->allow('POST',$peer,$digest)) return OrganizerResponse::error(429);
        if ($create) {
            $result=$this->events->createEvent($digest,$path[1],$slug,$title);
            if (($result['result']??null)==='CREATED' && is_string($result['id']??null) && preg_match('/\A[0-9a-f]{32}\z/D',$result['id']) && ($result['version']??null)==='1') return OrganizerResponse::json(['result'=>'CREATED','id'=>$result['id'],'version'=>'1']);
            $outcome=$result['result']??null;
        } else $outcome=$this->events->editDraft($digest,$path[1],$path[2],$op,(int)$version,$fields);
        return match($outcome) {
            'UPDATED','ARCHIVED','RESTORED'=>$create?OrganizerResponse::error(503):OrganizerResponse::json(['result'=>$outcome]),
            'DENIED'=>OrganizerResponse::error(404),'CONFLICT','LIMIT'=>OrganizerResponse::error(409),default=>OrganizerResponse::error(503),
        };
    }
    private static function header(#[\SensitiveParameter] array $server,string $name,int $max): ?string
    {
        if (!array_key_exists($name,$server)) return null;
        $v=$server[$name];
        if (!is_string($v) || strlen($v)>$max || preg_match('/[\x00-\x1f\x7f,]/',$v)) throw new OrganizerBadRequest('Invalid header');
        return $v;
    }
    private static function fields(#[\SensitiveParameter] string $body,array $limits=['csrf'=>85,'version'=>18,'status'=>16,'confirmed'=>7],bool $exact=true): array
    {
        $fields=[];
        foreach (explode('&',$body) as $part) {
            $pair=explode('=',$part,2);
            if (count($pair)!==2 || !isset($limits[$pair[0]]) || array_key_exists($pair[0],$fields) || preg_match('/%(?![0-9a-fA-F]{2})/',$pair[1])) throw new OrganizerBadRequest('Invalid fields');
            $v=urldecode($pair[1]);
            if (strlen($v)>$limits[$pair[0]] || str_contains($v,"\0")) throw new OrganizerBadRequest('Invalid value');
            $fields[$pair[0]]=$v;
        }
        if ($exact && count($fields)!==count($limits)) throw new OrganizerBadRequest('Missing fields');
        return $fields;
    }

    /** Reject missing, duplicate or extra form fields before dispatch; never coerce arbitrary values. */
    private static function contentFields(string $kind,#[\SensitiveParameter] string $body): array
    {
        $base=['csrf'=>85,'version'=>18,'op'=>6];
        $extra=match($kind) {
            'schedule'=>['title'=>400,'start'=>20,'end'=>20,'visibility'=>7],
            'wishlist'=>['title'=>400,'description'=>2000,'quantity'=>5,'priority'=>1,'status'=>8,'visibility'=>7,'link'=>2048],
            'inbox'=>['moderation'=>8,'read'=>1,'archived'=>1],
            'invitation'=>['capacity'=>7],
            'settings'=>['guestTarget'=>7,'shareWishes'=>1],
            'notifications','remember-email'=>['enabled'=>1],
            'remember-rule'=>RememberRule::FIELDS,
            'event-timing'=>['start'=>20,'end'=>20,'zone'=>80],
            'money-goals'=>['currency'=>3,'fundTarget'=>13,'fundDeclared'=>13,'cardUnit'=>13,'cardQuantity'=>7,'cardDeclared'=>13,'cardBasis'=>6],
        };
        $fields=self::fields($body,$base+$extra,false);
        $op=$fields['op']??''; $version=$fields['version']??''; $csrf=$fields['csrf']??null;
        if ($csrf===null || !in_array($op,['create','update','delete'],true) || ($kind==='inbox' && $op!=='update') || (in_array($kind,['settings','notifications','money-goals','event-timing','remember-email'],true) && $op==='delete')
            || !preg_match('/\A(?:0|[1-9][0-9]{0,17})\z/D',$version) || (int)$version>=999999999999999999
            || ($op==='create'?$version!=='0':$version==='0')) throw new OrganizerBadRequest('Invalid mutation');
        unset($fields['csrf'],$fields['op'],$fields['version']);
        $expected=$op==='delete'?[]:$extra;
        if (count($fields)!==count($expected) || array_diff(array_keys($expected),array_keys($fields))) throw new OrganizerBadRequest('Invalid content fields');
        if ($op!=='delete' && $kind==='wishlist') {
            if (!preg_match('/\A[1-9][0-9]{0,4}\z/D',$fields['quantity']) || !preg_match('/\A[1-5]\z/D',$fields['priority'])) throw new OrganizerBadRequest('Invalid gift number');
            $fields['quantity']=(int)$fields['quantity']; $fields['priority']=(int)$fields['priority']; $fields['link']=$fields['link']===''?null:$fields['link'];
        }
        if ($op!=='delete' && $kind==='invitation') {
            if (!preg_match('/\A[1-9][0-9]{0,6}\z/D',$fields['capacity'])) throw new OrganizerBadRequest('Invalid capacity');
            $fields['capacity']=(int)$fields['capacity'];
        }
        if ($kind==='settings') {
            if (($fields['guestTarget']!=='' && !preg_match('/\A[1-9][0-9]{0,6}\z/D',$fields['guestTarget'])) || !in_array($fields['shareWishes'],['0','1'],true)) throw new OrganizerBadRequest('Invalid settings');
            $fields['guestTarget']=$fields['guestTarget']===''?null:(int)$fields['guestTarget'];
            $fields['shareWishes']=$fields['shareWishes']==='1';
        }
        if ($kind==='remember-rule' && (int)$version>RememberRule::MAX_VERSION) throw new OrganizerBadRequest('Invalid rule version');
        if ($kind==='event-timing' && (int)$version>EventTiming::MAX_VERSION) throw new OrganizerBadRequest('Invalid timing version');
        if ($kind==='money-goals') {
            if ((int)$version>10000) throw new OrganizerBadRequest('Invalid goal version');
            foreach (['fundTarget','fundDeclared','cardUnit','cardQuantity','cardDeclared'] as $key) {
                if ($key==='fundTarget' && $fields[$key]==='') {$fields[$key]=null; continue;}
                if (!preg_match('/\A(?:0|[1-9][0-9]{0,12})\z/D',$fields[$key])) throw new OrganizerBadRequest('Invalid goal amount');
                $fields[$key]=(int)$fields[$key];
            }
        }
        if (in_array($kind,['notifications','remember-email'],true)) {
            if (!in_array($fields['enabled'],['0','1'],true)) throw new OrganizerBadRequest('Invalid notification flag');
            $fields['enabled']=$fields['enabled']==='1';
        }
        if ($kind==='inbox') foreach (['read','archived'] as $key) {
            if (!in_array($fields[$key],['0','1'],true)) throw new OrganizerBadRequest('Invalid flag');
            $fields[$key]=$fields[$key]==='1';
        }
        return [$fields,$op,(int)$version,$csrf];
    }
}

/** Terminal SAPI adapter for trusted dispatch only; never mount the laboratory route in public/index.php. */
final class OrganizerEmitter
{
    public static function emit(OrganizerResponse $response): void
    {
        if (headers_sent() || headers_list()!==[] || ob_get_level()!==0) throw new \RuntimeException('Clean response context required');
        if (!in_array($response->status,[200,400,403,404,405,409,411,413,415,429,503],true)) throw new \RuntimeException('Invalid response status');
        $headers=$response->headers(); $lengths=[];$types=[];$attachments=[];$seen=[];
        foreach ($headers as [$name,$value]) {
            if (!in_array($name,['Cache-Control','X-Robots-Tag','Referrer-Policy','X-Content-Type-Options','Content-Security-Policy','Content-Type','Content-Length','Content-Disposition','Allow'],true)
                || !is_string($value) || preg_match('/[\x00-\x1f\x7f]/',$value)) throw new \RuntimeException('Invalid response header');
            if (isset($seen[$name])) throw new \RuntimeException('Duplicate response header');
            $seen[$name]=true;
            if ($name==='Content-Disposition') $attachments[]=$value;
            if ($name==='Content-Type') $types[]=$value;
            if ($name==='Content-Length') $lengths[]=$value;
            if ($name==='Allow' && !in_array($value,['GET','POST','GET, POST'],true)) throw new \RuntimeException('Invalid method header');
        }
        // The descriptor supports four fixed attachments; preserve the exact MIME/filename pair.
        $expectedType=match($attachments[0]??null){
            null=>'application/json; charset=UTF-8',
            'attachment; filename="celebritte-cronograma.ics"','attachment; filename="celebritte-evento.ics"'=>'text/calendar; charset=UTF-8',
            'attachment; filename="celebritte-rsvp.csv"','attachment; filename="celebritte-wishlist.csv"'=>'text/csv; charset=UTF-8',
            default=>null,
        };
        if ($expectedType===null||$types!==[$expectedType]||count($attachments)>1||($response->status!==200&&$attachments!==[])) throw new \RuntimeException('Invalid attachment response');
        if ($lengths!==[(string)strlen($response->body())] || ($response->status!==200 && $response->body()!=='')) throw new \RuntimeException('Invalid response body');
        http_response_code($response->status);
        foreach ($headers as [$name,$value]) header($name.': '.$value);
        echo $response->body();
    }
}
