<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Device;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
        $this->assertSame(4, User::count());
        $this->assertSame(1, Business::where('owner_id', $owner->id)->count());
        $this->assertSame(1, Device::where('device_code', 'WS-DEMO-01')->count());
    }
}
