<?php

// Local Coffee Shop Website · isolated reference for the changed requirement.
// Run from a practice folder with php C01.php "C:\path to SkillPath\vendor\autoload.php"
if (PHP_SAPI !== 'cli' || ! isset($argv[1]) || ! is_file($argv[1])) {
    exit(1);
}
require $argv[1];
date_default_timezone_set('Asia/Manila');

// Filter availability before rendering. A cached menu also works if publication invalidates the cache.
$rows = collect([['name' => 'Latte', 'available' => true, 'until' => '2027-03-01'], ['name' => 'Mocha', 'available' => false, 'until' => null], ['name' => 'Tea', 'available' => true, 'until' => '2026-12-31']]);
$result = $rows->filter(fn ($r) => $r['available'] && (! $r['until'] || $r['until'] >= '2027-01-10'))->pluck('name')->all();
if ($result !== ['Latte']) {
    throw new RuntimeException('Acceptance check failed');
}
var_export($result);
