<?php

// Trusted, local CLI lessons only. Do not load the site's bootstrap, routes or .env.
use Illuminate\Config\Repository;
use Illuminate\Database\DatabaseServiceProvider;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Facade;
use Illuminate\Translation\TranslationServiceProvider;
use Illuminate\Validation\ValidationServiceProvider;
use Illuminate\View\ViewServiceProvider;

if (PHP_SAPI !== 'cli') {
    throw new RuntimeException('Run this exercise from PowerShell.');
}

$root = dirname(__DIR__, 4);
require getenv('SKILLPATH_FILAMENT_AUTOLOAD') ?: $root.'/vendor/autoload.php';
$app = new Application($root);
$app->instance('config', new Repository([
    'app' => ['env' => 'testing', 'url' => 'http://localhost', 'locale' => 'en'],
    'view' => ['paths' => [getcwd()], 'compiled' => getcwd(), 'cache' => false],
    'database' => [
        'default' => 'sqlite',
        'connections' => ['sqlite' => ['driver' => 'sqlite', 'database' => ':memory:', 'foreign_key_constraints' => true]],
    ],
]));
$app->instance('files', new Filesystem);
$app->instance('request', Request::create('/'));
Facade::setFacadeApplication($app);
$app->register(ViewServiceProvider::class);
$app->register(DatabaseServiceProvider::class);
$app->register(TranslationServiceProvider::class);
$app->register(ValidationServiceProvider::class);
$app->boot();
$router = $app['router'];
