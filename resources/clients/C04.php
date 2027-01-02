<?php

// Small Business Inventory System · isolated reference for the changed requirement.
// Run from a practice folder with php C04.php "C:\path to SkillPath\vendor\autoload.php"
if (PHP_SAPI !== 'cli' || ! isset($argv[1]) || ! is_file($argv[1])) {
    exit(1);
}
require $argv[1];
date_default_timezone_set('Asia/Manila');

// Aggregate signed movements per SKU after approval. Use a unique external movement ID. A cached balance requires atomic reconciliation.
$rows = collect([['sku' => 'N', 'delta' => 10, 'approved' => true], ['sku' => 'N', 'delta' => -3, 'approved' => true], ['sku' => 'N', 'delta' => 9, 'approved' => false]]);
$result = $rows->whereStrict('approved', true)->groupBy('sku')->map(fn ($group) => $group->sum('delta'))->all();
if ($result !== ['N' => 7]) {
    throw new RuntimeException('Acceptance check failed');
}
var_export($result);
