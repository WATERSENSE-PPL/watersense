<?php

namespace Tests\Feature;

use App\Enums\InstallationPoint;
use App\Enums\Role;
use App\Models\Business;
use App\Models\Device;
use App\Models\Incident;
use App\Models\Tank;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IncidentManagementTest extends TestCase
{
    use RefreshDatabase;

    private function teknisiOperasional(): User
    {
        return User::factory()->create(['role' => Role::TeknisiOperasional]);
    }

    private function insiden(array $ubah = []): Incident
    {
        return Incident::factory()->create($ubah);
    }

    public function test_teknisi_operasional_melihat_daftar_insiden(): void
    {
        $usaha = Business::factory()->create(['name' => 'Warung Makan Bahari']);
        $tank = Tank::forPoint($usaha->id, InstallationPoint::Outlet);
        $perangkat = Device::factory()->create([
            'business_id' => $usaha->id,
            'tank_id' => $tank->id,
            'device_code' => 'WS-OUT-01',
        ]);
        $this->insiden(['device_id' => $perangkat->id, 'business_id' => $usaha->id]);
        $this->insiden(['device_id' => $perangkat->id, 'business_id' => $usaha->id, 'parameter' => 'cod']);

        $this->actingAs($this->teknisiOperasional())
            ->get(route('teknisi.insiden.index'))
            ->assertOk()
            ->assertSeeInOrder([
                'WS-OUT-01',
                $tank->name,
                $tank->code,
                'Warung Makan Bahari',
                'ph',
                'Peringatan',
                'Terbuka',
            ])
            ->assertSee('bg-amber-100 text-amber-800', false)
            ->assertSee('2 insiden tercatat');
    }

    public function test_daftar_insiden_kosong_menampilkan_kosong(): void
    {
        $this->actingAs($this->teknisiOperasional())
            ->get(route('teknisi.insiden.index'))
            ->assertOk()
            ->assertSee('Belum ada insiden anomali.');
    }

    public function test_tingkat_peringatan_dan_kritis_menggunakan_warna_yang_konsisten(): void
    {
        $business = Business::factory()->create();
        $device = Device::factory()->create(['business_id' => $business->id]);
        $this->insiden([
            'device_id' => $device->id,
            'business_id' => $business->id,
            'severity' => 'warning',
            'parameter' => 'ph',
        ]);
        $this->insiden([
            'device_id' => $device->id,
            'business_id' => $business->id,
            'severity' => 'critical',
            'parameter' => 'tds',
            'value' => 2500,
        ]);

        $this->actingAs($this->teknisiOperasional())
            ->get(route('teknisi.insiden.index'))
            ->assertOk()
            ->assertSee('Peringatan')
            ->assertSee('Kritis')
            ->assertSee('bg-amber-100 text-amber-800', false)
            ->assertSee('bg-red-100 text-red-800', false);
    }

    public function test_teknisi_operasional_melihat_detail_insiden(): void
    {
        $usaha = Business::factory()->create(['name' => 'Warung Makan Bahari']);
        $tank = Tank::forPoint($usaha->id, InstallationPoint::Outlet);
        $perangkat = Device::factory()->create([
            'business_id' => $usaha->id,
            'tank_id' => $tank->id,
            'device_code' => 'WS-OUT-01',
        ]);
        $insiden = $this->insiden(['device_id' => $perangkat->id, 'business_id' => $usaha->id]);

        $this->actingAs($this->teknisiOperasional())
            ->get(route('teknisi.insiden.show', $insiden))
            ->assertOk()
            ->assertSeeInOrder([
                'WS-OUT-01',
                $tank->name,
                $tank->code,
                'Warung Makan Bahari',
                'ph',
                'Peringatan',
                'Terbuka',
            ])
            ->assertSee('bg-amber-100 text-amber-800', false);
    }

    public function test_teknisi_operasional_dapat_mengonfirmasi_insiden(): void
    {
        $user = $this->teknisiOperasional();
        $insiden = $this->insiden();

        $this->actingAs($user)
            ->post(route('teknisi.insiden.acknowledge', $insiden))
            ->assertRedirect(route('teknisi.insiden.show', $insiden));

        $this->assertDatabaseHas('incidents', [
            'id' => $insiden->id,
            'status' => 'acknowledged',
            'handled_by' => $user->id,
        ]);

        $this->assertNotNull($insiden->fresh()->acknowledged_at);
    }

    public function test_teknisi_operasional_dapat_memulai_penanganan(): void
    {
        $user = $this->teknisiOperasional();
        $insiden = $this->insiden(['status' => 'acknowledged']);

        $this->actingAs($user)
            ->post(route('teknisi.insiden.start-progress', $insiden))
            ->assertRedirect(route('teknisi.insiden.show', $insiden));

        $this->assertDatabaseHas('incidents', [
            'id' => $insiden->id,
            'status' => 'in_progress',
            'handled_by' => $user->id,
        ]);
    }

    public function test_teknisi_operasional_dapat_menyelesaikan_insiden(): void
    {
        $user = $this->teknisiOperasional();
        $insiden = $this->insiden(['status' => 'in_progress']);

        $this->actingAs($user)
            ->post(route('teknisi.insiden.resolve', $insiden), [
                'resolution_notes' => 'Sensor diganti dan dikalibrasi ulang.',
            ])
            ->assertRedirect(route('teknisi.insiden.show', $insiden));

        $this->assertDatabaseHas('incidents', [
            'id' => $insiden->id,
            'status' => 'resolved',
            'resolution_notes' => 'Sensor diganti dan dikalibrasi ulang.',
        ]);

        $this->assertNotNull($insiden->fresh()->resolved_at);
    }

    public function test_catatan_penyelesaian_wajib_diisi(): void
    {
        $insiden = $this->insiden(['status' => 'in_progress']);

        $this->actingAs($this->teknisiOperasional())
            ->from(route('teknisi.insiden.show', $insiden))
            ->post(route('teknisi.insiden.resolve', $insiden), ['resolution_notes' => ''])
            ->assertRedirect(route('teknisi.insiden.show', $insiden))
            ->assertSessionHasErrors(['resolution_notes' => 'Catatan penyelesaian wajib diisi.']);

        $this->assertDatabaseHas('incidents', [
            'id' => $insiden->id,
            'status' => 'in_progress',
        ]);
    }

    public function test_transisi_tidak_valid_ditolak(): void
    {
        $insiden = $this->insiden(['status' => 'resolved']);

        $this->actingAs($this->teknisiOperasional())
            ->post(route('teknisi.insiden.acknowledge', $insiden))
            ->assertSessionHasErrors('status');

        $this->assertDatabaseHas('incidents', [
            'id' => $insiden->id,
            'status' => 'resolved',
        ]);
    }

    public function test_peran_lain_ditolak_saat_mengubah_status(): void
    {
        $insiden = $this->insiden();

        $this->actingAs(User::factory()->create(['role' => Role::PelakuUsaha]))
            ->post(route('teknisi.insiden.acknowledge', $insiden))
            ->assertStatus(403);

        $this->actingAs(User::factory()->create(['role' => Role::PengawasKawasan]))
            ->post(route('teknisi.insiden.acknowledge', $insiden))
            ->assertStatus(403);
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $insiden = $this->insiden();

        $this->get(route('teknisi.insiden.index'))
            ->assertRedirect(route('login'));

        $this->post(route('teknisi.insiden.acknowledge', $insiden))
            ->assertRedirect(route('login'));
    }

    public function test_akses_halaman_detail_insiden_sesuai_role(): void
    {
        $insiden = $this->insiden();

        foreach (Role::cases() as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]))
                ->get(route('teknisi.insiden.show', $insiden))
                ->assertStatus($role === Role::TeknisiOperasional ? 200 : 403);
        }
    }

    public function test_teknisi_operasional_melihat_menu_insiden_anomali(): void
    {
        $this->actingAs($this->teknisiOperasional())
            ->get(route('teknisi.dashboard'))
            ->assertOk()
            ->assertSee('Insiden Anomali')
            ->assertSee(route('teknisi.insiden.index'));
    }

    public function test_dashboard_teknisi_tidak_menampilkan_menu_placeholder(): void
    {
        $this->actingAs($this->teknisiOperasional())
            ->get(route('teknisi.dashboard'))
            ->assertOk()
            ->assertDontSee('Pemantauan Sensor')
            ->assertDontSee('Pengolahan Limbah')
            ->assertDontSee('Tindakan Perawatan');
    }
}
