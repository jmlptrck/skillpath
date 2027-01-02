<?php

use Illuminate\Http\Request;

if (PHP_SAPI !== 'cli-server' || ! preg_match('/^127\.0\.0\.1:\d+$/D', $_SERVER['HTTP_HOST'] ?? '')) {
    http_response_code(403);
    exit;
}
(require dirname(__DIR__).'/boot.php')->handleRequest(Request::capture());
