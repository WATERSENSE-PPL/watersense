<?php

namespace Tests\Feature;

use App\Enums\InstallationPoint;
use App\Enums\Role;
use App\Models\Business;
use App\Models\Device;
use App\Models\SensorData;
use App\Models\Tank;
use App\Models\User;
use App\Services\SensorHistoryService;
use App\Support\SensorHistoryFilter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TankFeatureIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_cleaning_schedule_lists_only_active_tanks(): void
    {
        $technician = User::factory()->create(['role' => Role::TeknisiOperasional]);
        $business = Business::factory()->create();
        $active = Tank::forPoint($business->id, InstallationPoint::Inlet);
        $active->update(['code' => 'BAK-ACTIVE']);
        $inactive = Tank::forPoint($business->id, InstallationPoint::Outlet);
        $inactive->update(['code' => 'BAK-INACTIVE', 'status' => 'inactive']);

        $this->actingAs($technician)
            ->get(route('teknisi.jadwal-pembersihan.index'))
            ->assertOk()
            ->assertSee('BAK-ACTIVE')
            ->assertDontSee('BAK-INACTIVE');

        $this->actingAs($technician)
            ->post(route('teknisi.jadwal-pembersihan.store'), [
                'business_id' => $business->id,
                'tank_id' => $inactive->id,
                'scheduled_at' => now()->addWeek()->format('Y-m-d\TH:i'),
                'cycle_days' => 30,
            ])
            ->assertSessionHasErrors('tank_id');
    }

    public function test_live_monitoring_groups_devices_by_tank_and_filters_bak(): void
    {
        $technician = User::factory()->create(['role' => Role::TeknisiOperasional]);
        $business = Business::factory()->create();
        $tank = Tank::forPoint($business->id, InstallationPoint::Inlet);
        $tank->update(['code' => 'BAK-MONITOR']);
        $attached = Device::factory()->create([
            'business_id' => $business->id,
            'tank_id' => $tank->id,
            'device_code' => 'WS-ATTACHED',
        ]);
        Device::factory()->create([
            'business_id' => $business->id,
            'installation_point' => null,
            'tank_id' => null,
            'device_code' => 'WS-UNASSIGNED',
        ]);
        SensorData::factory()->create(['device_id' => $attached->id, 'ph' => 7.1]);

        $this->actingAs($technician)
            ->get(route('teknisi.ec.monitor'))
            ->assertOk()
            ->assertSee('Bak Penampung Awal')
            ->assertSee('Belum dipasang ke bak')
            ->assertSee('WS-ATTACHED')
            ->assertSee('WS-UNASSIGNED');

        $payload = $this->actingAs($technician)
            ->getJson(route('teknisi.ec.latest', ['tank_id' => $tank->id]))
            ->assertOk()
            ->json('html');

        $this->assertStringContainsString('WS-ATTACHED', $payload);
        $this->assertStringNotContainsString('WS-UNASSIGNED', $payload);
    }

    public function test_history_filter_and_trend_are_scoped_to_tank_stage(): void
    {
        $technician = User::factory()->create(['role' => Role::TeknisiOperasional]);
        $business = Business::factory()->create();
        $inlet = Tank::forPoint($business->id, InstallationPoint::Inlet);
        $outlet = Tank::forPoint($business->id, InstallationPoint::Outlet);
        $inletDevice = Device::factory()->create(['business_id' => $business->id, 'tank_id' => $inlet->id]);
        $outletDevice = Device::factory()->create(['business_id' => $business->id, 'tank_id' => $outlet->id]);
        SensorData::factory()->create([
            'device_id' => $inletDevice->id,
            'turbidity' => 20,
            'recorded_at' => now()->startOfHour(),
        ]);
        SensorData::factory()->create([
            'device_id' => $outletDevice->id,
            'turbidity' => 5,
            'recorded_at' => now()->startOfHour()->addMinutes(1),
        ]);

        $this->actingAs($technician)
            ->get(route('teknisi.histori.index', [
                'business_id' => $business->id,
                'tank_id' => $inlet->id,
                'stage' => 'pre_treatment',
            ]))
            ->assertOk()
            ->assertSee($inlet->name)
            ->assertSee($inletDevice->device_code)
            ->assertDontSee($outletDevice->device_code);

        $trend = app(SensorHistoryService::class)->trend(
            new SensorHistoryFilter(now()->startOfDay(), now()->endOfDay(), $business->id, null, 'post_treatment'),
            'turbidity',
        );

        $this->assertCount(1, $trend['series']);
        $this->assertSame('Setelah EC', $trend['series'][0]['label']);
        $this->assertSame([5.0], $trend['series'][0]['data']);
    }

    public function test_history_business_filter_scopes_readings_and_bak_filter_to_that_business(): void
    {
        $technician = User::factory()->create(['role' => Role::TeknisiOperasional]);
        $business = Business::factory()->create();
        $otherBusiness = Business::factory()->create();
        $tank = Tank::forPoint($business->id, InstallationPoint::Inlet);
        $otherTank = Tank::forPoint($otherBusiness->id, InstallationPoint::Inlet);
        $device = Device::factory()->create([
            'business_id' => $business->id,
            'tank_id' => $tank->id,
            'device_code' => 'WS-HISTORY-OWN',
        ]);
        $otherDevice = Device::factory()->create([
            'business_id' => $otherBusiness->id,
            'tank_id' => $otherTank->id,
            'device_code' => 'WS-HISTORY-OTHER',
        ]);
        SensorData::factory()->create(['device_id' => $device->id, 'turbidity' => 12]);
        SensorData::factory()->create(['device_id' => $otherDevice->id, 'turbidity' => 99]);

        $this->actingAs($technician)
            ->get(route('teknisi.histori.index', ['business_id' => $business->id]))
            ->assertOk()
            ->assertSee('WS-HISTORY-OWN')
            ->assertDontSee('WS-HISTORY-OTHER')
            ->assertSee('id="history-business"', false)
            ->assertSee('id="history-tank"', false)
            ->assertSee('data-depends-on="'.$tank->business_id.'"', false);

        $this->actingAs($technician)
            ->from(route('teknisi.histori.index'))
            ->get(route('teknisi.histori.index', [
                'business_id' => $business->id,
                'tank_id' => $otherTank->id,
            ]))
            ->assertRedirect(route('teknisi.histori.index'))
            ->assertSessionHasErrors('tank_id');
    }

    public function test_business_guide_only_shows_owned_tanks_and_uses_configured_quality_limits(): void
    {
        $owner = User::factory()->create(['role' => Role::PelakuUsaha]);
        $otherOwner = User::factory()->create(['role' => Role::PelakuUsaha]);
        $business = Business::factory()->create(['owner_id' => $owner->id]);
        $otherBusiness = Business::factory()->create(['owner_id' => $otherOwner->id]);
        $tank = Tank::forPoint($business->id, InstallationPoint::Outlet);
        $tank->update(['code' => 'BAK-OWNED']);
        $otherTank = Tank::forPoint($otherBusiness->id, InstallationPoint::Outlet);
        $otherTank->update(['code' => 'BAK-PRIVATE']);
        $device = Device::factory()->create([
            'business_id' => $business->id,
            'tank_id' => $tank->id,
        ]);
        SensorData::factory()->create([
            'device_id' => $device->id,
            'ph' => 10.2,
            'recorded_at' => now(),
        ]);

        $this->actingAs($owner)
            ->get(route('usaha.panduan.index', ['tab' => 'bak', 'bak' => $tank->id]))
            ->assertOk()
            ->assertSee('BAK-OWNED')
            ->assertDontSee('BAK-PRIVATE')
            ->assertSee('Di luar batas')
            ->assertSee('6 - 9');
    }
}
