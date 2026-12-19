<?php

namespace Tests\Unit;

use App\Models\Device;
use App\Models\MaintenanceLog;
use App\Services\DeviceMaintenanceStatusService;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DeviceMaintenanceStatusServiceTest extends TestCase
{
    public function test_mengembalikan_belum_ada_data_ketika_tanggal_acuan_kosong(): void
    {
        $service = new DeviceMaintenanceStatusService;
        $device = new Device(['installed_at' => null]);

        $result = $service->evaluate($device, Carbon::parse('2026-12-16 10:00:00', 'Asia/Jakarta'));

        $this->assertSame(DeviceMaintenanceStatusService::STATUS_NO_DATA, $result['status']);
        $this->assertNull($result['age_days']);
        $this->assertNull($result['reference_date']);
        $this->assertNull($result['reference_source']);
        $this->assertFalse($result['needs_repair']);
    }

    public function test_batas_usia_pemeliharaan_berdasarkan_tanggal_pemasangan(): void
    {
        $service = new DeviceMaintenanceStatusService;
        $now = Carbon::parse('2026-12-16 21:00:00', 'Asia/Jakarta');

        $kasus = [
            0 => DeviceMaintenanceStatusService::STATUS_NOT_DUE,
            59 => DeviceMaintenanceStatusService::STATUS_NOT_DUE,
            60 => DeviceMaintenanceStatusService::STATUS_REVIEW,
            61 => DeviceMaintenanceStatusService::STATUS_REVIEW,
            179 => DeviceMaintenanceStatusService::STATUS_REVIEW,
            180 => DeviceMaintenanceStatusService::STATUS_INSPECT,
            181 => DeviceMaintenanceStatusService::STATUS_INSPECT,
            240 => DeviceMaintenanceStatusService::STATUS_INSPECT,
        ];

        foreach ($kasus as $umurHari => $expectedStatus) {
            $device = new Device([
                'installed_at' => $now->copy()->subDays($umurHari)->toDateString(),
            ]);

            $result = $service->evaluate($device, $now);

            $this->assertSame($expectedStatus, $result['status'], "Gagal untuk usia {$umurHari} hari");
            $this->assertSame($umurHari, $result['age_days']);
            $this->assertSame('installation', $result['reference_source']);
            $this->assertFalse($result['needs_repair']);
        }
    }

    public function test_tanggal_inspeksi_terakhir_menjadi_acuan_jika_tersedia(): void
    {
        $service = new DeviceMaintenanceStatusService;
        $now = Carbon::parse('2026-12-16 12:00:00', 'Asia/Jakarta');

        $device = new Device([
            'installed_at' => $now->copy()->subDays(200)->toDateString(),
        ]);

        $result = $service->evaluate($device, $now, [
            'date' => $now->copy()->subDays(30)->toDateString(),
            'result' => 'Baik',
            'needs_repair' => false,
        ]);

        $this->assertSame(DeviceMaintenanceStatusService::STATUS_NOT_DUE, $result['status']);
        $this->assertSame(30, $result['age_days']);
        $this->assertSame('inspection', $result['reference_source']);
        $this->assertSame('Baik', $result['inspection_result']);
        $this->assertFalse($result['needs_repair']);
    }

    public function test_status_pemeliharaan_terpisah_dari_status_koneksi_dan_perbaikan(): void
    {
        $service = new DeviceMaintenanceStatusService;
        $now = Carbon::parse('2026-12-16 12:00:00', 'Asia/Jakarta');

        $device = new Device([
            'installed_at' => $now->copy()->subDays(180)->toDateString(),
            'status' => 'error',
            'last_seen_at' => null,
        ]);

        $result = $service->evaluate($device, $now);

        $this->assertSame(DeviceMaintenanceStatusService::STATUS_INSPECT, $result['status']);
        $this->assertFalse($result['needs_repair']);
    }

    public function test_perhitungan_usia_menggunakan_timezone_aplikasi(): void
    {
        $service = new DeviceMaintenanceStatusService;
        // 2026-12-15 20:00 UTC sama dengan 2026-12-16 03:00 Asia/Jakarta (sudah berganti hari di WIB).
        $nowUtc = Carbon::parse('2026-12-15 20:00:00', 'UTC');
        $device = new Device([
            'installed_at' => '2026-10-17',
        ]);

        $result = $service->evaluate($device, $nowUtc);

        $this->assertSame(60, $result['age_days']);
        $this->assertSame(DeviceMaintenanceStatusService::STATUS_REVIEW, $result['status']);
    }

    public function test_log_sebelum_tanggal_pemasangan_tidak_dipakai_sebagai_acuan_usia(): void
    {
        $service = new DeviceMaintenanceStatusService;
        $now = Carbon::parse('2026-12-16 12:00:00', 'Asia/Jakarta');
        $device = new Device([
            'installed_at' => $now->copy()->subDays(200)->toDateString(),
        ]);

        $result = $service->evaluate($device, $now, [
            'date' => $now->copy()->subDays(250)->toDateString(),
            'result' => 'Selesai',
            'result_key' => MaintenanceLog::RESULT_COMPLETED,
        ]);

        $this->assertSame(DeviceMaintenanceStatusService::STATUS_INSPECT, $result['status']);
        $this->assertSame(200, $result['age_days']);
        $this->assertSame('installation', $result['reference_source']);
        $this->assertNull($result['inspection_date']);
        $this->assertNull($result['inspection_result']);
        $this->assertFalse($result['needs_repair']);
    }

    public function test_hasil_partial_memiliki_label_dan_kebutuhan_tindak_lanjut_sendiri(): void
    {
        $service = new DeviceMaintenanceStatusService;
        $now = Carbon::parse('2026-12-16 12:00:00', 'Asia/Jakarta');
        $device = new Device([
            'installed_at' => $now->copy()->subDays(30)->toDateString(),
        ]);

        $result = $service->evaluate($device, $now, [
            'date' => $now->copy()->subDays(5)->toDateString(),
            'result' => 'Sebagian',
            'result_key' => MaintenanceLog::RESULT_PARTIAL,
        ]);

        $this->assertSame(DeviceMaintenanceStatusService::STATUS_NOT_DUE, $result['status']);
        $this->assertSame(5, $result['age_days']);
        $this->assertSame('Sebagian', $result['inspection_result']);
        $this->assertTrue($result['needs_repair']);
        $this->assertSame('Perlu tindak lanjut', $result['repair_label']);
    }

    public function test_log_needs_follow_up_tetap_mejadikan_acuan_usia_walaupun_perlu_perbaikan(): void
    {
        $service = new DeviceMaintenanceStatusService;
        $now = Carbon::parse('2026-12-16 12:00:00', 'Asia/Jakarta');
        $device = new Device([
            'installed_at' => $now->copy()->subDays(200)->toDateString(),
        ]);

        $result = $service->evaluate($device, $now, [
            'date' => $now->copy()->subDays(10)->toDateString(),
            'result' => 'Perlu tindak lanjut',
            'result_key' => MaintenanceLog::RESULT_NEEDS_FOLLOW_UP,
        ]);

        $this->assertSame(DeviceMaintenanceStatusService::STATUS_NOT_DUE, $result['status']);
        $this->assertSame(10, $result['age_days']);
        $this->assertSame('inspection', $result['reference_source']);
        $this->assertTrue($result['needs_repair']);
        $this->assertSame('Perlu tindak lanjut', $result['repair_label']);
    }

    public function test_hasil_selesai_tetap_menandakan_tidak_perlu_perbaikan(): void
    {
        $service = new DeviceMaintenanceStatusService;
        $now = Carbon::parse('2026-12-16 12:00:00', 'Asia/Jakarta');
        $device = new Device([
            'installed_at' => $now->copy()->subDays(30)->toDateString(),
        ]);

        $result = $service->evaluate($device, $now, [
            'date' => $now->copy()->subDays(5)->toDateString(),
            'result' => 'Selesai',
            'result_key' => MaintenanceLog::RESULT_COMPLETED,
        ]);

        $this->assertFalse($result['needs_repair']);
        $this->assertSame('Tidak Perlu Perbaikan', $result['repair_label']);
    }
}
