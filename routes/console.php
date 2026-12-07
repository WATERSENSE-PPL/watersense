<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// WAT-5: tandai perangkat yang berhenti mengirim data sebagai offline.
Schedule::command('devices:sync-status')->everyMinute();

// WAT-21: kirim pengingat jadwal perawatan bak yang akan jatuh tempo.
Schedule::command('maintenances:send-reminders')->everyFiveMinutes();
