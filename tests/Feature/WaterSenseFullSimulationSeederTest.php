<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Device;
use App\Models\LabData;
use App\Models\LabDataSchedule;
use App\Models\Maintenance;
use App\Models\MaintenanceLog;
use App\Models\Tank;
use App\Models\User;
use App\Models\WarningLetter;
use Database\Seeders\WaterSenseFullSimulationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WaterSenseFullSimulationSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_full_simulation_seeder_provides_a_repeatable_connected_scenario(): void
    {
        $this->seed(WaterSenseFullSimulationSeeder::class);
        $this->seed(WaterSenseFullSimulationSeeder::class);

        $owner = User::query()->where('email', 'hassan@watersense.test')->firstOrFail();
        $business = Business::query()->where('owner_id', $owner->id)->firstOrFail();

        $this->assertSame(3, User::query()->count());
        $this->assertSame(1, Business::query()->count());
        $this->assertSame(4, Tank::query()->count());
        $this->assertSame(3, Device::query()->count());
        $this->assertGreaterThanOrEqual(2, LabData::query()->count());
        $this->assertGreaterThanOrEqual(3, LabDataSchedule::query()->count());
        $this->assertSame(1, Maintenance::query()->count());
        $this->assertSame(1, MaintenanceLog::query()->count());
        $this->assertSame(1, WarningLetter::query()->count());

        $this->assertDatabaseHas('devices', [
            'business_id' => $business->id,
            'name' => 'device-paris-hassan-outlet',
        ]);
        $this->assertDatabaseHas('lab_data_schedules', [
            'business_id' => $business->id,
            'frequency' => 'monthly',
            'status' => 'scheduled',
        ]);
        $this->assertSame(1, $owner->notifications()->count());
    }
}
