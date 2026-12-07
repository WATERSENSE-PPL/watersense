<?php

namespace Tests\Feature;

use App\Enums\InstallationPoint;
use App\Enums\Role;
use App\Models\Business;
use App\Models\Device;
use App\Models\Tank;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class DeviceApiTokenTest extends TestCase
{
    use RefreshDatabase;

    public function test_token_baru_disimpan_sebagai_hash(): void
    {
        $device = Device::factory()->create();

        $token = $device->issueApiToken();

        $this->assertMatchesRegularExpression('/^wsd_[A-Za-z0-9]{60}$/', $token);
        $this->assertDatabaseHas('devices', [
            'id' => $device->id,
            'api_token_hash' => hash('sha256', $token),
        ]);
        $this->assertDatabaseMissing('devices', ['api_token_hash' => $token]);
        $this->assertNotNull($device->fresh()->api_token_generated_at);
    }

    public function test_perangkat_ditemukan_dari_token_yang_benar(): void
    {
        $device = Device::factory()->create();
        Device::factory()->create()->issueApiToken();

        $token = $device->issueApiToken();

        $this->assertTrue($device->is(Device::findByApiToken($token)));
    }

    public function test_token_salah_atau_kosong_tidak_menemukan_perangkat(): void
    {
        Device::factory()->create()->issueApiToken();

        $this->assertNull(Device::findByApiToken('wsd_salah'));
        $this->assertNull(Device::findByApiToken(''));
        $this->assertNull(Device::findByApiToken(null));
    }

    public function test_token_lama_tidak_berlaku_setelah_token_baru_dibuat(): void
    {
        $device = Device::factory()->create();

        $tokenLama = $device->issueApiToken();
        $tokenBaru = $device->issueApiToken();

        $this->assertNull(Device::findByApiToken($tokenLama));
        $this->assertTrue($device->is(Device::findByApiToken($tokenBaru)));
    }

    public function test_hash_token_tidak_ikut_keluar_dari_model(): void
    {
        $device = Device::factory()->create();
        $device->issueApiToken();

        $this->assertArrayNotHasKey('api_token_hash', $device->fresh()->toArray());
    }

    public function test_hash_token_tidak_dapat_diisi_massal(): void
    {
        $device = Device::factory()->create();

        $device->update(['api_token_hash' => 'dari-input-form']);

        $this->assertNull($device->fresh()->api_token_hash);
    }

    public function test_pendaftaran_menampilkan_token_sekali(): void
    {
        Business::factory()->create();

        $response = $this->daftarkanPerangkat();

        $response->assertOk()
            ->assertSee('Perangkat berhasil didaftarkan.')
            ->assertSee('Salin token ini sekarang. Token tidak akan ditampilkan lagi.');

        $device = Device::findByApiToken($this->tokenDari($response));

        $this->assertSame('EC-OUT-01', $device?->device_code);
    }

    public function test_panel_token_menyiapkan_pesan_jika_salin_gagal(): void
    {
        Business::factory()->create();

        $this->daftarkanPerangkat()
            ->assertSee('Token belum tersalin. Pilih teks token, lalu salin manual.');
    }

    public function test_token_hilang_setelah_halaman_dimuat_ulang(): void
    {
        Business::factory()->create();

        $token = $this->tokenDari($this->daftarkanPerangkat());

        $this->get(route('teknisi.perangkat.index'))
            ->assertOk()
            ->assertDontSee($token)
            ->assertDontSee('Salin token ini sekarang.');
    }

    public function test_teks_asli_token_tidak_tersimpan_di_session(): void
    {
        Business::factory()->create();

        $this->actingAs($this->teknisiOperasional())
            ->post(route('teknisi.perangkat.store'), $this->dataValid())
            ->assertSessionHas('token_baru');

        $this->assertDoesNotMatchRegularExpression(
            '/wsd_[A-Za-z0-9]{60}/',
            json_encode(session()->all()),
        );
    }

    public function test_halaman_yang_menampilkan_token_tidak_disimpan_cache(): void
    {
        Business::factory()->create();

        $response = $this->daftarkanPerangkat();

        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
    }

    public function test_pendaftaran_gagal_tidak_membuat_token(): void
    {
        $this->actingAs($this->teknisiOperasional())
            ->post(route('teknisi.perangkat.store'), $this->dataValid())
            ->assertSessionHasErrors(['business_id', 'tank_id'])
            ->assertSessionMissing('token_baru');

        Business::factory()->create();

        $this->actingAs($this->teknisiOperasional())
            ->post(route('teknisi.perangkat.store'), $this->dataValid(['device_code' => 'kode dengan spasi']))
            ->assertSessionHasErrors('device_code')
            ->assertSessionMissing('token_baru');
    }

    public function test_teknisi_operasional_dapat_membuat_ulang_token(): void
    {
        $device = Device::factory()->create(['device_code' => 'EC-IN-01']);
        $tokenLama = $device->issueApiToken();

        $response = $this->actingAs($this->teknisiOperasional())
            ->followingRedirects()
            ->post(route('teknisi.perangkat.token', $device));

        $response->assertOk()
            ->assertSee('Token perangkat berhasil dibuat ulang.')
            ->assertSee('Token API perangkat EC-IN-01');

        $this->assertNull(Device::findByApiToken($tokenLama));
        $this->assertTrue($device->is(Device::findByApiToken($this->tokenDari($response))));
    }

    public function test_buat_ulang_tidak_mengubah_perangkat_lain(): void
    {
        $device = Device::factory()->create();
        $lain = Device::factory()->create();
        $tokenLain = $lain->issueApiToken();

        $this->actingAs($this->teknisiOperasional())
            ->post(route('teknisi.perangkat.token', $device))
            ->assertRedirect(route('teknisi.perangkat.index'));

        $this->assertTrue($lain->is(Device::findByApiToken($tokenLain)));
    }

    public function test_daftar_menampilkan_status_token_tanpa_hash(): void
    {
        $device = Device::factory()->create();
        $device->issueApiToken();
        $device->refresh();

        $this->actingAs($this->teknisiOperasional())
            ->get(route('teknisi.perangkat.index'))
            ->assertOk()
            ->assertSee('Token API')
            ->assertSee('Aktif sejak '.$device->api_token_generated_at->format('d-m-Y'))
            ->assertSee('Buat Ulang Token')
            ->assertSee(route('teknisi.perangkat.token', $device))
            ->assertDontSee($device->api_token_hash);
    }

    public function test_role_lain_tidak_dapat_membuat_ulang_token(): void
    {
        $device = Device::factory()->create();

        foreach ([Role::PelakuUsaha, Role::PengawasKawasan] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]))
                ->post(route('teknisi.perangkat.token', $device))
                ->assertForbidden();
        }

        $this->assertNull($device->fresh()->api_token_hash);
    }

    public function test_tamu_diarahkan_ke_login_saat_membuat_ulang_token(): void
    {
        $device = Device::factory()->create();

        $this->post(route('teknisi.perangkat.token', $device))
            ->assertRedirect(route('login'));

        $this->assertNull($device->fresh()->api_token_hash);
    }

    public function test_perangkat_tidak_ada_mendapat_404(): void
    {
        $this->actingAs($this->teknisiOperasional())
            ->post(route('teknisi.perangkat.token', 999))
            ->assertNotFound();
    }

    private function teknisiOperasional(): User
    {
        return User::factory()->create(['role' => Role::TeknisiOperasional]);
    }

    private function dataValid(array $ubah = []): array
    {
        $businessId = Business::query()->value('id');
        $tankId = $businessId
            ? Tank::forPoint($businessId, InstallationPoint::Outlet)->id
            : null;

        return [
            'business_id' => $businessId,
            'device_code' => 'EC-OUT-01',
            'name' => 'Sensor outlet',
            'tank_id' => $tankId,
            'installed_at' => now()->toDateString(),
            ...$ubah,
        ];
    }

    private function daftarkanPerangkat(): TestResponse
    {
        return $this->actingAs($this->teknisiOperasional())
            ->followingRedirects()
            ->post(route('teknisi.perangkat.store'), $this->dataValid());
    }

    private function tokenDari(TestResponse $response): string
    {
        $this->assertMatchesRegularExpression('/wsd_[A-Za-z0-9]{60}/', $response->getContent());

        preg_match('/wsd_[A-Za-z0-9]{60}/', $response->getContent(), $cocok);

        return $cocok[0];
    }
}
