<?php

return [
    // Perangkat dianggap offline jika tidak mengirim data lebih lama dari ini (WAT-5).
    // Interval kirim perangkat sebaiknya jauh lebih pendek dari batas ini.
    'offline_after_minutes' => (int) env('DEVICE_OFFLINE_AFTER_MINUTES', 5),
];
