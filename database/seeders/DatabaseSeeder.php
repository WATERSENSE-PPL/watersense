<?php

namespace Database\Seeders;

use App\Enums\Role;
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
            User::create([
                'name' => $name,
                'email' => $email,
                'password' => 'password',
                'role' => $role,
            ]);
        }
    }
}
