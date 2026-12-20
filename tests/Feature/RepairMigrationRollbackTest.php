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
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class RepairMigrationRollbackTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function maintenanceColumn(string $name): array
    {
        return collect(Schema::getColumns('maintenances'))->firstWhere('name', $name);
    }

    public function test_down_migrasi_wat_22_memulihkan_enum_dan_not_null_tank_id(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-16 08:00:00', 'Asia/Jakarta'));

        $owner = User::factory()->create(['role' => Role::PelakuUsaha]);
        $teknisi = User::factory()->create(['role' => Role::TeknisiOperasional]);
        $business = Business::factory()->create(['owner_id' => $owner->id]);
        $tank = Tank::forPoint($business->id, InstallationPoint::Outlet);
        $device = Device::factory()->create([
            'business_id' => $business->id,
            'tank_id' => $tank->id,
        ]);

        $repair = Maintenance::query()->create([
            'device_id' => $device->id,
            'tank_id' => null,
            'type' => Maintenance::TYPE_REPAIR,
            'title' => 'Perbaikan rollback',
            'notes' => 'Data dengan status yang hanya ada di WAT-22.',
            'scheduled_at' => Carbon::parse('2026-12-18 09:00', 'Asia/Jakarta'),
            'end_at' => Carbon::parse('2026-12-18 11:00', 'Asia/Jakarta'),
            'approval_status' => Maintenance::APPROVAL_RESCHEDULE_PROPOSED,
            'proposed_scheduled_at' => Carbon::parse('2026-12-19 09:00', 'Asia/Jakarta'),
            'status' => Maintenance::STATUS_SCHEDULED,
            'created_by' => $teknisi->id,
        ]);

        $this->assertTrue($this->maintenanceColumn('tank_id')['nullable']);

        $migration = require database_path('migrations/2026_12_16_100000_add_approval_workflow_fields_to_maintenances_table.php');
        $migration->down();

        $this->assertSame('pending', DB::table('maintenances')->where('id', $repair->id)->value('approval_status'));
        $this->assertSame($tank->id, (int) DB::table('maintenances')->where('id', $repair->id)->value('tank_id'));
        $this->assertFalse($this->maintenanceColumn('tank_id')['nullable']);
        $this->assertFalse(Schema::hasColumn('maintenances', 'status_history'));
    }

    public function test_down_migrasi_repair_fields_aman_diulang(): void
    {
        $migration = require database_path('migrations/2026_12_16_000000_add_repair_fields_to_maintenances_table.php');

        $migration->down();
        $migration->down();

        $this->assertFalse(Schema::hasColumn('maintenances', 'device_id'));
        $this->assertFalse(Schema::hasColumn('maintenances', 'end_at'));

        $migration->up();

        $this->assertTrue(Schema::hasColumn('maintenances', 'device_id'));
        $this->assertTrue(Schema::hasColumn('maintenances', 'end_at'));
    }
}
