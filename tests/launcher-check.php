<?php

use Illuminate\Contracts\Console\Kernel;

require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (! $app->environment('testing') || ! str_contains(getenv('DB_DATABASE'), 'test launcher ') || realpath(DB::connection()->getDatabaseName()) !== realpath(getenv('DB_DATABASE'))) {
    exit(2);
}
