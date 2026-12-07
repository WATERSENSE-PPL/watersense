<?php

namespace Tests\Feature;

use App\Enums\InstallationPoint;
use App\Enums\Role;
use App\Models\Business;
use App\Models\Device;
use App\Models\Tank;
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

    private function dataValid(?int $tankId, array $ubah = []): array
    {
        return [
            'business_id' => Business::query()->value('id'),
            'device_code' => 'EC-OUT-01',
            'name' => 'Sensor outlet',
            'tank_id' => $tankId,
            'installed_at' => now()->toDateString(),
            ...$ubah,
        ];
    }

    public function test_teknisi_operasional_dapat_mendaftarkan_perangkat(): void
    {
        $business = Business::factory()->create();
        $tank = Tank::forPoint($business->id, InstallationPoint::Outlet);

        $this->actingAs($this->teknisiOperasional())
            ->post(route('teknisi.perangkat.store'), $this->dataValid($tank->id, ['device_code' => ' ec-out-01 ']))
            ->assertRedirect(route('teknisi.perangkat.index'))
            ->assertSessionHas('status', 'Perangkat berhasil didaftarkan.');

        $this->assertDatabaseHas('devices', [
            'device_code' => 'EC-OUT-01',
            'name' => 'Sensor outlet',
            'installation_point' => 'outlet',
            'tank_id' => $tank->id,
            'business_id' => $business->id,
            'status' => 'offline',
            'last_seen_at' => null,
        ]);
    }

    public function test_kode_perangkat_duplikat_ditolak_tanpa_membedakan_huruf_besar_kecil(): void
    {
        $business = Business::factory()->create();
        $tank = Tank::forPoint($business->id, InstallationPoint::Outlet);
        Device::factory()->create(['business_id' => $business->id, 'device_code' => 'EC-OUT-01']);

        $this->actingAs($this->teknisiOperasional())
            ->from(route('teknisi.perangkat.create'))
            ->post(route('teknisi.perangkat.store'), $this->dataValid($tank->id, ['device_code' => 'ec-out-01']))
            ->assertRedirect(route('teknisi.perangkat.create'))
            ->assertSessionHasErrors(['device_code' => 'Kode perangkat sudah terdaftar.'])
            ->assertSessionHasInput('name', 'Sensor outlet');

        $this->assertDatabaseCount('devices', 1);
    }

    public function test_tanggal_pemasangan_setelah_hari_ini_ditolak(): void
    {
        $business = Business::factory()->create();
        $tank = Tank::forPoint($business->id, InstallationPoint::Outlet);

        $this->actingAs($this->teknisiOperasional())
            ->post(route('teknisi.perangkat.store'), $this->dataValid($tank->id, ['installed_at' => now()->addDay()->toDateString()]))
            ->assertSessionHasErrors('installed_at');

        $this->assertDatabaseCount('devices', 0);
    }

    public function test_isian_kosong_dan_bak_tidak_valid_ditolak(): void
    {
        $business = Business::factory()->create();
        Tank::forPoint($business->id, InstallationPoint::Outlet);

        $this->actingAs($this->teknisiOperasional())
            ->post(route('teknisi.perangkat.store'), [
                'device_code' => 'kode dengan spasi',
                'tank_id' => 99999,
            ])
            ->assertSessionHasErrors(['device_code', 'name', 'tank_id', 'installed_at']);

        $this->assertDatabaseCount('devices', 0);
    }

    public function test_pendaftaran_ditolak_jika_data_usaha_belum_ada(): void
    {
        $teknisi = $this->teknisiOperasional();

        $this->actingAs($teknisi)
            ->get(route('teknisi.perangkat.create'))
            ->assertOk()
            ->assertSee('Belum ada data usaha.');

        $this->actingAs($teknisi)
            ->post(route('teknisi.perangkat.store'), $this->dataValid(null, ['business_id' => null]))
            ->assertSessionHasErrors('business_id');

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

    public function test_form_menampilkan_bak_aktif_dan_pilihan_usaha(): void
    {
        $business = Business::factory()->create();
        $activeTank = Tank::forPoint($business->id, InstallationPoint::Inlet);
        $inactiveTank = Tank::forPoint($business->id, InstallationPoint::Outlet);
        $inactiveTank->update(['status' => 'inactive']);

        $this->actingAs($this->teknisiOperasional())
            ->get(route('teknisi.perangkat.create'))
            ->assertOk()
            ->assertSee($activeTank->code)
            ->assertDontSee($inactiveTank->code)
            ->assertSee('Usaha')
            ->assertSee('Bak pemasangan');
    }

    public function test_teknisi_tidak_dapat_mendaftarkan_perangkat_ke_bak_milik_perusahaan_lain(): void
    {
        $business = Business::factory()->create();
        $otherBusiness = Business::factory()->create();
        $otherTank = Tank::forPoint($otherBusiness->id, InstallationPoint::Outlet);

        $this->actingAs($this->teknisiOperasional())
            ->from(route('teknisi.perangkat.create'))
            ->post(route('teknisi.perangkat.store'), $this->dataValid($otherTank->id, [
                'business_id' => Business::factory()->create()->id,
            ]))
            ->assertRedirect(route('teknisi.perangkat.create'))
            ->assertSessionHasErrors('tank_id');

        $this->assertDatabaseCount('devices', 0);
    }

    public function test_teknisi_dapat_mendaftarkan_perangkat_ke_usaha_yang_dipilih(): void
    {
        $business = Business::factory()->create();
        $tank = Tank::forPoint($business->id, InstallationPoint::Outlet);

        $this->actingAs($this->teknisiOperasional())
            ->post(route('teknisi.perangkat.store'), $this->dataValid($tank->id, ['business_id' => $business->id, 'device_code' => 'USAHA-DUA-01']))
            ->assertRedirect(route('teknisi.perangkat.index'));

        $this->assertDatabaseHas('devices', [
            'device_code' => 'USAHA-DUA-01',
            'business_id' => $business->id,
            'tank_id' => $tank->id,
        ]);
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
