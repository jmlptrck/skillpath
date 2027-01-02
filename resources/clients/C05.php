<?php

// School Enrollment System · isolated reference for the changed requirement.
// Run from a practice folder with php C05.php "C:\path to SkillPath\vendor\autoload.php"
if (PHP_SAPI !== 'cli' || ! isset($argv[1]) || ! is_file($argv[1])) {
    exit(1);
}
require $argv[1];
date_default_timezone_set('Asia/Manila');

// Count active registrations inside a capacity transaction. An explicit seat table is an alternative for strict allocation.
$rows = collect([['student' => 1, 'status' => 'active'], ['student' => 2, 'status' => 'dropped'], ['student' => 3, 'status' => 'waiting']]);
$result = $rows->whereStrict('status', 'active')->pluck('student')->all();
if ($result !== [1]) {
    throw new RuntimeException('Acceptance check failed');
}
var_export($result);
