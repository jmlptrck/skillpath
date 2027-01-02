<?php

// Dental Clinic Appointment System · isolated reference for the changed requirement.
// Run from a practice folder with php C08.php "C:\path to SkillPath\vendor\autoload.php"
if (PHP_SAPI !== 'cli' || ! isset($argv[1]) || ! is_file($argv[1])) {
    exit(1);
}
require $argv[1];
date_default_timezone_set('Asia/Manila');

// For fixed slots require both resources to be free. Use separate resource reservations with unique slot keys for concurrent requests.
$rows = collect([['chair' => 1, 'dentist' => null, 'slot' => '09:00'], ['chair' => 2, 'dentist' => 8, 'slot' => '10:00']]);
$result = $rows->whereStrict('slot', '09:00')->contains(fn ($r) => $r['chair'] === 1 || $r['dentist'] === 8);
if ($result !== true) {
    throw new RuntimeException('Acceptance check failed');
}
var_export($result);
