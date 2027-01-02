<?php

// Online Product Catalog · isolated reference for the changed requirement.
// Run from a practice folder with php C09.php "C:\path to SkillPath\vendor\autoload.php"
if (PHP_SAPI !== 'cli' || ! isset($argv[1]) || ! is_file($argv[1])) {
    exit(1);
}
require $argv[1];
date_default_timezone_set('Asia/Manila');

// Project public fields explicitly after filtering. A dedicated API resource can enforce that same contract.
$rows = collect([['name' => 'Bag', 'price' => 500, 'cost' => 300, 'live' => true], ['name' => 'Box', 'price' => 400, 'cost' => 140, 'live' => false]]);
$result = $rows->whereStrict('live', true)->whereBetween('price', [400, 500])->map(fn ($r) => array_intersect_key($r, array_flip(['name', 'price'])))->values()->all();
if ($result !== [['name' => 'Bag', 'price' => 500]]) {
    throw new RuntimeException('Acceptance check failed');
}
var_export($result);
