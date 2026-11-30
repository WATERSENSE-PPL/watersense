<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Device;
use App\Models\SensorData;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WaterQualityMonitoringTest extends TestCase
{
    use RefreshDatabase;

    public function test_badge_mengikuti_hasil_perhitungan_backend(): void
    {
        $this->bacaan('RX-HIJAU', ['ph' => 7.0, 'turbidity' => 10, 'tds' => 500]);
        $this->bacaan('RX-KUNING', ['ph' => 9.5, 'turbidity' => 10, 'tds' => 500]);
        $this->bacaan('RX-MERAH', ['ph' => 11.0, 'turbidity' => 10, 'tds' => 500]);
        Device::factory()->create(['device_code' => 'RX-KOSONG']);

        $this->actingAs($this->teknisiOperasional())
            ->get(route('teknisi.reaktor.index'))
            ->assertOk()
            ->assertSee('RX-HIJAU')
            ->assertSee('data-status="green"', false)
            ->assertSee('data-status="yellow"', false)
            ->assertSee('data-status="red"', false)
            ->assertSee('data-status="none"', false)
            ->assertSee('bg-emerald-100 text-emerald-900', false)
            ->assertSee('bg-amber-100 text-amber-900', false)
            ->assertSee('bg-red-100 text-red-900', false)
            ->assertSee('pH 11,00 di atas batas kritis 10,50');
    }

    public function test_reaktor_paling_rawan_tampil_paling_atas(): void
    {
        $this->bacaan('RX-A-HIJAU', ['ph' => 7.0]);
        $this->bacaan('RX-B-MERAH', ['ph' => 11.0]);

        $this->actingAs($this->teknisiOperasional())
            ->get(route('teknisi.reaktor.index'))
            ->assertSeeInOrder(['RX-B-MERAH', 'RX-A-HIJAU']);
    }

    public function test_hanya_pembacaan_terbaru_yang_dinilai(): void
    {
        $device = $this->bacaan('RX-PULIH', ['ph' => 11.0], now()->subHour());
        SensorData::factory()->create(['device_id' => $device->id, 'ph' => 7.0, 'recorded_at' => now()]);

        $this->actingAs($this->teknisiOperasional())
            ->get(route('teknisi.reaktor.index'))
            ->assertOk()
            ->assertSee('data-status="green"', false)
            ->assertDontSee('data-status="red"', false);
    }

    public function test_pembaruan_otomatis_mengembalikan_html_terbaru(): void
    {
        $this->bacaan('RX-LIVE', ['ph' => 5.0]);

        $html = $this->actingAs($this->teknisiOperasional())
            ->getJson(route('teknisi.reaktor.latest'))
            ->assertOk()
            ->assertJsonStructure(['html', 'server_time'])
            ->json('html');

        $this->assertStringContainsString('RX-LIVE', $html);
        $this->assertStringContainsString('data-status="red"', $html);
    }

    public function test_tanpa_reaktor_menampilkan_ajakan_mendaftarkan(): void
    {
        $this->actingAs($this->teknisiOperasional())
            ->get(route('teknisi.reaktor.index'))
            ->assertOk()
            ->assertSee('Belum ada reaktor terdaftar')
            ->assertSee(route('teknisi.perangkat.create'));
    }

    public function test_role_lain_tidak_boleh_membuka_halaman(): void
    {
        foreach ([Role::PelakuUsaha, Role::PengawasKawasan] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]))
                ->get(route('teknisi.reaktor.index'))
                ->assertForbidden();
        }
    }

    private function bacaan(string $kode, array $nilai, $waktu = null): Device
    {
        $device = Device::factory()->create(['device_code' => $kode]);
        SensorData::factory()->create([
            'device_id' => $device->id,
            ...$nilai,
            'recorded_at' => $waktu ?? now(),
        ]);

        return $device;
    }

    private function teknisiOperasional(): User
    {
        return User::factory()->create(['role' => Role::TeknisiOperasional]);
    }
}
