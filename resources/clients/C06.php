<?php

// Employee Attendance System · isolated reference for the changed requirement.
// Run from a practice folder with php C06.php "C:\path to SkillPath\vendor\autoload.php"
if (PHP_SAPI !== 'cli' || ! isset($argv[1]) || ! is_file($argv[1])) {
    exit(1);
}
require $argv[1];
date_default_timezone_set('Asia/Manila');

// Use actual instants and assign shifts by start date. Alternatively split pay at midnight for a different payroll policy.
$rows = collect([['start' => '2027-01-02 22:00', 'end' => '2027-01-03 06:00', 'break' => 30], ['start' => '2027-01-05 08:00', 'end' => null, 'break' => 0]]);
$result = $rows->whereNotNull('end')->sum(fn ($r) => (int) ((strtotime($r['end']) - strtotime($r['start'])) / 60) - $r['break']);
if ($result !== 450) {
    throw new RuntimeException('Acceptance check failed');
}
var_export($result);
