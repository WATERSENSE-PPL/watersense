<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Device;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_seeder_is_repeatable_and_provides_business_and_device(): void
    {
        $this->seed();
        $this->seed();

        $owner = User::where('email', 'usaha@watersense.test')->firstOrFail();
        $businessId = Business::where('owner_id', $owner->id)->value('id');

        $this->assertDatabaseHas('businesses', [
            'owner_id' => $owner->id,
            'name' => 'Usaha Demo',
        ]);
        $this->assertDatabaseHas('devices', [
            'business_id' => $businessId,
            'device_code' => 'WS-DEMO-01',
        ]);
        $this->assertDatabaseMissing('users', ['email' => 'teknisi@watersense.test']);
        $this->assertDatabaseHas('users', [
            'email' => 'teknisiops@watersense.test',
            'role' => 'teknisi_operasional',
        ]);
        $this->assertSame(3, User::count());
        $this->assertSame(1, Business::where('owner_id', $owner->id)->count());
        $this->assertSame(1, Device::where('device_code', 'WS-DEMO-01')->count());
    }

    public function test_legacy_technician_accounts_are_converted_to_operational_role(): void
    {
        DB::table('users')->insert([
            'name' => 'Teknisi Lama',
            'email' => 'teknisi-lama@watersense.test',
            'password' => 'password',
            'role' => 'teknisi',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $migration = require database_path('migrations/2026_11_22_000000_merge_technician_role_into_operational.php');
        $migration->up();

        $this->assertDatabaseHas('users', [
            'email' => 'teknisi-lama@watersense.test',
            'role' => 'teknisi_operasional',
        ]);
    }
}
