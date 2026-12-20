<?php

namespace Tests\Feature;

use App\Enums\InstallationPoint;
use App\Enums\Role;
use App\Models\Business;
use App\Models\Device;
use App\Models\Maintenance;
use App\Models\MaintenanceLog;
use App\Models\Tank;
use App\Models\User;
use App\Services\DeviceMaintenanceStatusService;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DeviceInventoryTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function teknisiOperasional(): User
    {
        return User::factory()->create(['role' => Role::TeknisiOperasional]);
    }

    public function test_halaman_inventaris_dapat_dibuka_dengan_tombol_kembali_dan_data_real(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-16 10:00:00', 'Asia/Jakarta'));

        $business = Business::factory()->create(['name' => 'Warung Contoh']);
        $tank = Tank::forPoint($business->id, InstallationPoint::Outlet);
        $tank->update(['name' => 'Bak Outlet Utama', 'location' => 'Sisi Timur IPAL']);

        Device::factory()->create([
            'business_id' => $business->id,
            'tank_id' => $tank->id,
            'device_code' => 'INV-001',
            'name' => 'Sensor Outlet 1',
            'installation_point' => InstallationPoint::Outlet,
            'installed_at' => '2026-11-20',
            'status' => 'offline',
            'last_seen_at' => now()->subHours(2),
        ]);

        $response = $this->actingAs($this->teknisiOperasional())
            ->get(route('teknisi.inventaris.index'))
            ->assertOk()
            ->assertSee('Inventaris Perangkat')
            ->assertSee('Bak Pemasangan')
            ->assertDontSee('Jenis sensor')
            ->assertSee('Kembali ke Beranda')
            ->assertSee(route('teknisi.dashboard'), false)
            ->assertSee('INV-001')
            ->assertSee('Sensor Outlet 1')
            ->assertSee('Bak Outlet Utama')
            ->assertSee($tank->code)
            ->assertSee('Warung Contoh')
            ->assertSee('Sisi Timur IPAL')
            ->assertSee('20-11-2026')
            ->assertSee('Belum ada data inspeksi');

        $this->assertSame(
            DeviceMaintenanceStatusService::STATUS_NOT_DUE,
            $this->deviceStatusFromResponse($response, 'INV-001')
        );

        // Informasi monitoring & token API tidak boleh tampil di halaman inventaris.
        $response
            ->assertDontSee('Terakhir terlihat')
            ->assertDontSee('Token API')
            ->assertDontSee('Buat Ulang Token')
            ->assertDontSee('Offline - periksa koneksi')
            ->assertDontSee('Gangguan');
    }

    public function test_kolom_bak_pemasangan_menampilkan_belum_ditentukan_dan_sesuai_usaha_masing_masing(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-16 10:00:00', 'Asia/Jakarta'));

        $businessA = Business::factory()->create(['name' => 'Outlet Alpha']);
        $tankA = Tank::forPoint($businessA->id, InstallationPoint::Inlet);
        $tankA->update(['name' => 'Bak Inlet Alpha', 'code' => 'BAK-ALPHA-IN']);

        $businessB = Business::factory()->create(['name' => 'Outlet Beta']);

        Device::factory()->create([
            'business_id' => $businessA->id,
            'tank_id' => $tankA->id,
            'device_code' => 'DEV-ALPHA-01',
            'installation_point' => InstallationPoint::Inlet,
            'installed_at' => '2026-12-01',
        ]);

        Device::factory()->create([
            'business_id' => $businessB->id,
            'tank_id' => null,
            'device_code' => 'DEV-BETA-TANPA-BAK',
            'installation_point' => null,
            'installed_at' => '2026-12-01',
        ]);

        $this->actingAs($this->teknisiOperasional())
            ->get(route('teknisi.inventaris.index'))
            ->assertOk()
            ->assertSeeInOrder([
                'DEV-BETA-TANPA-BAK',
                'Belum ditentukan',
                'Outlet Beta',
                'DEV-ALPHA-01',
                'Bak Inlet Alpha',
                'BAK-ALPHA-IN',
                'Outlet Alpha',
            ]);
    }

    public function test_perhitungan_status_pemeliharaan_dinamis_dan_entry_point_hanya_untuk_perlu_ditinjau(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-16 10:00:00', 'Asia/Jakarta'));
        $business = Business::factory()->create();

        $dev59 = Device::factory()->create([
            'business_id' => $business->id,
            'device_code' => 'DEV-59',
            'installed_at' => Carbon::today('Asia/Jakarta')->subDays(59)->toDateString(),
        ]);

        $dev60 = Device::factory()->create([
            'business_id' => $business->id,
            'device_code' => 'DEV-60',
            'installed_at' => Carbon::today('Asia/Jakarta')->subDays(60)->toDateString(),
        ]);

        Device::factory()->create([
            'business_id' => $business->id,
            'device_code' => 'DEV-61',
            'installed_at' => Carbon::today('Asia/Jakarta')->subDays(61)->toDateString(),
        ]);

        Device::factory()->create([
            'business_id' => $business->id,
            'device_code' => 'DEV-179',
            'installed_at' => Carbon::today('Asia/Jakarta')->subDays(179)->toDateString(),
        ]);

        $dev180 = Device::factory()->create([
            'business_id' => $business->id,
            'device_code' => 'DEV-180',
            'installed_at' => Carbon::today('Asia/Jakarta')->subDays(180)->toDateString(),
        ]);

        Device::factory()->create([
            'business_id' => $business->id,
            'device_code' => 'DEV-181',
            'installed_at' => Carbon::today('Asia/Jakarta')->subDays(181)->toDateString(),
        ]);

        $devNull = Device::factory()->create([
            'business_id' => $business->id,
            'device_code' => 'DEV-NULL',
            'installed_at' => null,
        ]);

        $response = $this->actingAs($this->teknisiOperasional())
            ->get(route('teknisi.inventaris.index'))
            ->assertOk()
            ->assertSee('Ajukan Perbaikan')
            ->assertSee(route('teknisi.perbaikan.create', $dev60), false)
            ->assertDontSee(route('teknisi.perbaikan.create', $dev59), false)
            ->assertDontSee(route('teknisi.perbaikan.create', $dev180), false)
            ->assertDontSee(route('teknisi.perbaikan.create', $devNull), false);

        $statusYangDiharapkan = [
            'DEV-59' => DeviceMaintenanceStatusService::STATUS_NOT_DUE,
            'DEV-60' => DeviceMaintenanceStatusService::STATUS_REVIEW,
            'DEV-61' => DeviceMaintenanceStatusService::STATUS_REVIEW,
            'DEV-179' => DeviceMaintenanceStatusService::STATUS_REVIEW,
            'DEV-180' => DeviceMaintenanceStatusService::STATUS_INSPECT,
            'DEV-181' => DeviceMaintenanceStatusService::STATUS_INSPECT,
            'DEV-NULL' => DeviceMaintenanceStatusService::STATUS_NO_DATA,
        ];

        foreach ($statusYangDiharapkan as $deviceCode => $status) {
            $response->assertSee('data-testid="device-row-'.$deviceCode.'"', false);
            $this->assertSame($status, $this->deviceStatusFromResponse($response, $deviceCode));
        }

        $this->assertTileCount($response, 'summary-total', 7);
        $this->assertTileCount($response, 'summary-not-due', 1);
        $this->assertTileCount($response, 'summary-review', 3);
        $this->assertTileCount($response, 'summary-inspect', 2);
        $this->assertTileCount($response, 'summary-no-data', 1);
    }

    public function test_halaman_inventaris_kosong_menampilkan_empty_state(): void
    {
        $this->actingAs($this->teknisiOperasional())
            ->get(route('teknisi.inventaris.index'))
            ->assertOk()
            ->assertSee('Belum ada perangkat terdaftar')
            ->assertSee('Kembali ke Beranda')
            ->assertSee(route('teknisi.dashboard'), false);
    }

    public function test_halaman_inventaris_page_diluar_jangkauan_tidak_menampilkan_empty_state_palsu(): void
    {
        $business = Business::factory()->create();
        Device::factory()->create([
            'business_id' => $business->id,
            'device_code' => 'DEV-OUT-1',
            'installed_at' => '2026-12-01',
        ]);

        $response = $this->actingAs($this->teknisiOperasional())
            ->get(route('teknisi.inventaris.index', ['page' => 99]))
            ->assertOk()
            ->assertDontSee('Belum ada perangkat terdaftar')
            ->assertSee('1 perangkat terdaftar')
            ->assertSee('Halaman tidak ditemukan')
            ->assertSee('Halaman 99 tidak tersedia')
            ->assertSee('Kembali ke halaman pertama');

        $this->assertSame(1, substr_count($response->getContent(), 'data-testid="empty-page-state"'));
        $response->assertSee('href="'.route('teknisi.inventaris.index').'?page=1"', false);
    }

    public function test_ringkasan_termasuk_no_data_dan_inspeksi_terbaru_mereset_usia_pemeliharaan(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-16 10:00:00', 'Asia/Jakarta'));
        $business = Business::factory()->create();
        $teknisi = $this->teknisiOperasional();

        $perluInspeksi = Device::factory()->create([
            'business_id' => $business->id,
            'device_code' => 'DEV-INSPECT',
            'installed_at' => Carbon::today('Asia/Jakarta')->subDays(200)->toDateString(),
        ]);

        $resetOlehInspeksi = Device::factory()->create([
            'business_id' => $business->id,
            'device_code' => 'DEV-RESET',
            'installed_at' => Carbon::today('Asia/Jakarta')->subDays(200)->toDateString(),
        ]);

        MaintenanceLog::factory()->create([
            'device_id' => $resetOlehInspeksi->id,
            'recorded_by' => $teknisi->id,
            'performed_at' => Carbon::today('Asia/Jakarta')->subDays(10)->toDateString(),
            'result' => MaintenanceLog::RESULT_COMPLETED,
        ]);

        Device::factory()->create([
            'business_id' => $business->id,
            'device_code' => 'DEV-NODATA',
            'installed_at' => null,
        ]);

        $response = $this->actingAs($teknisi)
            ->get(route('teknisi.inventaris.index'))
            ->assertOk();

        $this->assertSame('Perlu Diinspeksi', $this->deviceStatusFromResponse($response, 'DEV-INSPECT'));
        $this->assertSame('Belum Perlu Ditinjau', $this->deviceStatusFromResponse($response, 'DEV-RESET'));
        $this->assertSame('Belum Ada Data', $this->deviceStatusFromResponse($response, 'DEV-NODATA'));

        $this->assertTileCount($response, 'summary-total', 3);
        $this->assertTileCount($response, 'summary-not-due', 1);
        $this->assertTileCount($response, 'summary-review', 0);
        $this->assertTileCount($response, 'summary-inspect', 1);
        $this->assertTileCount($response, 'summary-no-data', 1);
    }

    public function test_inspeksi_pada_batas_60_dan_180_hari_menghasilkan_tile_yang_tepat(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-16 10:00:00', 'Asia/Jakarta'));
        $business = Business::factory()->create();
        $teknisi = $this->teknisiOperasional();

        $kasus = [
            'DEV-LOG-59' => [59, DeviceMaintenanceStatusService::STATUS_NOT_DUE],
            'DEV-LOG-60' => [60, DeviceMaintenanceStatusService::STATUS_REVIEW],
            'DEV-LOG-180' => [180, DeviceMaintenanceStatusService::STATUS_INSPECT],
            'DEV-LOG-181' => [181, DeviceMaintenanceStatusService::STATUS_INSPECT],
        ];

        foreach ($kasus as $deviceCode => [$umurInspeksi, $status]) {
            $device = Device::factory()->create([
                'business_id' => $business->id,
                'device_code' => $deviceCode,
                'installed_at' => Carbon::today('Asia/Jakarta')->subDays(200)->toDateString(),
            ]);

            MaintenanceLog::factory()->create([
                'device_id' => $device->id,
                'recorded_by' => $teknisi->id,
                'performed_at' => Carbon::today('Asia/Jakarta')->subDays($umurInspeksi)->toDateString(),
                'result' => MaintenanceLog::RESULT_COMPLETED,
            ]);
        }

        $response = $this->actingAs($teknisi)
            ->get(route('teknisi.inventaris.index'))
            ->assertOk();

        foreach ($kasus as $deviceCode => [, $status]) {
            $this->assertSame($status, $this->deviceStatusFromResponse($response, $deviceCode));
        }

        $this->assertTileCount($response, 'summary-total', 4);
        $this->assertTileCount($response, 'summary-not-due', 1);
        $this->assertTileCount($response, 'summary-review', 1);
        $this->assertTileCount($response, 'summary-inspect', 2);
        $this->assertTileCount($response, 'summary-no-data', 0);
    }

    public function test_hasil_inspeksi_partial_tidak_ditampilkan_sebagai_tidak_perlu_perbaikan(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-16 10:00:00', 'Asia/Jakarta'));
        $business = Business::factory()->create();
        $teknisi = $this->teknisiOperasional();

        $device = Device::factory()->create([
            'business_id' => $business->id,
            'device_code' => 'DEV-PARTIAL',
            'installed_at' => Carbon::today('Asia/Jakarta')->subDays(30)->toDateString(),
        ]);

        MaintenanceLog::factory()->create([
            'device_id' => $device->id,
            'recorded_by' => $teknisi->id,
            'performed_at' => Carbon::today('Asia/Jakarta')->subDays(5)->toDateString(),
            'result' => MaintenanceLog::RESULT_PARTIAL,
        ]);

        $response = $this->actingAs($teknisi)
            ->get(route('teknisi.inventaris.index'))
            ->assertOk()
            ->assertSee('Sebagian')
            ->assertDontSee('Tidak Perlu Perbaikan');

        $this->assertSame(DeviceMaintenanceStatusService::STATUS_NOT_DUE, $this->deviceStatusFromResponse($response, 'DEV-PARTIAL'));
        $this->assertSame('Perlu tindak lanjut', $this->deviceRepairLabelFromResponse($response, 'DEV-PARTIAL'));
        $this->assertTileCount($response, 'summary-total', 1);
        $this->assertTileCount($response, 'summary-not-due', 1);
        $this->assertTileCount($response, 'summary-review', 0);
    }

    public function test_log_needs_follow_up_tetap_mejadikan_acuan_usia_dan_perbaikan_ditampilkan_terpisah(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-16 10:00:00', 'Asia/Jakarta'));
        $business = Business::factory()->create();
        $teknisi = $this->teknisiOperasional();

        $device = Device::factory()->create([
            'business_id' => $business->id,
            'device_code' => 'DEV-FOLLOW-UP',
            'installed_at' => Carbon::today('Asia/Jakarta')->subDays(200)->toDateString(),
        ]);

        MaintenanceLog::factory()->create([
            'device_id' => $device->id,
            'recorded_by' => $teknisi->id,
            'performed_at' => Carbon::today('Asia/Jakarta')->subDays(10)->toDateString(),
            'result' => MaintenanceLog::RESULT_NEEDS_FOLLOW_UP,
        ]);

        $response = $this->actingAs($teknisi)
            ->get(route('teknisi.inventaris.index'))
            ->assertOk()
            ->assertSee('Usia 10 hari')
            ->assertSee('Perlu tindak lanjut');

        $this->assertSame(DeviceMaintenanceStatusService::STATUS_NOT_DUE, $this->deviceStatusFromResponse($response, 'DEV-FOLLOW-UP'));
        $this->assertSame('Perlu tindak lanjut', $this->deviceRepairLabelFromResponse($response, 'DEV-FOLLOW-UP'));
        $this->assertTileCount($response, 'summary-total', 1);
        $this->assertTileCount($response, 'summary-not-due', 1);
        $this->assertTileCount($response, 'summary-inspect', 0);
    }

    public function test_perangkat_tanpa_tanggal_pemasangan_menggunakan_tanggal_log_sebagai_acuan(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-16 10:00:00', 'Asia/Jakarta'));
        $business = Business::factory()->create();
        $teknisi = $this->teknisiOperasional();

        $device = Device::factory()->create([
            'business_id' => $business->id,
            'device_code' => 'DEV-NODATE-LOG',
            'installed_at' => null,
        ]);

        MaintenanceLog::factory()->create([
            'device_id' => $device->id,
            'recorded_by' => $teknisi->id,
            'performed_at' => Carbon::today('Asia/Jakarta')->subDays(90)->toDateString(),
            'result' => MaintenanceLog::RESULT_COMPLETED,
        ]);

        $response = $this->actingAs($teknisi)
            ->get(route('teknisi.inventaris.index'))
            ->assertOk();

        $this->assertSame(DeviceMaintenanceStatusService::STATUS_REVIEW, $this->deviceStatusFromResponse($response, 'DEV-NODATE-LOG'));
        $this->assertTileCount($response, 'summary-total', 1);
        $this->assertTileCount($response, 'summary-review', 1);
        $this->assertTileCount($response, 'summary-no-data', 0);
    }

    public function test_log_sebelum_tanggal_pemasangan_tidak_menggeser_acuan_usia(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-16 10:00:00', 'Asia/Jakarta'));
        $business = Business::factory()->create();
        $teknisi = $this->teknisiOperasional();

        foreach ([MaintenanceLog::RESULT_COMPLETED, MaintenanceLog::RESULT_NEEDS_FOLLOW_UP] as $result) {
            $device = Device::factory()->create([
                'business_id' => $business->id,
                'device_code' => 'DEV-EARLY-'.strtoupper($result),
                'installed_at' => Carbon::today('Asia/Jakarta')->subDays(200)->toDateString(),
            ]);

            MaintenanceLog::factory()->create([
                'device_id' => $device->id,
                'recorded_by' => $teknisi->id,
                'performed_at' => Carbon::today('Asia/Jakarta')->subDays(250)->toDateString(),
                'result' => $result,
            ]);
        }

        $response = $this->actingAs($teknisi)
            ->get(route('teknisi.inventaris.index'))
            ->assertOk()
            ->assertSee('Usia 200 hari')
            ->assertDontSee('Usia 50 hari');

        foreach (['DEV-EARLY-COMPLETED', 'DEV-EARLY-NEEDS_FOLLOW_UP'] as $deviceCode) {
            $this->assertSame(DeviceMaintenanceStatusService::STATUS_INSPECT, $this->deviceStatusFromResponse($response, $deviceCode));
        }

        $this->assertSame(2, substr_count($response->getContent(), 'Usia 200 hari'));
        $this->assertTileCount($response, 'summary-total', 2);
        $this->assertTileCount($response, 'summary-not-due', 0);
        $this->assertTileCount($response, 'summary-review', 0);
        $this->assertTileCount($response, 'summary-inspect', 2);
        $this->assertTileCount($response, 'summary-no-data', 0);
    }

    private function deviceStatusFromResponse($response, string $deviceCode): string
    {
        $html = $response->getContent();
        $matched = preg_match('/data-testid="device-row-'.preg_quote($deviceCode, '/').'"[^>]*data-status="([^"]+)"/', $html, $matches);

        $this->assertSame(1, $matched, "Status perangkat {$deviceCode} harus tepat satu di HTML.");

        return $matches[1];
    }

    private function deviceRepairLabelFromResponse($response, string $deviceCode): string
    {
        $xpath = $this->xpathFromResponse($response);
        $labels = $xpath->query('//*[@data-testid="repair-label-'.$deviceCode.'"]');

        $this->assertSame(1, $labels->length, "Label perbaikan perangkat {$deviceCode} harus tepat satu di HTML.");

        return trim($labels->item(0)->textContent);
    }

    private function assertTileCount($response, string $testId, int $expected): void
    {
        $xpath = $this->xpathFromResponse($response);
        $tiles = $xpath->query('//*[@data-testid="'.$testId.'"]');

        $this->assertSame(1, $tiles->length, "Tile {$testId} harus tepat satu di HTML.");

        $values = $xpath->query('.//dd', $tiles->item(0));

        $this->assertSame(1, $values->length, "Tile {$testId} harus memiliki tepat satu elemen <dd>.");
        $this->assertSame((string) $expected, trim($values->item(0)->textContent), "Tile {$testId} tidak berisi angka {$expected}.");
    }

    private function xpathFromResponse($response): DOMXPath
    {
        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);

        try {
            $document->loadHTML($response->getContent(), LIBXML_NONET);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }

        return new DOMXPath($document);
    }

    public function test_dashboard_teknisi_menampilkan_menu_inventaris_tepat_di_bawah_perangkat_sensor(): void
    {
        $response = $this->actingAs($this->teknisiOperasional())
            ->get(route('teknisi.dashboard'))
            ->assertOk()
            ->assertSeeInOrder([
                route('teknisi.perangkat.index'),
                'Perangkat Sensor',
                route('teknisi.inventaris.index'),
                'Inventaris Perangkat',
                route('teknisi.reaktor.index'),
                'Status Mutu Air Reaktor',
            ], false);

        $html = $response->getContent();
        $this->assertMatchesRegularExpression(
            '/href="'.preg_quote(route('teknisi.inventaris.index'), '/').'".*?<span aria-hidden="true" class="text-primary-700">→<\/span>\s*Inventaris Perangkat/s',
            $html
        );
    }

    public function test_halaman_perangkat_sensor_existing_tetap_berfungsi(): void
    {
        $business = Business::factory()->create();
        Device::factory()->create([
            'business_id' => $business->id,
            'device_code' => 'SENS-EXIST-01',
            'name' => 'Sensor Existing',
            'installed_at' => '2026-10-01',
        ]);

        $this->actingAs($this->teknisiOperasional())
            ->get(route('teknisi.perangkat.index'))
            ->assertOk()
            ->assertSee('Perangkat Sensor')
            ->assertSee('SENS-EXIST-01')
            ->assertSee('Terakhir terlihat')
            ->assertSee('Token API');
    }

    public function test_inventaris_menampilkan_jadwal_disetujui_dan_menyembunyikan_tombol_pengajuan_saat_sudah_disetujui(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-16 10:00:00', 'Asia/Jakarta'));

        $teknisi = $this->teknisiOperasional();
        $owner = User::factory()->create(['role' => Role::PelakuUsaha]);
        $business = Business::factory()->create(['owner_id' => $owner->id]);
        $tank = Tank::forPoint($business->id, InstallationPoint::Outlet);

        $device = Device::factory()->create([
            'business_id' => $business->id,
            'tank_id' => $tank->id,
            'device_code' => 'WS-08-07',
            'name' => 'Sensor Outlet 07',
            'installed_at' => Carbon::today('Asia/Jakarta')->subDays(90)->toDateString(),
        ]);

        // Pengajuan lama ditolak, lalu pengajuan terbaru disetujui.
        Maintenance::query()->create([
            'device_id' => $device->id,
            'tank_id' => $tank->id,
            'type' => Maintenance::TYPE_REPAIR,
            'title' => 'Perbaikan perangkat: WS-08-07',
            'notes' => 'Pengajuan pertama.',
            'scheduled_at' => now()->addDays(2),
            'approval_status' => Maintenance::APPROVAL_REJECTED,
            'status' => Maintenance::STATUS_CANCELLED,
            'created_by' => $teknisi->id,
        ]);

        Maintenance::query()->create([
            'device_id' => $device->id,
            'tank_id' => $tank->id,
            'type' => Maintenance::TYPE_REPAIR,
            'title' => 'Perbaikan perangkat: WS-08-07',
            'notes' => 'Pengajuan revisi.',
            'scheduled_at' => Carbon::parse('2026-12-20 09:00', 'Asia/Jakarta'),
            'end_at' => Carbon::parse('2026-12-20 11:00', 'Asia/Jakarta'),
            'approval_status' => Maintenance::APPROVAL_APPROVED,
            'approved_by' => $owner->id,
            'approved_at' => now(),
            'status' => Maintenance::STATUS_SCHEDULED,
            'created_by' => $teknisi->id,
        ]);

        // Jadwal cleaning lebih baru tidak boleh menutupi pengajuan repair terbaru.
        Maintenance::query()->create([
            'device_id' => $device->id,
            'tank_id' => $tank->id,
            'type' => Maintenance::TYPE_CLEANING,
            'title' => 'Pembersihan bak',
            'scheduled_at' => now()->addDays(5),
            'approval_status' => Maintenance::APPROVAL_NOT_REQUIRED,
            'status' => Maintenance::STATUS_SCHEDULED,
            'created_by' => $teknisi->id,
        ]);

        $this->actingAs($teknisi)
            ->get(route('teknisi.perbaikan.index'))
            ->assertOk()
            ->assertSee('WS-08-07')
            ->assertSee('Jadwal Disetujui');

        $this->actingAs($teknisi)
            ->get(route('teknisi.inventaris.index'))
            ->assertOk()
            ->assertSee('WS-08-07')
            ->assertSee('Perlu Ditinjau')
            ->assertSee('Jadwal Disetujui')
            ->assertDontSee('Ajukan Perbaikan')
            ->assertDontSee(route('teknisi.perbaikan.create', $device), false);

        $this->actingAs($teknisi)
            ->get(route('teknisi.perbaikan.create', $device))
            ->assertRedirect(route('teknisi.inventaris.index'))
            ->assertSessionHas('error');
    }

    public function test_inventaris_dan_history_sinkron_untuk_seluruh_tahapan_pengajuan(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-16 10:00:00', 'Asia/Jakarta'));

        $teknisi = $this->teknisiOperasional();
        $business = Business::factory()->create();
        $tank = Tank::forPoint($business->id, InstallationPoint::Inlet);

        $buatPerangkat = fn (string $kode) => Device::factory()->create([
            'business_id' => $business->id,
            'tank_id' => $tank->id,
            'device_code' => $kode,
            'installed_at' => Carbon::today('Asia/Jakarta')->subDays(90)->toDateString(),
        ]);

        $pendingDev = $buatPerangkat('DEV-PENDING');
        $rejectedDev = $buatPerangkat('DEV-REJECTED');
        $doneDev = $buatPerangkat('DEV-DONE');
        $cancelledDev = $buatPerangkat('DEV-CANCELLED');

        Maintenance::query()->create([
            'device_id' => $pendingDev->id,
            'tank_id' => $tank->id,
            'type' => Maintenance::TYPE_REPAIR,
            'title' => 'Perbaikan DEV-PENDING',
            'scheduled_at' => now()->addDays(2),
            'approval_status' => Maintenance::APPROVAL_PENDING,
            'status' => Maintenance::STATUS_SCHEDULED,
            'created_by' => $teknisi->id,
        ]);

        Maintenance::query()->create([
            'device_id' => $rejectedDev->id,
            'tank_id' => $tank->id,
            'type' => Maintenance::TYPE_REPAIR,
            'title' => 'Perbaikan DEV-REJECTED',
            'scheduled_at' => now()->addDays(2),
            'approval_status' => Maintenance::APPROVAL_REJECTED,
            'status' => Maintenance::STATUS_CANCELLED,
            'created_by' => $teknisi->id,
        ]);

        Maintenance::query()->create([
            'device_id' => $doneDev->id,
            'tank_id' => $tank->id,
            'type' => Maintenance::TYPE_REPAIR,
            'title' => 'Perbaikan DEV-DONE',
            'scheduled_at' => now()->subDay(),
            'approval_status' => Maintenance::APPROVAL_APPROVED,
            'status' => Maintenance::STATUS_DONE,
            'created_by' => $teknisi->id,
        ]);

        Maintenance::query()->create([
            'device_id' => $cancelledDev->id,
            'tank_id' => $tank->id,
            'type' => Maintenance::TYPE_REPAIR,
            'title' => 'Perbaikan DEV-CANCELLED',
            'scheduled_at' => now()->addDays(2),
            'approval_status' => Maintenance::APPROVAL_PENDING,
            'status' => Maintenance::STATUS_CANCELLED,
            'created_by' => $teknisi->id,
        ]);

        $inventaris = $this->actingAs($teknisi)
            ->get(route('teknisi.inventaris.index'))
            ->assertOk()
            ->assertSee('Menunggu Persetujuan')
            ->assertSee('Pengajuan Ditolak')
            ->assertSee('Perbaikan Selesai')
            ->assertSee('Dibatalkan')
            ->assertDontSee(route('teknisi.perbaikan.create', $pendingDev), false)
            ->assertSee(route('teknisi.perbaikan.create', $rejectedDev), false);

        $this->actingAs($teknisi)
            ->get(route('teknisi.perbaikan.index'))
            ->assertOk()
            ->assertSee('Menunggu Persetujuan')
            ->assertSee('Pengajuan Ditolak')
            ->assertSee('Perbaikan Selesai')
            ->assertSee('Dibatalkan');

        $this->assertNotNull($inventaris);
    }
}
