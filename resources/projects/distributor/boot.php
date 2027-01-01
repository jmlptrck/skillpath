<?php

use Campus\Desk;
use Campus\User;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Middleware;

$vendor = getenv('SKILLPATH_FILAMENT_AUTOLOAD');
if (! $vendor || ! is_file($vendor)) {
    throw new RuntimeException('Set SKILLPATH_FILAMENT_AUTOLOAD.');
}
require $vendor;
$settings = ['COMPOSER_VENDOR_DIR' => dirname($vendor), 'APP_ENV' => 'local', 'APP_DEBUG' => 'false', 'APP_KEY' => trim(file_get_contents(__DIR__.'/private/key')),
    'DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => __DIR__.'/private/work.sqlite', 'SESSION_DRIVER' => 'file', 'CACHE_STORE' => 'file',
    'SESSION_COOKIE' => 'distribution_'.substr(hash('sha256', __DIR__), 0, 12), 'QUEUE_CONNECTION' => 'sync', 'AUTH_MODEL' => User::class,
    'APP_URL' => 'http://127.0.0.1:8128', 'LOG_CHANNEL' => 'single', 'MAIL_MAILER' => 'array'];
foreach ($settings as $key => $value) {
    $_SERVER[$key] = $_ENV[$key] = $value;
}
require __DIR__.'/desk.php';

return Application::configure(basePath: __DIR__)->withRouting(web: __DIR__.'/web.php')->withProviders([Desk::class])
    ->withMiddleware(fn (Middleware $m) => $m->redirectGuestsTo('/desk/login'))->withExceptions(fn () => null)->create();
