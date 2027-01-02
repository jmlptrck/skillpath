<?php

// Filament Administration Dashboard · isolated reference for the changed requirement.
// Run from a practice folder with php C14.php "C:\path to SkillPath\vendor\autoload.php"
if (PHP_SAPI !== 'cli' || ! isset($argv[1]) || ! is_file($argv[1])) {
    exit(1);
}
require $argv[1];
date_default_timezone_set('Asia/Manila');

// Share a scoped query between widgets and tables and authorize record actions separately. Tenant-scoped panels can centralize branch isolation.
$rows = collect([['branch' => 5, 'date' => '2027-01-02', 'net' => 700], ['branch' => 4, 'date' => '2027-01-02', 'net' => 500], ['branch' => 5, 'date' => '2027-01-01', 'net' => 400]]);
$result = $rows->where('branch', 5)->where('date', '>=', '2027-01-02')->sum('net');
if ($result !== 700) {
    throw new RuntimeException('Acceptance check failed');
}
var_export($result);
