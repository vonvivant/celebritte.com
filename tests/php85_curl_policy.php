<?php
declare(strict_types=1);
// Offline compatibility test: inspect exact adapter tokens, then exercise libcurl options without a request.
$root=dirname(__DIR__);
$n=0;
function check(bool $ok,string $message):void {
    global $n;
    if (!$ok) throw new RuntimeException($message);
    ++$n;
}
foreach (['src/Identity/OidcClient.php','src/Billing/MercadoPago.php'] as $path) {
    $source=file_get_contents($root.'/'.$path);
    check(is_string($source),'Adapter missing: '.$path);
    $names=[];
    foreach (token_get_all($source,TOKEN_PARSE) as $token) {
        if (is_array($token) && in_array($token[0],[T_STRING,T_NAME_FULLY_QUALIFIED,T_NAME_QUALIFIED],true)) {
            $names[]=strtolower(ltrim($token[1],'\\'));
        }
    }
    foreach (['curl_close','curl_share_close','curlopt_protocols','curlopt_redir_protocols'] as $name) {
        check(!in_array($name,$names,true),'Obsolete cURL API: '.$path.' '.$name);
    }
    foreach (['curlopt_protocols_str','curlopt_redir_protocols_str','curlopt_followlocation','curlopt_maxredirs','curlopt_ssl_verifypeer','curlopt_ssl_verifyhost','curlopt_proxy'] as $name) {
        check(in_array($name,$names,true),'Missing explicit transport restriction: '.$path.' '.$name);
    }
}
if (($argv[1]??null)==='--static-only' && count($argv)===2) {
    echo "$n static cURL policy checks passed; libcurl NOT exercised\n";
    exit(0);
}
check(count($argv)===1,'Unexpected test arguments');
check(extension_loaded('curl'),'cURL extension unavailable');
check(defined('CURLOPT_PROTOCOLS_STR')&&defined('CURLOPT_REDIR_PROTOCOLS_STR'),'cURL protocol string options unavailable');
$h=curl_init();
check($h!==false,'Cannot create cURL handle');
try {
    check(curl_setopt_array($h,[CURLOPT_PROTOCOLS_STR=>'HTTPS',CURLOPT_REDIR_PROTOCOLS_STR=>'HTTPS',CURLOPT_FOLLOWLOCATION=>false,CURLOPT_MAXREDIRS=>0,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_PROXY=>'']),'cURL rejected HTTPS-only policy');
} finally {unset($h);}
echo "$n cURL policy checks passed; no provider contacted\n";
