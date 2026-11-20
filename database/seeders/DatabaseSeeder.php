<?php

namespace Database\Seeders;

use App\Enums\InstallationPoint;
use App\Enums\Role;
use App\Models\Area;
use App\Models\Business;
use App\Models\Device;
use App\Models\User;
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

        $area = Area::firstOrCreate(['name' => 'Kawasan Demo']);
        User::where('email', 'pengawas@watersense.test')->firstOrFail()
            ->areas()->syncWithoutDetaching([$area->id]);

        $owner = User::where('email', 'usaha@watersense.test')->firstOrFail();
        $business = Business::firstOrCreate(
            ['owner_id' => $owner->id, 'name' => 'Usaha Demo'],
            ['area_id' => $area->id],
        );

        Device::firstOrCreate(
            ['device_code' => 'WS-DEMO-01'],
            ['business_id' => $business->id, 'installation_point' => InstallationPoint::Outlet, 'status' => 'online'],
        );
    }
}
