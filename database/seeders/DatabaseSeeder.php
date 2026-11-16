<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Business;
use App\Models\Device;
use App\Models\Incident;
use App\Models\User;
use App\Notifications\AnomalyAlarmNotification;
use App\Notifications\AnomalyWarningNotification;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $akun = [
            ['Pelaku Usaha Demo', 'usaha@watersense.test', Role::PelakuUsaha],
            ['Teknisi Demo', 'teknisi@watersense.test', Role::Teknisi],
            ['Teknisi Operasional Demo', 'teknisiops@watersense.test', Role::TeknisiOperasional],
            ['Pengawas Demo', 'pengawas@watersense.test', Role::PengawasKawasan],
        ];

        foreach ($akun as [$name, $email, $role]) {
            User::firstOrCreate(
                ['email' => $email],
                ['name' => $name, 'password' => 'password', 'role' => $role],
            );
        }

        $owner = User::where('email', 'usaha@watersense.test')->firstOrFail();
        $business = Business::firstOrCreate(
            ['owner_id' => $owner->id, 'name' => 'Usaha Demo'],
            ['area_code' => 'DEMO'],
        );

        Device::firstOrCreate(
            ['device_code' => 'WS-DEMO-01'],
            ['business_id' => $business->id, 'status' => 'online'],
        );

        // Contoh insiden + notifikasinya, agar halaman insiden dan
        // /notifications langsung terisi pada demo (repeatable: dibuat hanya bila belum ada).
        $device = Device::where('device_code', 'WS-DEMO-01')->firstOrFail();

        $incident = Incident::firstOrCreate(
            ['device_id' => $device->id, 'parameter' => 'ph', 'status' => 'open'],
            [
                'business_id' => $business->id,
                'sensor_data_id' => null,
                'value' => 10.5,
                'threshold' => 8.5,
                'severity' => 'critical',
            ],
        );

        if (! $incident->wasRecentlyCreated) {
            return;
        }

        $alarm = new AnomalyAlarmNotification($incident);
        foreach (User::where('role', Role::TeknisiOperasional)->get() as $teknisi) {
            $teknisi->notify($alarm);
        }

        $owner->notify(new AnomalyWarningNotification($incident));
    }
}
