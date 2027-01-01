<?php

return [
    'analytics' => env('SKILLPATH_ANALYTICS', storage_path('app/course-venv/'.(PHP_OS_FAMILY === 'Windows' ? 'Scripts/python.exe' : 'bin/python'))),
    'cache_bytes' => (int) env('PRACTICE_CACHE_BYTES', 64 * 1024 * 1024),
    'python' => env('PRACTICE_PYTHON', storage_path('app/practice-venv/'.(PHP_OS_FAMILY === 'Windows' ? 'Scripts/python.exe' : 'bin/python'))),
];
