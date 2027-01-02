<?php

// Business Intelligence Website · isolated reference for the changed requirement.
// Run from a practice folder with php C15.php "C:\path to SkillPath\vendor\autoload.php"
if (PHP_SAPI !== 'cli' || ! isset($argv[1]) || ! is_file($argv[1])) {
    exit(1);
}
require $argv[1];
date_default_timezone_set('Asia/Manila');

// Sum profit and revenue before division. A materialized aggregate may cache both totals, preserving the correct denominator.
$rows = collect([['revenue' => 100, 'profit' => 50], ['revenue' => 900, 'profit' => 90]]);
$result = $rows->sum('revenue') ? round(100 * $rows->sum('profit') / $rows->sum('revenue'), 2) : null;
if ($result !== 14.0) {
    throw new RuntimeException('Acceptance check failed');
}
var_export($result);
