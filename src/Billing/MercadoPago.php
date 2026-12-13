<?php
declare(strict_types=1);
namespace Celebritte\Billing;

/** Fixed-host Checkout Pro Preferences transport. Never accepts arbitrary URLs or redirects. */
interface MercadoPagoTransport
{
    public function request(string $method,string $path,?string $body=null): array;
}
final class MercadoPagoCurl implements MercadoPagoTransport
{
    public function __construct(#[\SensitiveParameter] private readonly string $token)
    {
        if (!preg_match('/\A[A-Za-z0-9_-]{20,512}\z/D',$token)) throw new \InvalidArgumentException('Invalid provider credential');
    }
    public function request(string $method,string $path,?string $body=null): array
    {
        if (!(($method==='POST'&&$path==='/checkout/preferences'&&$body!==null&&strlen($body)<=16384)||($method==='GET'&&preg_match('~\A/v1/payments/[1-9][0-9]{0,19}\z~D',$path)&&$body===null))) throw new \InvalidArgumentException('Unsupported provider request');
        if (!extension_loaded('curl')) throw new \RuntimeException('Provider unavailable');
        $ch=curl_init('https://api.mercadopago.com'.$path);if ($ch===false) throw new \RuntimeException('Provider unavailable');
        $raw='';
        try {
            $opts=[CURLOPT_CUSTOMREQUEST=>$method,CURLOPT_HTTPHEADER=>['Authorization: Bearer '.$this->token,'Accept: application/json','Content-Type: application/json'],CURLOPT_FOLLOWLOCATION=>false,CURLOPT_PROTOCOLS_STR=>'HTTPS',CURLOPT_REDIR_PROTOCOLS_STR=>'HTTPS',CURLOPT_MAXREDIRS=>0,CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>15,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_PROXY=>'',CURLOPT_WRITEFUNCTION=>static function($handle,string $part)use(&$raw):int{if(strlen($raw)+strlen($part)>262144)return 0;$raw.=$part;return strlen($part);}];
            if ($body!==null) $opts[CURLOPT_POSTFIELDS]=$body;
            if (!curl_setopt_array($ch,$opts)||curl_exec($ch)===false) throw new \RuntimeException('Provider request unconfirmed');
            $status=curl_getinfo($ch,CURLINFO_RESPONSE_CODE);
            if ($status<200||$status>=300) throw new \RuntimeException('Provider request unconfirmed');
            $result=json_decode($raw,true,32,JSON_THROW_ON_ERROR|JSON_BIGINT_AS_STRING);
            if (!is_array($result)||array_is_list($result)) throw new \RuntimeException('Invalid provider response');
            return $result;
        } catch (\Throwable) {throw new \RuntimeException('Provider request unconfirmed; reconcile before retry');}
        finally {unset($ch);}
    }
    public function __debugInfo():array{return ['credential'=>'[redacted]'];}
    public function __serialize():array{throw new \LogicException('Transport cannot be serialized');}
}

/** Argentina / ARS, classic Preferences + individual Payments only. No automatic retries. */
final class MercadoPago
{
    public function __construct(private readonly MercadoPagoTransport $transport,private readonly string $merchant,private readonly string $environment)
    {
        self::numericId($merchant);if(!in_array($environment,['sandbox','production'],true)) throw new \InvalidArgumentException('Invalid provider environment');
    }
    /** The claim must come from the committed PdoBillingDispatch result, never HTTP input. */
    public function createPreference(array $claim,int $now):array
    {
        if (($claim['result']??null)!=='CLAIMED'||!is_string($claim['orderId']??null)||($claim['idempotencyKey']??null)!==$claim['orderId']||!is_array($claim['quote']??null)) throw new \InvalidArgumentException('Invalid dispatch claim');
        $id=$claim['orderId'];PriceQuote::identifier($id);$q=$claim['quote'];
        if (($q['market']??null)!=='AR'||($q['currency']??null)!=='ARS'||!is_int($q['totalMinor']??null)||$q['totalMinor']<1||$q['totalMinor']>PriceVersion::MAX_MINOR||!is_int($q['issuedAt']??null)||!is_int($q['expiresAt']??null)||$now<$q['issuedAt']||$now>=$q['expiresAt']||$q['expiresAt']>253402300799) throw new \InvalidArgumentException('Invalid dispatch terms');
        // Emit exact decimal JSON from integer cents; never calculate price using floating point.
        $amount=self::decimal($q['totalMinor']);
        $body='{"items":[{"id":"'.$id.'","title":"Celebritte - publicacion de evento","quantity":1,"currency_id":"ARS","unit_price":'.$amount.'}],"external_reference":"'.$id.'","expires":true,"expiration_date_from":"'.gmdate('Y-m-d\TH:i:s\Z',$now).'","expiration_date_to":"'.gmdate('Y-m-d\TH:i:s\Z',$q['expiresAt']).'"}';
        $out=$this->transport->request('POST','/checkout/preferences',$body);
        if (($out['external_reference']??null)!==$id||self::numericId($out['collector_id']??null)!==$this->merchant||!is_string($out['id']??null)||!preg_match('/\A[A-Za-z0-9_-]{1,128}\z/D',$out['id'])) throw new \RuntimeException('Unconfirmed preference identity');
        $url=$out['init_point']??null;
        $url=self::checkoutUrl($url);
        // Caller must durably record this before disclosing URL. No retry on ambiguity.
        return ['preferenceId'=>$out['id'],'orderId'=>$id,'checkoutUrl'=>$url];
    }
    /** Provider JSON only; webhook payload never determines a paid state. */
    public function payment(string $paymentId):VerifiedPayment
    {
        self::numericId($paymentId);$p=$this->transport->request('GET','/v1/payments/'.$paymentId);
        if (self::numericId($p['id']??null)!==$paymentId||self::numericId($p['collector_id']??null)!==$this->merchant||($p['live_mode']??null)!==($this->environment==='production')||($p['currency_id']??null)!=='ARS'||!is_string($p['external_reference']??null)) throw new \RuntimeException('Provider payment scope mismatch');
        $total=self::minor($p['transaction_amount']??null);$refund=self::minor($p['transaction_amount_refunded']??null);
        $status=match($p['status']??null){'approved'=>$refund===0?'approved':($refund===$total?'refunded':'partial_refund'),'pending','in_process','authorized'=>'pending','rejected'=>'rejected','cancelled'=>'cancelled','refunded'=>'refunded','charged_back'=>'chargeback',default=>'unknown'};
        if (!is_string($p['date_last_updated']??null)||!preg_match('/\A[0-9]{4}-[0-9]{2}-[0-9]{2}T[0-9]{2}:[0-9]{2}:[0-9]{2}(?:\.[0-9]{1,6})?(?:Z|[+-][0-9]{2}:[0-9]{2})\z/D',$p['date_last_updated'])) throw new \RuntimeException('Invalid provider timestamp');
        $date=new \DateTimeImmutable($p['date_last_updated']);$warnings=\DateTimeImmutable::getLastErrors();if($warnings!==false&&($warnings['warning_count']||$warnings['error_count']))throw new \RuntimeException('Invalid provider timestamp');
        return new VerifiedPayment($paymentId,$p['external_reference'],$this->merchant,$this->environment,'ARS',$total,$refund,$status,$date->getTimestamp());
    }
    public static function checkoutUrl(mixed $url):string
    {
        if (!is_string($url)||strlen($url)>2048||preg_match('/[\x00-\x20\x7f\\\\]/',$url)) throw new \RuntimeException('Invalid checkout destination');
        $u=parse_url($url);
        if (!is_array($u)||($u['scheme']??null)!=='https'||!in_array($u['host']??null,['www.mercadopago.com.ar','www.mercadopago.com','sandbox.mercadopago.com','sandbox.mercadopago.com.ar'],true)||isset($u['user'])||isset($u['pass'])||isset($u['port'])||isset($u['fragment'])||!str_starts_with($u['path']??'','/checkout/')) throw new \RuntimeException('Invalid checkout destination');
        return $url;
    }
    public static function numericId(mixed $v):string
    {if ((!is_string($v)&&!is_int($v))||!preg_match('/\A[1-9][0-9]{0,19}\z/D',(string)$v))throw new \InvalidArgumentException('Invalid provider numeric ID');return (string)$v;}
    public static function decimal(int $minor):string
    {if($minor<0||$minor>PriceVersion::MAX_MINOR)throw new \InvalidArgumentException('Invalid amount');return intdiv($minor,100).'.'.str_pad((string)($minor%100),2,'0',STR_PAD_LEFT);}
    public static function minor(mixed $v):int
    {
        if (is_float($v)) {if(!is_finite($v))throw new \InvalidArgumentException('Invalid amount');$v=json_encode($v,JSON_THROW_ON_ERROR|JSON_PRESERVE_ZERO_FRACTION);}
        if ((!is_string($v)&&!is_int($v))||!preg_match('/\A(0|[1-9][0-9]{0,10})(?:\.([0-9]{1,2}))?\z/D',(string)$v,$m))throw new \InvalidArgumentException('Invalid amount');
        $n=(int)$m[1]*100+(int)str_pad($m[2]??'',2,'0');if($n>PriceVersion::MAX_MINOR)throw new \InvalidArgumentException('Invalid amount');return $n;
    }
}

/** Authenticate the exact signed query ID and request ID. No webhook body is trusted. */
final class MercadoPagoWebhook
{
    public function __construct(#[\SensitiveParameter] private readonly string $secret)
    {if(strlen($secret)<32||strlen($secret)>512)throw new \InvalidArgumentException('Invalid webhook secret');}
    public function verify(string $queryId,string $requestId,string $signature,int $now):string
    {
        MercadoPago::numericId($queryId);
        if (!preg_match('/\A[A-Za-z0-9_-]{1,128}\z/D',$requestId)||!preg_match('/\Ats=([1-9][0-9]{9}|[1-9][0-9]{12}),\s?v1=([0-9a-f]{64})\z/D',$signature,$m))throw new \InvalidArgumentException('Invalid webhook signature');
        $ts=(int)$m[1];$seconds=strlen($m[1])===13?intdiv($ts,1000):$ts;
        if($now<1||abs($now-$seconds)>300)throw new \InvalidArgumentException('Stale webhook signature');
        $expected=hash_hmac('sha256','id:'.$queryId.';request-id:'.$requestId.';ts:'.$m[1].';',$this->secret);
        if(!hash_equals($expected,$m[2]))throw new \InvalidArgumentException('Invalid webhook signature');
        return $queryId;
    }
    public function __debugInfo():array{return ['secret'=>'[redacted]'];}
    public function __serialize():array{throw new \LogicException('Verifier cannot be serialized');}
}
