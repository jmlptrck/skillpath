<?php

return [
    'reviewer' => (int) env('CODING_REVIEWER_ID', 0),
    'timezone' => 'Asia/Manila',
    'scores' => 5,
    'minimum' => 3,
    'intervals' => [1, 3, 7, 14],
    'target' => 80,
];
