<?php

// Barangay Complaint Management System · isolated reference for the changed requirement.
// Run from a practice folder with php C10.php "C:\path to SkillPath\vendor\autoload.php"
if (PHP_SAPI !== 'cli' || ! isset($argv[1]) || ! is_file($argv[1])) {
    exit(1);
}
require $argv[1];
date_default_timezone_set('Asia/Manila');

// Build the report from aggregate counts. Suppress small cells for sensitive releases or restrict publication to staff.
$rows = collect([['kind' => 'noise', 'date' => '2027-01-12'], ['kind' => 'noise', 'date' => '2027-01-08'], ['kind' => 'other', 'date' => '2027-02-01']]);
$result = $rows->where('date', '>=', '2027-01-01')->where('date', '<', '2027-02-01')->countBy('kind')->all();
if ($result !== ['noise' => 2]) {
    throw new RuntimeException('Acceptance check failed');
}
var_export($result);
