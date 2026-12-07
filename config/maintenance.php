<?php

return [
    // WAT-21: berapa jam sebelum jadwal perawatan pengingat dikirim ke Teknisi Operasional.
    'reminder_lead_hours' => (int) env('MAINTENANCE_REMINDER_LEAD_HOURS', 24),
];
