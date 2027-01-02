<?php

// Boarding House Management System · isolated reference for the changed requirement.
// Run from a practice folder with php C11.php "C:\path to SkillPath\vendor\autoload.php"
if (PHP_SAPI !== 'cli' || ! isset($argv[1]) || ! is_file($argv[1])) {
    exit(1);
}
require $argv[1];
date_default_timezone_set('Asia/Manila');

// Sum signed ledger rows per lease and keep negative balances as credits. An allocation table suits invoice-specific receipts.
$rows = collect([['lease' => 7, 'centavos' => 500000], ['lease' => 7, 'centavos' => -200000], ['lease' => 7, 'centavos' => -310000], ['lease' => 8, 'centavos' => 10000]]);
$result = $rows->where('lease', 7)->sum('centavos');
if ($result !== -10000) {
    throw new RuntimeException('Acceptance check failed');
}
var_export($result);
