<?php

return [
    'python' => env('PRACTICE_PYTHON', storage_path('app/practice-venv/'.(PHP_OS_FAMILY === 'Windows' ? 'Scripts/python.exe' : 'bin/python'))),
];
