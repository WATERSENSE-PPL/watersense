<?php

return [
    'types' => [
        'inlet' => [
            'label' => 'Bak Penampung Awal (Inlet)',
            'stage' => 'pre_treatment',
        ],
        'equalization' => [
            'label' => 'Bak Ekualisasi',
            'stage' => 'pre_treatment',
        ],
        'treatment' => [
            'label' => 'Bak Pengolahan (Elektrokoagulasi)',
            'stage' => 'ec',
        ],
        'outlet' => [
            'label' => 'Bak Outlet',
            'stage' => 'post_treatment',
        ],
    ],

    'stages' => [
        'pre_treatment' => 'Sebelum EC',
        'ec' => 'Proses EC',
        'post_treatment' => 'Setelah EC',
    ],

    'statuses' => [
        'active' => ['label' => 'Aktif', 'class' => 'bg-emerald-100 text-emerald-800'],
        'maintenance' => ['label' => 'Maintenance', 'class' => 'bg-amber-100 text-amber-800'],
        'inactive' => ['label' => 'Nonaktif', 'class' => 'bg-slate-200 text-slate-700'],
    ],
];
