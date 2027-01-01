<?php

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

// CLI only. Keep credentials out of launcher and backup output.
if (PHP_SAPI !== 'cli') {
    exit(1);
}
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$connection = DB::connection();
if (! config('app.key') || $connection->getDriverName() !== 'sqlite' || ! is_file($connection->getDatabaseName())) {
    throw new RuntimeException('Check APP_KEY, DB_CONNECTION and SQLite file.');
}
if (($argv[1] ?? null) === 'sign') {
    echo hash_hmac('sha256', "skillpath-local-v1\n".stream_get_contents(STDIN), config('app.key'));
    exit;
}
$db = realpath($connection->getDatabaseName());
$installed = $connection->table('migrations')->pluck('migration')->all();
$missing = array_diff(array_map(fn ($name) => basename($name, '.php'), glob(database_path('migrations/*.php'))), $installed);
echo json_encode(['database' => $db, 'private' => config('filesystems.disks.local.root'), 'python' => config('practice.python'), 'analytics' => config('practice.analytics'),
    'pending' => array_values($missing), 'lessons' => $connection->getSchemaBuilder()->hasTable('lessons') ? $connection->table('lessons')->count() : 0,
    'queue' => config('queue.default'), 'cache' => config('cache.default')], JSON_THROW_ON_ERROR);
