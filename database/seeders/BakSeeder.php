<?php

namespace Database\Seeders;

use App\Enums\InstallationPoint;
use App\Models\Business;
use App\Models\Tank;
use Illuminate\Database\Seeder;

class BakSeeder extends Seeder
{
    public function run(): void
    {
        $business = Business::query()->where('name', 'Usaha Demo')->firstOrFail();

        $definitions = [
            [InstallationPoint::Inlet, 'Bak Penampung Awal', 'BAK-INLET-01', 1000, 1],
            [InstallationPoint::Equalization, 'Bak Ekualisasi', 'BAK-EQ-01', 800, 2],
            [InstallationPoint::Treatment, 'Bak Pengolahan Elektrokoagulasi', 'BAK-EC-01', 500, 3],
            [InstallationPoint::Outlet, 'Bak Outlet', 'BAK-OUT-01', 600, 4],
        ];

        foreach ($definitions as [$type, $name, $code, $capacity, $sequence]) {
            $tank = Tank::query()->firstOrCreate(
                ['business_id' => $business->id, 'type' => $type],
                [
                    'name' => $name,
                    'sequence' => $sequence,
                    'code' => $code,
                    'capacity_liters' => $capacity,
                    'location' => $business->name,
                    'status' => 'active',
                ],
            );

            $updates = [];
            if ($tank->code !== null && preg_match('/^BAK-\d+$/', $tank->code) === 1) {
                $updates['code'] = $code;
            }
            if ($tank->capacity_liters === null) {
                $updates['capacity_liters'] = $capacity;
            }
            if ($tank->location === null) {
                $updates['location'] = $business->name;
            }
            if ($updates !== []) {
                $tank->update($updates);
            }
        }
    }
}
