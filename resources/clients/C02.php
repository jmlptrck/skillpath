<?php

// Student Organization Website · isolated reference for the changed requirement.
// Run from a practice folder with php C02.php "C:\path to SkillPath\vendor\autoload.php"
if (PHP_SAPI !== 'cli' || ! isset($argv[1]) || ! is_file($argv[1])) {
    exit(1);
}
require $argv[1];
date_default_timezone_set('Asia/Manila');

// Resolve visibility from status and publication time on each request. Alternatively schedule a guarded publication job.
$rows = collect([['id' => 4, 'state' => 'published', 'date' => '2027-01-08'], ['id' => 5, 'state' => 'draft', 'date' => '2027-01-01'], ['id' => 6, 'state' => 'published', 'date' => '2027-04-01']]);
$result = $rows->whereStrict('state', 'published')->where('date', '<=', '2027-01-10')->pluck('id')->all();
if ($result !== [4]) {
    throw new RuntimeException('Acceptance check failed');
}
var_export($result);
