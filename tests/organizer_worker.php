<?php
declare(strict_types=1);
foreach (['NotificationIntent','OrganizerOutboxWorker'] as $class) require __DIR__.'/../src/Event/'.$class.'.php';
use Celebritte\Event\{NotificationIntent,OrganizerOutboxStore,OrganizerRecipientResolver,OrganizerMailTransport,OrganizerOutboxWorker};

final class WorkerFixture implements OrganizerOutboxStore, OrganizerRecipientResolver, OrganizerMailTransport
{
    public array $log=[];
    public array $queue=[];
    public array $eligibility=[true,true];
    public ?string $address='owner@example.invalid';
    public string $result='accepted';
    public string $fail='';
    public bool $completion=true;
    public function quarantineExpired(): int { $this->log[]=['quarantine']; return 2; }
    public function claim(): ?array { $this->log[]=['claim']; if ($this->fail==='claim') throw new RuntimeException('fixture'); return array_shift($this->queue); }
    public function eligible(string $key,int $generation,int $attempt): bool { $this->log[]=['eligible',$key,$generation,$attempt]; if ($this->fail==='eligible') throw new RuntimeException('fixture'); return array_shift($this->eligibility); }
    public function resolve(array $intent): ?string { $this->log[]=['resolve',$intent]; if ($this->fail==='resolve') throw new RuntimeException('fixture'); return $this->address; }
    public function send(string $address,string $subject,string $body): string { $this->log[]=['send',$address,$subject,$body]; if ($this->fail==='send') throw new RuntimeException('fixture'); return $this->result; }
    public function complete(string $key,int $generation,int $attempt,string $result): bool { $this->log[]=['complete',$key,$generation,$attempt,$result]; if ($this->fail==='complete') throw new RuntimeException('fixture'); return $this->completion; }
}
$n=0;
function check(bool $ok): void { global $n; if (!$ok) throw new RuntimeException('Assertion failed at '.($n+1)); ++$n; }
function fixture(string $kind='rsvp.confirmed',string $locale='es'): WorkerFixture {
    $f=new WorkerFixture(); $f->queue=[NotificationIntent::build(str_repeat('a',32),str_repeat('b',32),str_repeat('c',32),str_repeat('d',32),$kind,$locale)+['generation'=>3,'attempt'=>2]]; return $f;
}
function run(WorkerFixture $f,int $limit=1): array { return (new OrganizerOutboxWorker($f,$f,$f))->run($limit); }
function actions(WorkerFixture $f): array { return array_column($f->log,0); }
foreach (['es','en','pt'] as $locale) foreach (['rsvp.confirmed','rsvp.changed','message.received','wish.received'] as $kind) {
    $f=fixture($kind,$locale); $lease=$f->queue[0]; $r=run($f);
    check($r['accepted']===1 && $r['claimed']===1 && $r['quarantined']===2);
    check(actions($f)===['quarantine','claim','eligible','eligible','resolve','send','complete']);
    check($f->log[4]===['resolve',$lease]);
    check(end($f->log)===['complete',$lease['key'],3,2,'accepted']);
    $message=implode(' ',array_slice($f->log[5],2));
    check(str_contains($message,'https://celebritte.com/') && !str_contains($message,$lease['eventId']) && !str_contains($message,$lease['key']));
}
foreach (['accepted','transient_failure','permanent_failure','uncertain','suppressed','invalid'] as $outcome) {
    $f=fixture(); $f->result=$outcome; $expected=$outcome==='invalid'?'uncertain':$outcome;
    check(run($f)[$expected]===1 && end($f->log)[4]===$expected);
}
foreach (['eligible','resolve','send'] as $stage) {
    $f=fixture(); $f->fail=$stage; $expected=$stage==='send'?'uncertain':'transient_failure';
    check(run($f)[$expected]===1 && end($f->log)[4]===$expected);
    check(in_array('send',actions($f),true)===($stage==='send'));
}
foreach ([[false],[true,false]] as $eligibility) {
    $f=fixture(); $f->eligibility=$eligibility; check(run($f)['suppressed']===1 && !in_array('send',actions($f),true));
}
$f=fixture(); $f->address=null; check(run($f)['suppressed']===1 && !in_array('send',actions($f),true));
foreach (["a@example.invalid\r\nBcc:evil@example.invalid",'a b@example.invalid','not-email'] as $address) {
    $f=fixture(); $f->address=$address; check(run($f)['permanent_failure']===1 && !in_array('send',actions($f),true));
}
foreach (['claim','complete','lost','badkey','badattempt','badid'] as $failure) {
    $f=fixture(); $f->queue[]=$f->queue[0];
    if ($failure==='lost') $f->completion=false;
    elseif ($failure==='badkey') $f->queue[0]['key']=str_repeat('0',64);
    elseif ($failure==='badattempt') $f->queue[0]['attempt']=0;
    elseif ($failure==='badid') $f->queue[0]['eventId']='invalid';
    else $f->fail=$failure;
    try { run($f,2); throw new LogicException('Expected failure'); } catch (RuntimeException) {
        check(count(array_filter(actions($f),fn($x)=>$x==='claim'))===1);
        check(in_array('send',actions($f),true)===in_array($failure,['complete','lost'],true));
    }
}
$f=fixture(); $f->queue=[]; check(run($f,2)['claimed']===0 && actions($f)===['quarantine','claim']);
$f=fixture(); $f->queue[]=$f->queue[0]; check(run($f,1)['claimed']===1 && count($f->queue)===1);
foreach ([0,101] as $limit) { $f=fixture(); try { run($f,$limit); throw new LogicException('Expected rejection'); } catch (InvalidArgumentException) { check($f->log===[]); } }
foreach (['es','en','pt'] as $locale) {
    $f=fixture('remember.due',$locale);$lease=$f->queue[0];
    $r=(new OrganizerOutboxWorker($f,$f,$f,true))->run(1);
    check($r['accepted']===1&&actions($f)===['quarantine','claim','eligible','eligible','resolve','send','complete']);
    check(str_contains($f->log[5][3],'Remember')&&!str_contains($f->log[5][3],$lease['eventId']));
    $f=fixture('remember.due',$locale);try{run($f);throw new LogicException('Expected category rejection');}catch(RuntimeException){check(actions($f)===['quarantine','claim']);}
}
$f=fixture();try{(new OrganizerOutboxWorker($f,$f,$f,true))->run(1);throw new LogicException('Expected category rejection');}catch(RuntimeException){check(actions($f)===['quarantine','claim']);}
echo "$n organizer worker checks passed\n";
