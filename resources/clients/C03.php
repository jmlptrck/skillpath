<?php

// Online Appointment System · isolated reference for the changed requirement.
// Run from a practice folder with php C03.php "C:\path to SkillPath\vendor\autoload.php"
if (PHP_SAPI !== 'cli' || ! isset($argv[1]) || ! is_file($argv[1])) {
    exit(1);
}
require $argv[1];
date_default_timezone_set('Asia/Manila');

// Use half-open intervals so adjacent bookings do not overlap. Serialize writes per technician or reserve unique fixed slots.
$rows = collect([['tech' => 1, 'start' => 540, 'end' => 600], ['tech' => 2, 'start' => 600, 'end' => 660]]);
$result = $rows->where('tech', 1)->contains(fn ($r) => $r['start'] < 630 && $r['end'] > 600);
if ($result !== false) {
    throw new RuntimeException('Acceptance check failed');
}
var_export($result);
