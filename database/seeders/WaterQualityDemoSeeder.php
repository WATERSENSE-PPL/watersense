<?php

namespace Database\Seeders;

use App\Enums\InstallationPoint;
use App\Models\Business;
use App\Models\Device;
use Illuminate\Database\Seeder;

/**
 * Data demo WAT-13: empat reaktor dengan status hijau, kuning, merah, dan tanpa data.
 * Aman dijalankan berulang. Hanya menyentuh perangkat berkode WS-RX-*.
 *
 *   php artisan db:seed --class=WaterQualityDemoSeeder
 */
class WaterQualityDemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(DatabaseSeeder::class);

        $businessId = Business::query()->value('id');

        $reaktor = [
            ['WS-RX-01', 'Reaktor EC 1', InstallationPoint::Treatment, ['ph' => 7.2, 'turbidity' => 12, 'tds' => 650]],
            ['WS-RX-02', 'Reaktor EC 2', InstallationPoint::Equalization, ['ph' => 9.4, 'turbidity' => 18, 'tds' => 900]],
            ['WS-RX-03', 'Reaktor EC 3', InstallationPoint::Treatment, ['ph' => 10.8, 'turbidity' => 62, 'tds' => 2100]],
            ['WS-RX-04', 'Reaktor EC 4', InstallationPoint::Outlet, null],
        ];

        foreach ($reaktor as [$kode, $nama, $titik, $bacaan]) {
            $device = Device::query()->updateOrCreate(
                ['device_code' => $kode],
                [
                    'business_id' => $businessId,
                    'name' => $nama,
                    'installation_point' => $titik,
                    'installed_at' => now()->toDateString(),
                    'status' => 'online',
                    'last_seen_at' => now(),
                ],
            );

            $device->sensorData()->delete();

            if ($bacaan !== null) {
                // quality_status sengaja tidak diisi: status dihitung saat ditampilkan.
                $device->sensorData()->create([
                    ...$bacaan,
                    'temperature' => 28.5,
                    'recorded_at' => now(),
                ]);
            }
        }
    }
}
