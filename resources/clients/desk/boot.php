<?php

use Illuminate\Config\Repository;
use Illuminate\Database\DatabaseServiceProvider;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Facade;
use Illuminate\View\ViewServiceProvider;

if (! in_array(PHP_SAPI, ['cli', 'cli-server'], true)) {
    exit(1);
}
require getenv('CAPSTONE_AUTOLOAD') ?: __DIR__.'/vendor/autoload.php';
date_default_timezone_set('Asia/Manila');
$brief = json_decode(file_get_contents(__DIR__.'/brief.json'), true, flags: JSON_THROW_ON_ERROR);
$app = new Application(__DIR__);
$app->instance('config', new Repository([
    'app' => ['env' => 'local', 'locale' => 'en', 'url' => 'http://127.0.0.1'],
    'view' => ['paths' => [__DIR__], 'compiled' => __DIR__.'/private/views', 'cache' => true],
    'database' => ['default' => 'demo', 'connections' => ['demo' => [
        'driver' => 'sqlite', 'database' => __DIR__.'/private/demo.sqlite',
        'foreign_key_constraints' => true, 'busy_timeout' => 3000, 'transaction_mode' => 'IMMEDIATE',
    ]]],
]));
$app->instance('files', new Filesystem);
$app->instance('request', Request::capture());
Facade::setFacadeApplication($app);
$app->register(ViewServiceProvider::class);
$app->register(DatabaseServiceProvider::class);
$app->boot();
$db = $app['db']->connection();
$request = $app['request'];
require __DIR__.'/Desk.php';
require __DIR__.'/workflow.php';
