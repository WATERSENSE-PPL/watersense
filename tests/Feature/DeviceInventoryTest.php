<?php

namespace Tests\Feature;

use App\Enums\InstallationPoint;
use App\Enums\Role;
use App\Models\Business;
use App\Models\Device;
use App\Models\Tank;
use App\Models\User;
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
            ->assertSee('Belum Perlu Ditinjau')
            ->assertSee('Belum ada data inspeksi');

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

        $dev180 = Device::factory()->create([
            'business_id' => $business->id,
            'device_code' => 'DEV-180',
            'installed_at' => Carbon::today('Asia/Jakarta')->subDays(180)->toDateString(),
        ]);

        $devNull = Device::factory()->create([
            'business_id' => $business->id,
            'device_code' => 'DEV-NULL',
            'installed_at' => null,
        ]);

        $this->actingAs($this->teknisiOperasional())
            ->get(route('teknisi.inventaris.index'))
            ->assertOk()
            ->assertSee('DEV-59')
            ->assertSee('DEV-60')
            ->assertSee('DEV-180')
            ->assertSee('DEV-NULL')
            ->assertSee('Belum Perlu Ditinjau')
            ->assertSee('Perlu Ditinjau')
            ->assertSee('Perlu Diinspeksi')
            ->assertSee('Belum Ada Data')
            ->assertSee('Ajukan Perbaikan')
            ->assertSee(route('teknisi.perbaikan.create', $dev60), false)
            ->assertDontSee(route('teknisi.perbaikan.create', $dev59), false)
            ->assertDontSee(route('teknisi.perbaikan.create', $dev180), false)
            ->assertDontSee(route('teknisi.perbaikan.create', $devNull), false);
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
}
