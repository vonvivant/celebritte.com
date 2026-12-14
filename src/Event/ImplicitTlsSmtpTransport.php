<?php
declare(strict_types=1);
namespace Celebritte\Event;

/** Dedicated implicit-TLS SMTP submission; never falls back to plaintext or retries a send. */
final class ImplicitTlsSmtpTransport implements OrganizerMailTransport
{
    public function __construct(private readonly string $host,private readonly int $port,
        private readonly string $sender,private readonly string $username,
        #[\SensitiveParameter] private readonly string $password,private readonly ?string $caFile=null,
        private readonly int $timeoutSeconds=30)
    {
        if (strlen($host)>253 || !preg_match('/\A[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?(?:\.[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?)*\z/iD',$host)
            || $port<1 || $port>65535 || !self::mailbox($sender) || strlen($username)<1 || strlen($username)>254
            || !preg_match('/\A[\x21-\x7e]+\z/D',$username) || $password==='' || strlen($password)>512 || str_contains($password,"\0")
            || $timeoutSeconds<1 || $timeoutSeconds>45 || ($caFile!==null && (!is_file($caFile) || !is_readable($caFile)))) {
            throw new \InvalidArgumentException('Invalid SMTP configuration');
        }
    }

    public function __debugInfo(): array { return ['transport'=>'implicit TLS','configuration'=>'[redacted]']; }
    public function __serialize(): array { throw new \LogicException('SMTP transport cannot be serialized'); }

    /** Only a final positive DATA reply constitutes acceptance. After DATA starts, unknown results are ambiguous. */
    public function send(#[\SensitiveParameter] string $address,string $subject,#[\SensitiveParameter] string $body): string
    {
        if (!self::mailbox($address) || strlen($subject)<1 || strlen($subject)>160 || preg_match('//u',$subject)!==1
            || preg_match('/[\x00-\x1f\x7f]/',$subject) || strlen($body)>8192 || preg_match('//u',$body)!==1 || str_contains($body,"\0")) return 'permanent_failure';
        $stream=null; $dataStarted=false; $deadline=hrtime(true)+$this->timeoutSeconds*1000000000;
        try {
            $ssl=['verify_peer'=>true,'verify_peer_name'=>true,'peer_name'=>$this->host,'allow_self_signed'=>false,
                'crypto_method'=>STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT|STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT];
            if ($this->caFile!==null) $ssl['cafile']=$this->caFile;
            $stream=@stream_socket_client('tls://'.$this->host.':'.$this->port,$errno,$error,min(10,$this->timeoutSeconds),STREAM_CLIENT_CONNECT,stream_context_create(['ssl'=>$ssl]));
            if (!is_resource($stream)) return 'transient_failure';
            [$code]=$this->reply($stream,$deadline); if ($code!==220) return self::failure($code);
            [$code,$lines]=$this->command($stream,$deadline,'EHLO celebritte.com');
            if ($code!==250) return self::failure($code);
            $auth=false; foreach ($lines as $line) if (preg_match('/\AAUTH(?:[ =])(?:[^ ]+ +)*PLAIN(?: |\z)/iD',$line)) $auth=true;
            if (!$auth) return 'permanent_failure';
            [$code]=$this->command($stream,$deadline,'AUTH PLAIN '.base64_encode("\0".$this->username."\0".$this->password));
            if ($code!==235) return self::failure($code);
            [$code]=$this->command($stream,$deadline,'MAIL FROM:<'.$this->sender.'>'); if ($code!==250) return self::failure($code);
            [$code]=$this->command($stream,$deadline,'RCPT TO:<'.$address.'>'); if (!in_array($code,[250,251],true)) return self::failure($code);
            [$code]=$this->command($stream,$deadline,'DATA'); if ($code!==354) return self::failure($code);
            $message=$this->message($address,$subject,$body);
            $dataStarted=true;
            $this->write($stream,$deadline,$message.".\r\n");
            [$code]=$this->reply($stream,$deadline);
            if ($code===250) return 'accepted';
            return $code>=400 && $code<=599?self::failure($code):'uncertain';
        } catch (\Throwable) {
            return $dataStarted?'uncertain':'transient_failure';
        } finally { if (is_resource($stream)) @fclose($stream); }
    }

    private static function mailbox(#[\SensitiveParameter] string $value): bool
    {
        return strlen($value)<=254 && preg_match('/\A[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\z/D',$value)===1
            && filter_var($value,FILTER_VALIDATE_EMAIL)!==false;
    }
    private static function failure(int $code): string
    {
        return $code>=500 && $code<=599?'permanent_failure':'transient_failure';
    }
    private function timeout(mixed $stream,int $deadline): void
    {
        $remaining=$deadline-hrtime(true);
        if ($remaining<=0 || !stream_set_timeout($stream,intdiv($remaining,1000000000),max(1,intdiv($remaining%1000000000,1000)))) throw new \RuntimeException('SMTP deadline exceeded');
    }
    private function write(mixed $stream,int $deadline,#[\SensitiveParameter] string $data): void
    {
        for ($offset=0,$length=strlen($data);$offset<$length;$offset+=$written) {
            $this->timeout($stream,$deadline);
            $written=@fwrite($stream,substr($data,$offset));
            if ($written===false || $written===0) throw new \RuntimeException('SMTP write failed');
        }
    }
    private function command(mixed $stream,int $deadline,#[\SensitiveParameter] string $command): array
    {
        $this->write($stream,$deadline,$command."\r\n");
        return $this->reply($stream,$deadline);
    }
    private function reply(mixed $stream,int $deadline): array
    {
        $lines=[]; $expected=null;
        for ($i=0;$i<32;++$i) {
            $this->timeout($stream,$deadline); $line=@fgets($stream,513);
            if ($line===false || !preg_match('/\A([2-5][0-9]{2})([ -])([^\r\n]*)\r\n\z/D',$line,$m)) throw new \RuntimeException('Invalid SMTP reply');
            $code=(int)$m[1]; if ($expected!==null && $expected!==$code) throw new \RuntimeException('Inconsistent SMTP reply');
            $expected=$code; $lines[]=$m[3]; if ($m[2]===' ') return [$code,$lines];
        }
        throw new \RuntimeException('SMTP reply limit');
    }
    private function message(string $address,string $subject,#[\SensitiveParameter] string $body): string
    {
        // RFC 2047 encoded words stay below 75 characters without splitting UTF-8 characters.
        $words=[]; $chunk='';
        foreach (preg_split('//u',$subject,-1,PREG_SPLIT_NO_EMPTY) as $char) {
            if (strlen($chunk.$char)>42) { $words[]='=?UTF-8?B?'.base64_encode($chunk).'?='; $chunk=''; }
            $chunk.=$char;
        }
        if ($chunk!=='') $words[]='=?UTF-8?B?'.base64_encode($chunk).'?=';
        $body=preg_replace('/\r\n|\r|\n/',"\r\n",$body);
        $domain=substr(strrchr($this->sender,'@'),1);
        // Base64 alphabet excludes dots, so DATA cannot accidentally contain a terminator.
        return 'From: <'.$this->sender.">\r\nTo: <".$address.">\r\nSubject: ".implode("\r\n ",$words)
            ."\r\nDate: ".gmdate('D, d M Y H:i:s').' +0000'."\r\nMessage-ID: <".bin2hex(random_bytes(16)).'@'.$domain.">\r\n"
            ."MIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n".chunk_split(base64_encode($body),76,"\r\n");
    }
}
