<?php

use Campus\User;
use Illuminate\Contracts\Console\Kernel;

if (PHP_SAPI !== 'cli' || is_file(__DIR__.'/private/work.sqlite')) {
    exit("Use a fresh folder for the exercise.\n");
}
if (! is_file((string) getenv('SKILLPATH_FILAMENT_AUTOLOAD'))) {
    exit("Set SKILLPATH_FILAMENT_AUTOLOAD first.\n");
}
echo 'New administrator passphrase (visible, 12 to 72 bytes) > ';
$password = rtrim((string) fgets(STDIN), "\r\n");
if (strlen($password) < 12 || strlen($password) > 72) {
    exit("Check passphrase length.\n");
}
foreach (['private', 'bootstrap/cache', 'storage/framework/sessions', 'storage/framework/views', 'storage/framework/cache/data', 'storage/logs', 'resources/views', 'app'] as $path) {
    if (! is_dir(__DIR__.'/'.$path)) {
        mkdir(__DIR__.'/'.$path, 0700, true);
    }
}
file_put_contents(__DIR__.'/private/key', 'base64:'.base64_encode(random_bytes(32)));
fclose(fopen(__DIR__.'/private/work.sqlite', 'x'));
$app = require __DIR__.'/boot.php';
$app->make(Kernel::class)->bootstrap();
if (realpath(DB::connection()->getDatabaseName()) !== realpath(__DIR__.'/private/work.sqlite')) {
    throw new LogicException('Unexpected connection');
}
DB::transaction(function () use ($password) {
    DB::getPdo()->exec(file_get_contents(__DIR__.'/schema.sql'));
    User::create(['name' => 'Administrator', 'email' => 'admin@example.test', 'role' => 'admin', 'password' => $password]);
    DB::table('receipts')->insert(['number' => 'R01', 'product_id' => 1, 'user_id' => 1, 'qty' => 7, 'received_on' => '2026-12-01']);
    DB::table('receipts')->insert(['number' => 'R02', 'product_id' => 2, 'user_id' => 1, 'qty' => 3, 'received_on' => '2026-12-02']);
});
if (Artisan::call('filament:assets') !== 0) {
    throw new RuntimeException(Artisan::output());
}
echo "Installed admin@example.test on the private exercise database.\n";
