<?php

return [
    // Pembacaan terakhir yang lebih lama dari ini ditandai usang di halaman status reaktor (WAT-13).
    'stale_after_minutes' => 30,

    // Baku mutu air limbah untuk laporan kepatuhan (PBI #23). Nilai demo,
    // mengacu angka umum air limbah domestik; tidak divalidasi secara hukum.
    'quality_standards' => [
        'ph' => ['min' => 6.0, 'max' => 9.0],
        'bod' => ['max' => 30],
        'cod' => ['max' => 100],
        'tss' => ['max' => 30],
        'oil_grease' => ['max' => 5],
    ],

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
