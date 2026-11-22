<?php

namespace Tests\Feature;

use App\Enums\InstallationPoint;
use App\Enums\Role;
use App\Models\Business;
use App\Models\Device;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeviceRegistrationTest extends TestCase
{
    use RefreshDatabase;

    private function teknisiOperasional(): User
    {
        return User::factory()->create(['role' => Role::TeknisiOperasional]);
    }

    private function dataValid(array $ubah = []): array
    {
        return [
            'device_code' => 'EC-OUT-01',
            'name' => 'Sensor outlet',
            'installation_point' => InstallationPoint::Outlet->value,
            'installed_at' => now()->toDateString(),
            ...$ubah,
        ];
    }

    public function test_teknisi_operasional_dapat_mendaftarkan_perangkat(): void
    {
        $business = Business::factory()->create();

        $this->actingAs($this->teknisiOperasional())
            ->post(route('teknisi.perangkat.store'), $this->dataValid(['device_code' => ' ec-out-01 ']))
            ->assertRedirect(route('teknisi.perangkat.index'))
            ->assertSessionHas('status', 'Perangkat berhasil didaftarkan.');

        $this->assertDatabaseHas('devices', [
            'device_code' => 'EC-OUT-01',
            'name' => 'Sensor outlet',
            'installation_point' => 'outlet',
            'business_id' => $business->id,
            'status' => 'offline',
            'last_seen_at' => null,
        ]);
    }

    public function test_kode_perangkat_duplikat_ditolak_tanpa_membedakan_huruf_besar_kecil(): void
    {
        $business = Business::factory()->create();
        Device::factory()->create(['business_id' => $business->id, 'device_code' => 'EC-OUT-01']);

        $this->actingAs($this->teknisiOperasional())
            ->from(route('teknisi.perangkat.create'))
            ->post(route('teknisi.perangkat.store'), $this->dataValid(['device_code' => 'ec-out-01']))
            ->assertRedirect(route('teknisi.perangkat.create'))
            ->assertSessionHasErrors(['device_code' => 'Kode perangkat sudah terdaftar.'])
            ->assertSessionHasInput('name', 'Sensor outlet');

        $this->assertDatabaseCount('devices', 1);
    }

    public function test_tanggal_pemasangan_setelah_hari_ini_ditolak(): void
    {
        Business::factory()->create();

        $this->actingAs($this->teknisiOperasional())
            ->post(route('teknisi.perangkat.store'), $this->dataValid(['installed_at' => now()->addDay()->toDateString()]))
            ->assertSessionHasErrors('installed_at');

        $this->assertDatabaseCount('devices', 0);
    }

    public function test_isian_kosong_dan_titik_pemasangan_tidak_valid_ditolak(): void
    {
        Business::factory()->create();

        $this->actingAs($this->teknisiOperasional())
            ->post(route('teknisi.perangkat.store'), [
                'device_code' => 'kode dengan spasi',
                'installation_point' => 'atap',
            ])
            ->assertSessionHasErrors(['device_code', 'name', 'installation_point', 'installed_at']);

        $this->assertDatabaseCount('devices', 0);
    }

    public function test_pendaftaran_ditolak_jika_data_usaha_belum_ada(): void
    {
        $teknisi = $this->teknisiOperasional();

        $this->actingAs($teknisi)
            ->get(route('teknisi.perangkat.create'))
            ->assertOk()
            ->assertSee('Data usaha belum tersedia. Hubungi admin.');

        $this->actingAs($teknisi)
            ->post(route('teknisi.perangkat.store'), $this->dataValid())
            ->assertSessionHasErrors('business');

        $this->assertDatabaseCount('devices', 0);
    }

    public function test_daftar_menampilkan_perangkat_termasuk_perangkat_lama(): void
    {
        $business = Business::factory()->create();
        Device::factory()->create(['business_id' => $business->id, 'device_code' => 'LAMA-01']);
        Device::factory()->create([
            'business_id' => $business->id,
            'device_code' => 'EC-IN-01',
            'name' => 'Sensor inlet',
            'installation_point' => InstallationPoint::Equalization,
            'installed_at' => '2026-10-01',
        ]);

        $this->actingAs($this->teknisiOperasional())
            ->get(route('teknisi.perangkat.index'))
            ->assertOk()
            ->assertSeeInOrder(['EC-IN-01', 'Sensor inlet', 'Bak Ekualisasi', '01-10-2026', 'LAMA-01', '—']);
    }

    public function test_daftar_kosong_menampilkan_ajakan_mendaftarkan(): void
    {
        $this->actingAs($this->teknisiOperasional())
            ->get(route('teknisi.perangkat.index'))
            ->assertOk()
            ->assertSee('Belum ada perangkat terdaftar')
            ->assertSee(route('teknisi.perangkat.create'));
    }

    public function test_menu_perangkat_hanya_tampil_untuk_teknisi_operasional(): void
    {
        $this->actingAs($this->teknisiOperasional())
            ->get(route('teknisi.dashboard'))
            ->assertSee('Perangkat Sensor')
            ->assertSee(route('teknisi.perangkat.index'))
            ->assertSee('Input Data Hasil Lab')
            ->assertSee(route('lab-data.index'));

        $this->actingAs(User::factory()->create(['role' => Role::PelakuUsaha]))
            ->get(route('teknisi.dashboard'))
            ->assertDontSee(route('teknisi.perangkat.index'))
            ->assertDontSee('Input Data Hasil Lab');
    }
}
