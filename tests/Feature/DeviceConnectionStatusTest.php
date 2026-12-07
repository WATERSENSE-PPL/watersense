<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Device;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeviceConnectionStatusTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(now()->startOfMinute());
    }

    public function test_status_koneksi_dihitung_dari_last_seen_at(): void
    {
        $this->assertSame('online', $this->perangkat(now()->subMinute())->connection_status);
        $this->assertSame('offline', $this->perangkat(now()->subMinutes(11))->connection_status);
        $this->assertSame('offline', $this->perangkat(null, 'offline')->connection_status);
    }

    public function test_tepat_di_batas_masih_online_lewat_satu_detik_offline(): void
    {
        $this->assertSame('online', $this->perangkat(now()->subMinutes(10))->connection_status);
        $this->assertSame('offline', $this->perangkat(now()->subMinutes(10)->subSecond())->connection_status);
    }

    public function test_batas_bawaan_offline_adalah_10_menit(): void
    {
        $this->assertSame(10, Device::offlineAfterMinutes());
        $this->assertSame('online', $this->perangkat(now()->subMinutes(9))->connection_status);
        $this->assertSame('offline', $this->perangkat(now()->subMinutes(11))->connection_status);
    }

    public function test_batas_waktu_bisa_diatur_lewat_config(): void
    {
        config(['devices.offline_after_minutes' => 1]);

        $this->assertSame('offline', $this->perangkat(now()->subMinutes(2))->connection_status);
    }

    public function test_status_error_dipertahankan(): void
    {
        $this->assertSame('error', $this->perangkat(now(), 'error')->connection_status);
    }

    public function test_status_tersimpan_online_tidak_dipercaya_jika_data_sudah_lama(): void
    {
        $this->assertSame('offline', $this->perangkat(now()->subHour(), 'online')->connection_status);
    }

    public function test_teks_terakhir_terlihat(): void
    {
        $this->assertSame('Belum pernah terhubung', $this->perangkat(null)->last_seen_human);
        $this->assertSame('3 menit yang lalu', $this->perangkat(now()->subMinutes(3))->last_seen_human);
    }

    public function test_scope_online_dan_offline_konsisten_dengan_accessor(): void
    {
        $this->perangkat(now()->subMinute());
        $this->perangkat(now()->subMinutes(11));
        $this->perangkat(null);
        $this->perangkat(now(), 'error');

        $this->assertSame(1, Device::online()->count());
        $this->assertSame(2, Device::offline()->count());
        $this->assertSame(
            Device::all()->where('connection_status', 'online')->count(),
            Device::online()->count(),
        );
    }

    public function test_perintah_sinkron_menandai_offline_hanya_yang_sudah_lama_diam(): void
    {
        $lama = $this->perangkat(now()->subMinutes(11), 'online');
        $baru = $this->perangkat(now()->subMinute(), 'online');
        $error = $this->perangkat(now()->subMinutes(11), 'error');

        $this->artisan('devices:sync-status')->assertSuccessful();

        $this->assertSame('offline', $lama->fresh()->status);
        $this->assertSame('online', $baru->fresh()->status);
        $this->assertSame('error', $error->fresh()->status);
    }

    public function test_perintah_sinkron_terjadwal_tiap_menit(): void
    {
        $this->artisan('schedule:list')->expectsOutputToContain('devices:sync-status')->assertSuccessful();
    }

    public function test_daftar_perangkat_menampilkan_badge_dari_hasil_hitung(): void
    {
        $this->perangkat(now()->subMinute(), 'online', 'WS-HIDUP');
        $this->perangkat(now()->subHour(), 'online', 'WS-MATI');

        $this->actingAs($this->teknisiOperasional())
            ->get(route('teknisi.perangkat.index'))
            ->assertOk()
            ->assertSee('WS-HIDUP')
            ->assertSee('WS-MATI')
            ->assertSee('data-status="online"', false)
            ->assertSee('data-status="offline"', false)
            ->assertSee('bg-green-100 text-green-800', false)
            ->assertSee('bg-amber-100 text-amber-800', false)
            ->assertSee('1 jam yang lalu')
            ->assertSee('lebih dari 10 menit');
    }

    public function test_endpoint_status_mengembalikan_badge_dan_ringkasan(): void
    {
        $hidup = $this->perangkat(now()->subMinute());
        $mati = $this->perangkat(now()->subHour());

        $json = $this->actingAs($this->teknisiOperasional())
            ->getJson(route('teknisi.perangkat.status'))
            ->assertOk()
            ->assertJsonPath('ringkasan', ['total' => 2, 'online' => 1, 'offline' => 1, 'error' => 0])
            ->json();

        $this->assertStringContainsString('data-status="online"', $json['perangkat'][$hidup->id]['badge']);
        $this->assertStringContainsString('data-status="offline"', $json['perangkat'][$mati->id]['badge']);
        $this->assertSame('1 jam yang lalu', $json['perangkat'][$mati->id]['terakhir_relatif']);
    }

    public function test_data_dari_api_membuat_perangkat_online_lagi(): void
    {
        $device = $this->perangkat(now()->subHour(), 'offline', 'WS-KEMBALI');

        $this->withToken($device->issueApiToken())
            ->post('/api/sensor-data', ['ph' => 7.1])
            ->assertCreated();

        $this->assertSame('online', $device->fresh()->connection_status);
    }

    public function test_role_lain_tidak_boleh_membuka_endpoint_status(): void
    {
        foreach ([Role::PelakuUsaha, Role::PengawasKawasan] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]))
                ->getJson(route('teknisi.perangkat.status'))
                ->assertForbidden();
        }
    }

    private function perangkat($lastSeenAt, string $status = 'online', ?string $kode = null): Device
    {
        return Device::factory()->create([
            ...($kode ? ['device_code' => $kode] : []),
            'status' => $status,
            'last_seen_at' => $lastSeenAt,
        ]);
    }

    private function teknisiOperasional(): User
    {
        return User::factory()->create(['role' => Role::TeknisiOperasional]);
    }
}
