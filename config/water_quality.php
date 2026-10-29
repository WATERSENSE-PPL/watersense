<?php

return [
    'thresholds' => [
        'ph' => [
            'min' => 6.0,
            'max' => 9.0,
            'critical_min' => 5.5,
            'critical_max' => 10.5,
        ],
        'turbidity' => [
            'warning' => 25,
            'critical' => 50,
        ],
        'tds' => [
            'warning' => 1000,
            'critical' => 2000,
        ],
    ],
];
