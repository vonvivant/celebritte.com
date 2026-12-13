<?php
declare(strict_types=1);
require __DIR__.'/../src/Studio/StudioProjectValidator.php';
use Celebritte\Studio\StudioProjectValidator;
$raw=stream_get_contents(STDIN,262145);if (!is_string($raw) || strlen($raw)>262144) throw new RuntimeException('Fixture budget exceeded');
$projects=json_decode($raw,false,32,JSON_THROW_ON_ERROR);
if (!is_array($projects) || count($projects)!==50) throw new RuntimeException('Expected all 50 pilot projects');
$v=StudioProjectValidator::fromCatalog();$ids=[];
foreach ($projects as $p) {
    $json=json_encode($p,JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE);
    $validated=$v->validate($json);
    if ($validated!==$json || isset($ids[$p->id])) throw new RuntimeException('Studio server parity failure');
    $ids[$p->id]=true;
}
echo count($ids)." image-free pilot defaults accepted by server validator\n";
