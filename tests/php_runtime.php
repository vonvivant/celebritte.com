<?php
declare(strict_types=1);
require __DIR__.'/../src/Infrastructure/PhpRuntime.php';
use Celebritte\Infrastructure\PhpRuntime;
$n=0;
foreach ([[80424,8,false],[80499,8,false],[80500,8,true],[80501,8,true],[80599,8,true],[80600,8,false],[90000,8,false],[80500,4,false],[80500,16,false]] as [$version,$bytes,$expected]) {
    if (PhpRuntime::supports($version,$bytes)!==$expected) throw new RuntimeException('Runtime policy mismatch');
    ++$n;
}
try { PhpRuntime::assertSupported(); $actual=true; } catch (RuntimeException $e) { $actual=false; }
if ($actual!==PhpRuntime::supports(PHP_VERSION_ID,PHP_INT_SIZE)) throw new RuntimeException('Live runtime policy mismatch');
echo (++$n)." runtime policy checks passed\n";
