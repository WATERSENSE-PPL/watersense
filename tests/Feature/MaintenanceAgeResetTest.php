<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Device;
use App\Models\MaintenanceLog;
use App\Models\User;
use App\Services\DeviceMaintenanceStatusService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class MaintenanceAgeResetTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_riwayat_perawatan_terbaru_mengreset_usia_perangkat(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-16 10:00:00', 'Asia/Jakarta'));

        $device = Device::factory()->create([
            'installed_at' => now()->subDays(200)->toDateString(),
        ]);

        MaintenanceLog::factory()->create([
            'device_id' => $device->id,
            'performed_at' => now()->subDays(5)->toDateString(),
            'result' => MaintenanceLog::RESULT_COMPLETED,
        ]);

        $result = app(DeviceMaintenanceStatusService::class)->evaluate($device);

        $this->assertSame(DeviceMaintenanceStatusService::STATUS_NOT_DUE, $result['status']);
        $this->assertSame(5, $result['age_days']);
        $this->assertSame('inspection', $result['reference_source']);
        $this->assertFalse($result['needs_repair']);
    }

    public function test_log_sebelum_tanggal_pemasangan_diabaikan(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-16 10:00:00', 'Asia/Jakarta'));

        $device = Device::factory()->create([
            'installed_at' => now()->subDays(10)->toDateString(),
        ]);

        MaintenanceLog::factory()->create([
            'device_id' => $device->id,
            'performed_at' => now()->subDays(100)->toDateString(),
            'result' => MaintenanceLog::RESULT_COMPLETED,
        ]);

        $result = app(DeviceMaintenanceStatusService::class)->evaluate($device);

        $this->assertSame(10, $result['age_days']);
        $this->assertSame('installation', $result['reference_source']);
        $this->assertNull($result['inspection_date']);
        $this->assertNull($result['inspection_result']);
    }

    public function test_hasil_sebagian_menandai_perlu_tindak_lanjut(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-16 10:00:00', 'Asia/Jakarta'));

        $device = Device::factory()->create([
            'installed_at' => now()->subDays(200)->toDateString(),
        ]);

        MaintenanceLog::factory()->create([
            'device_id' => $device->id,
            'performed_at' => now()->toDateString(),
            'result' => MaintenanceLog::RESULT_PARTIAL,
        ]);

        $result = app(DeviceMaintenanceStatusService::class)->evaluate($device);

        $this->assertSame(DeviceMaintenanceStatusService::STATUS_NOT_DUE, $result['status']);
        $this->assertTrue($result['needs_repair']);
        $this->assertSame('Perlu tindak lanjut', $result['repair_label']);
    }

    public function test_hasil_perlu_tindak_lanjut_menandai_perlu_perbaikan(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-16 10:00:00', 'Asia/Jakarta'));

        $device = Device::factory()->create([
            'installed_at' => now()->subDays(200)->toDateString(),
        ]);

        MaintenanceLog::factory()->create([
            'device_id' => $device->id,
            'performed_at' => now()->toDateString(),
            'result' => MaintenanceLog::RESULT_NEEDS_FOLLOW_UP,
        ]);

        $result = app(DeviceMaintenanceStatusService::class)->evaluate($device);

        $this->assertTrue($result['needs_repair']);
        $this->assertSame('Perlu tindak lanjut', $result['repair_label']);
    }

    public function test_inventaris_menampilkan_label_hasil_inspeksi_dan_halaman_kosong(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-16 10:00:00', 'Asia/Jakarta'));

        $device = Device::factory()->create([
            'installed_at' => now()->subDays(200)->toDateString(),
        ]);

        MaintenanceLog::factory()->create([
            'device_id' => $device->id,
            'performed_at' => now()->toDateString(),
            'result' => MaintenanceLog::RESULT_PARTIAL,
        ]);

        Device::factory()->count(14)->create([
            'installed_at' => now()->subDays(10)->toDateString(),
        ]);

        $teknisi = User::factory()->create(['role' => Role::TeknisiOperasional]);

        $this->actingAs($teknisi)
            ->get(route('teknisi.inventaris.index'))
            ->assertOk()
            ->assertSee('Perlu tindak lanjut');

        $this->actingAs($teknisi)
            ->get(route('teknisi.inventaris.index', ['page' => 2]))
            ->assertOk()
            ->assertSee('Halaman tidak ditemukan');
    }
}
