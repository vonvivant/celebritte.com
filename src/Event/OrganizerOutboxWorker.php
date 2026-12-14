<?php
declare(strict_types=1);
namespace Celebritte\Event;

/** Durable lease operations. Implementations must fence completion and use a trusted clock. */
interface OrganizerOutboxStore
{
    public function claim(): ?array;
    public function eligible(string $key,int $generation,int $attempt): bool;
    public function complete(string $key,int $generation,int $attempt,string $result): bool;
    public function quarantineExpired(): int;
}

/** Resolve current verified owner address and consent for the exact fenced lease; null denies. */
interface OrganizerRecipientResolver
{
    public function resolve(array $lease): ?string;
}

/** Return accepted/transient_failure/permanent_failure/uncertain, or suppressed only before any SMTP attempt; throw only on unknown outcome. */
interface OrganizerMailTransport
{
    public function send(#[\SensitiveParameter] string $address,string $subject,#[\SensitiveParameter] string $body): string;
}

/** Bounded delivery orchestration; no scheduler, implicit recipient or network transport. */
final class OrganizerOutboxWorker
{
    public function __construct(private readonly OrganizerOutboxStore $store,
        private readonly OrganizerRecipientResolver $recipients,private readonly OrganizerMailTransport $mail,private readonly bool $rememberOnly=false) {}

    /** One bounded batch. Never continue after an unconfirmed claim or completion. */
    public function run(int $limit=20): array
    {
        if ($limit<1 || $limit>100) throw new \InvalidArgumentException('Invalid batch limit');
        $counts=['quarantined'=>$this->store->quarantineExpired(),'claimed'=>0,'accepted'=>0,
            'transient_failure'=>0,'permanent_failure'=>0,'uncertain'=>0,'suppressed'=>0];
        for ($i=0;$i<$limit;++$i) {
            $lease=$this->store->claim();
            if ($lease===null) break;
            $intent=self::intent($lease);
            if (($intent['kind']==='remember.due')!==$this->rememberOnly) throw new \RuntimeException('Wrong worker delivery category');
            $fence=[$lease['key'],$lease['generation'],$lease['attempt']];
            ++$counts['claimed'];
            $result=$this->deliver($intent,$fence);
            try { $completed=$this->store->complete(...[...$fence,$result]); }
            catch (\Throwable) { throw new \RuntimeException('Delivery completion unconfirmed; do not resend'); }
            if (!$completed) throw new \RuntimeException('Delivery lease lost; do not resend');
            ++$counts[$result];
        }
        return $counts;
    }

    /** Fail closed on pre-send failures; once transport is invoked, exceptions are ambiguous. */
    private function deliver(array $intent,array $fence): string
    {
        try {
            if (!$this->store->eligible(...$fence)) return 'suppressed';
            [$subject,$body]=self::message($intent['kind'],$intent['locale']);
            if (!$this->store->eligible(...$fence)) return 'suppressed';
            // The category resolver rechecks consent/address and exact fence; optional mail decorators check suppression again.
            $address=$this->recipients->resolve($intent+['generation'=>$fence[1],'attempt'=>$fence[2]]);
            if ($address===null) return 'suppressed';
            if (!self::address($address)) return 'permanent_failure';
        } catch (\Throwable) { return 'transient_failure'; }
        try {
            $result=$this->mail->send($address,$subject,$body);
            return in_array($result,['accepted','transient_failure','permanent_failure','uncertain','suppressed'],true)?$result:'uncertain';
        } catch (\Throwable) { return 'uncertain'; }
    }

    /** Validate the claimed scope and dedupe key before resolving any recipient. */
    private static function intent(array $lease): array
    {
        foreach (['workspaceId','eventId','occurrenceId','recipientId'] as $field) {
            if (!is_string($lease[$field]??null) || !preg_match('/\A[0-9a-f]{32}\z/D',$lease[$field])) throw new \RuntimeException('Invalid claimed intent');
        }
        if (!is_int($lease['generation']??null) || $lease['generation']<1 || !is_int($lease['attempt']??null)
            || $lease['attempt']<1 || $lease['attempt']>6 || !is_string($lease['kind']??null) || !is_string($lease['locale']??null)) throw new \RuntimeException('Invalid claimed lease');
        $intent=NotificationIntent::build($lease['workspaceId'],$lease['eventId'],$lease['occurrenceId'],$lease['recipientId'],$lease['kind'],$lease['locale']);
        if (!is_string($lease['key']??null) || !hash_equals($intent['key'],$lease['key'])) throw new \RuntimeException('Invalid claimed key');
        return $intent;
    }

    private static function address(#[\SensitiveParameter] string $address): bool
    {
        return strlen($address)<=254 && preg_match('/\A[\x21-\x7e]+\z/D',$address)===1
            && filter_var($address,FILTER_VALIDATE_EMAIL)!==false;
    }

    /** Fixed base message, without names, guest content, event IDs or tokens; an explicit lab decorator may append an unsubscribe-only capability. */
    private static function message(string $kind,string $locale): array
    {
        $subjects=[
            'es'=>['rsvp.confirmed'=>'Nueva confirmación de asistencia','rsvp.changed'=>'Cambio de asistencia','message.received'=>'Nuevo mensaje','wish.received'=>'Nuevo buen deseo','remember.due'=>'Recordatorio de tu evento'],
            'en'=>['rsvp.confirmed'=>'New attendance confirmation','rsvp.changed'=>'Attendance update','message.received'=>'New message','wish.received'=>'New well wish','remember.due'=>'Your event reminder'],
            'pt'=>['rsvp.confirmed'=>'Nova confirmação de presença','rsvp.changed'=>'Atualização de presença','message.received'=>'Nova mensagem','wish.received'=>'Novo desejo','remember.due'=>'Lembrete do seu evento'],
        ];
        $body=$kind==='remember.due'?match($locale) {
            'es'=>'Tenés un recordatorio pendiente. Ingresá a Celebritte para consultar tu panel privado y gestionar tus preferencias de Remember.',
            'en'=>'You have an event reminder. Sign in to Celebritte to view your private dashboard and manage your Remember preferences.',
            'pt'=>'Você tem um lembrete de evento. Entre na Celebritte para consultar seu painel privado e gerenciar suas preferências de Remember.',
        }:match($locale) {
            'es'=>'Hay una novedad en tu evento. Ingresá a Celebritte para consultar tu panel privado.',
            'en'=>'There is an update to your event. Sign in to Celebritte to view your private dashboard.',
            'pt'=>'Há uma atualização no seu evento. Entre na Celebritte para consultar seu painel privado.',
        };
        return ['Celebritte · '.$subjects[$locale][$kind],$body."\n\nhttps://celebritte.com/\n"];
    }
}
