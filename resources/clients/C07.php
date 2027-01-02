<?php

// Library Management System · isolated reference for the changed requirement.
// Run from a practice folder with php C07.php "C:\path to SkillPath\vendor\autoload.php"
if (PHP_SAPI !== 'cli' || ! isset($argv[1]) || ! is_file($argv[1])) {
    exit(1);
}
require $argv[1];
date_default_timezone_set('Asia/Manila');

// Query unreturned loans by due date. A separate daily snapshot helps if fines depend on historical status.
$rows = collect([['copy' => 'A', 'due' => '2027-01-01', 'returned' => null], ['copy' => 'B', 'due' => '2027-01-10', 'returned' => null], ['copy' => 'C', 'due' => '2027-01-01', 'returned' => '2027-01-02']]);
$result = $rows->whereNull('returned')->where('due', '<', '2027-01-10')->pluck('copy')->all();
if ($result !== ['A']) {
    throw new RuntimeException('Acceptance check failed');
}
var_export($result);
