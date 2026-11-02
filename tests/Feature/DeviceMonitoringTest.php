<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Device;
use App\Models\SensorData;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeviceMonitoringTest extends TestCase
{
    use RefreshDatabase;

    public function test_semua_perangkat_terdaftar_tampil_di_monitoring(): void
    {
        Device::factory()->create(['device_code' => 'EC-IN-01']);
        Device::factory()->create(['device_code' => 'EC-OUT-01']);

        $this->actingAs($this->teknisiOperasional())
            ->get(route('teknisi.ec.monitor'))
            ->assertOk()
            ->assertSee('EC-IN-01')
            ->assertSee('EC-OUT-01')
            ->assertSee('Belum ada data');
    }

    public function test_pembacaan_terbaru_tiap_perangkat_tampil(): void
    {
        $device = Device::factory()->create();
        SensorData::factory()->create([
            'device_id' => $device->id,
            'ph' => 7.25,
            'recorded_at' => now()->subMinute(),
        ]);
        SensorData::factory()->create([
            'device_id' => $device->id,
            'ph' => 6.15,
            'recorded_at' => now()->subHour(),
        ]);

        $this->actingAs($this->teknisiOperasional())
            ->get(route('teknisi.ec.monitor'))
            ->assertOk()
            ->assertSee('7,25')
            ->assertDontSee('6,15');
    }

    public function test_data_dari_api_muncul_pada_pembaruan_otomatis(): void
    {
        $device = Device::factory()->create(['device_code' => 'WS-API-01']);

        $this->withToken($device->issueApiToken())
            ->post('/api/sensor-data', ['ph' => 7.35, 'tds' => 450])
            ->assertCreated();

        $html = $this->actingAs($this->teknisiOperasional())
            ->getJson(route('teknisi.ec.latest'))
            ->assertOk()
            ->assertJsonStructure(['html', 'server_time'])
            ->json('html');

        $this->assertStringContainsString('WS-API-01', $html);
        $this->assertStringContainsString('7,35', $html);
        $this->assertStringContainsString('450,00', $html);
    }

    public function test_perangkat_baru_muncul_pada_pembaruan_otomatis(): void
    {
        $teknisi = $this->teknisiOperasional();

        $this->actingAs($teknisi)->get(route('teknisi.ec.monitor'))->assertOk();

        Device::factory()->create(['device_code' => 'WS-BARU-01']);

        $html = $this->actingAs($teknisi)->getJson(route('teknisi.ec.latest'))->json('html');

        $this->assertStringContainsString('WS-BARU-01', $html);
    }

    public function test_tidak_ada_input_manual_di_monitoring(): void
    {
        $teknisi = $this->teknisiOperasional();

        $this->actingAs($teknisi)
            ->get(route('teknisi.ec.monitor'))
            ->assertOk()
            ->assertDontSee('Simpan Pembacaan')
            ->assertDontSee('name="ec_value"', false);

        $this->actingAs($teknisi)
            ->post('/teknisi/monitoring-ec', ['sensor_name' => 'Kolam 1', 'ec_value' => 400])
            ->assertMethodNotAllowed();
    }

    public function test_tanpa_perangkat_menampilkan_ajakan_mendaftarkan(): void
    {
        $this->actingAs($this->teknisiOperasional())
            ->get(route('teknisi.ec.monitor'))
            ->assertOk()
            ->assertSee('Belum ada perangkat terdaftar')
            ->assertSee(route('teknisi.perangkat.create'));
    }

    public function test_histori_menampilkan_data_perangkat_sesuai_filter_tanggal(): void
    {
        $pengawas = User::factory()->create(['role' => Role::PengawasKawasan]);
        $device = Device::factory()->create(['device_code' => 'WS-HIST-01']);
        SensorData::factory()->create([
            'device_id' => $device->id,
            'ph' => 7.45,
            'recorded_at' => now()->startOfDay(),
        ]);
        SensorData::factory()->create([
            'device_id' => $device->id,
            'ph' => 6.55,
            'recorded_at' => now()->subDays(3),
        ]);

        $this->actingAs($pengawas)
            ->get(route('pengawas.histori-data', [
                'from' => now()->toDateString(),
                'to' => now()->toDateString(),
            ]))
            ->assertOk()
            ->assertSee('WS-HIST-01')
            ->assertSee('7,45')
            ->assertDontSee('6,55');
    }

    private function teknisiOperasional(): User
    {
        return User::factory()->create(['role' => Role::TeknisiOperasional]);
    }
}
