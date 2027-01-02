<?php

// Event Registration System · isolated reference for the changed requirement.
// Run from a practice folder with php C12.php "C:\path to SkillPath\vendor\autoload.php"
if (PHP_SAPI !== 'cli' || ! isset($argv[1]) || ! is_file($argv[1])) {
    exit(1);
}
require $argv[1];
date_default_timezone_set('Asia/Manila');

// Select a stable queue order and reserve the seat transactionally. A time-limited invitation can release expired offers.
$rows = collect([['id' => 8, 'rank' => 3, 'state' => 'waiting'], ['id' => 4, 'rank' => 1, 'state' => 'admitted'], ['id' => 5, 'rank' => 2, 'state' => 'waiting']]);
$result = $rows->whereStrict('state', 'waiting')->sortBy('rank')->first()['id'];
if ($result !== 5) {
    throw new RuntimeException('Acceptance check failed');
}
var_export($result);
