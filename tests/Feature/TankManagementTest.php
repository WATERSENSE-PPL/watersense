<?php

namespace Tests\Feature;

use App\Enums\InstallationPoint;
use App\Enums\Role;
use App\Models\Business;
use App\Models\Device;
use App\Models\Maintenance;
use App\Models\Tank;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TankManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_technicians_can_manage_tanks(): void
    {
        $owner = User::factory()->create(['role' => Role::PelakuUsaha]);

        $this->actingAs($owner)
            ->get(route('teknisi.bak.index'))
            ->assertForbidden();
    }

    public function test_technician_can_create_and_update_tank_metadata(): void
    {
        $technician = User::factory()->create(['role' => Role::TeknisiOperasional]);
        $business = Business::factory()->create();

        $this->actingAs($technician)
            ->post(route('teknisi.bak.store'), [
                'business_id' => $business->id,
                'code' => 'BAK-EQ-TEST',
                'name' => 'Bak Ekualisasi',
                'type' => InstallationPoint::Equalization->value,
                'capacity_liters' => 800,
                'location' => 'Area dapur',
                'status' => 'active',
                'notes' => 'Catatan bak',
            ])
            ->assertRedirect(route('teknisi.bak.index'));

        $tank = Tank::query()->where('code', 'BAK-EQ-TEST')->firstOrFail();
        $this->assertSame($business->id, $tank->business_id);
        $this->assertSame('pre_treatment', $tank->stage);
        $this->assertSame('Bak Ekualisasi', $tank->type_label);

        $this->actingAs($technician)
            ->put(route('teknisi.bak.update', $tank), [
                'code' => 'BAK-EQ-UPDATED',
                'name' => 'Bak Penyeimbang',
                'type' => InstallationPoint::Equalization->value,
                'capacity_liters' => 900,
                'location' => 'Area belakang',
                'status' => 'maintenance',
                'notes' => '',
            ])
            ->assertRedirect(route('teknisi.bak.index'));

        $this->assertDatabaseHas('tanks', [
            'id' => $tank->id,
            'code' => 'BAK-EQ-UPDATED',
            'name' => 'Bak Penyeimbang',
            'status' => 'maintenance',
        ]);
    }

    public function test_duplicate_code_and_negative_capacity_are_rejected(): void
    {
        $technician = User::factory()->create(['role' => Role::TeknisiOperasional]);
        $business = Business::factory()->create();
        $existing = Tank::forPoint($business->id, InstallationPoint::Inlet);
        $existing->update(['code' => 'BAK-DUPLICATE']);

        $this->actingAs($technician)
            ->from(route('teknisi.bak.create'))
            ->post(route('teknisi.bak.store'), [
                'business_id' => $business->id,
                'code' => 'BAK-DUPLICATE',
                'name' => 'Bak Baru',
                'type' => InstallationPoint::Outlet->value,
                'capacity_liters' => -1,
                'status' => 'active',
            ])
            ->assertRedirect(route('teknisi.bak.create'))
            ->assertSessionHasErrors(['code', 'capacity_liters']);
    }

    public function test_tanks_created_for_device_registration_get_management_defaults(): void
    {
        $business = Business::factory()->create();

        $tank = Tank::forPoint($business->id, InstallationPoint::Equalization);

        $this->assertSame("BAK-{$business->id}-EQUALIZATION", $tank->code);
        $this->assertSame('active', $tank->status);
    }

    public function test_a_tank_in_use_cannot_be_deleted(): void
    {
        $technician = User::factory()->create(['role' => Role::TeknisiOperasional]);
        $business = Business::factory()->create();
        $tank = Tank::forPoint($business->id, InstallationPoint::Inlet);
        $tank->update(['code' => 'BAK-IN-USED']);
        Device::factory()->create([
            'business_id' => $business->id,
            'tank_id' => $tank->id,
        ]);

        $this->actingAs($technician)
            ->delete(route('teknisi.bak.destroy', $tank))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseHas('tanks', ['id' => $tank->id]);
    }

    public function test_tank_with_a_cleaning_schedule_cannot_be_deleted(): void
    {
        $technician = User::factory()->create(['role' => Role::TeknisiOperasional]);
        $business = Business::factory()->create();
        $tank = Tank::forPoint($business->id, InstallationPoint::Inlet);
        $tank->update(['code' => 'BAK-IN-SCHEDULED']);
        Maintenance::query()->create([
            'tank_id' => $tank->id,
            'type' => 'cleaning',
            'title' => 'Pembersihan bak',
            'scheduled_at' => now()->addDay(),
            'cycle_days' => 30,
            'created_by' => $technician->id,
        ]);

        $this->actingAs($technician)
            ->delete(route('teknisi.bak.destroy', $tank))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseHas('tanks', ['id' => $tank->id]);
    }
}
