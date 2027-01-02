<?php

// Sales and Inventory System · isolated reference for the changed requirement.
// Run from a practice folder with php C13.php "C:\path to SkillPath\vendor\autoload.php"
if (PHP_SAPI !== 'cli' || ! isset($argv[1]) || ! is_file($argv[1])) {
    exit(1);
}
require $argv[1];
date_default_timezone_set('Asia/Manila');

// Store the discounted sale price on each line. Link return quantities to that line. A separate credit note can preserve approval history.
$rows = collect([['paid' => 9000, 'units' => 3], ['paid' => 9000, 'units' => -1]]);
$result = $rows->sum(fn ($r) => $r['paid'] * $r['units']);
if ($result !== 18000) {
    throw new RuntimeException('Acceptance check failed');
}
var_export($result);
