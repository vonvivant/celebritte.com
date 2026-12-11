<?php
declare(strict_types=1);
require_once __DIR__.'/../src/Infrastructure/RuntimePolicy.php';
use Celebritte\Infrastructure\RuntimePolicy;
// Synthetic boundary cases do not establish actual PHP 8.5 compatibility.
$cases = [[80424,8,false],[80499,8,false],[80500,8,true],[80513,8,true],[80599,8,true],
    [80600,8,false],[90000,8,false],[80500,4,false],[80513,0,false]];
foreach ($cases as [$version,$size,$expected]) {
    if (RuntimePolicy::supports($version,$size) !== $expected) throw new RuntimeException('Runtime policy mismatch');
}
echo count($cases)." runtime policy checks passed\n";
