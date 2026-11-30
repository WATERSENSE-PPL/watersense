<?php

namespace Tests\Feature;

use App\Enums\InstallationPoint;
use App\Enums\Role;
use App\Models\Area;
use App\Models\Business;
use App\Models\Device;
use App\Models\SensorData;
use App\Models\Tank;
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

    public function test_dashboard_teknisi_menampilkan_monitoring_dan_memperbarui_otomatis(): void
    {
        $device = Device::factory()->create(['device_code' => 'WS-DASHBOARD-01']);
        SensorData::factory()->create([
            'device_id' => $device->id,
            'ph' => 7.35,
            'recorded_at' => now(),
        ]);

        $this->actingAs($this->teknisiOperasional())
            ->get(route('teknisi.dashboard'))
            ->assertOk()
            ->assertSee('Monitoring Real-time')
            ->assertSee('Alur kerja operasional')
            ->assertSee('Tahap 1')
            ->assertSee('WS-DASHBOARD-01')
            ->assertSee('Aman')
            ->assertSee('Online')
            ->assertSee('7,35')
            ->assertSee('sm:grid-cols-4', false)
            ->assertSee('const latestEndpoint = "\/teknisi\/monitoring-ec\/latest";', false)
            ->assertSee('setInterval(refreshMonitoring, 5000)', false)
            ->assertDontSee(route('teknisi.ec.monitor'));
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
        $area = Area::create(['name' => 'Kawasan Historis']);
        $pengawas->areas()->attach($area);
        $business = Business::factory()->create(['area_id' => $area->id]);
        $tank = Tank::forPoint($business->id, InstallationPoint::Inlet);
        $device = Device::factory()->create([
            'business_id' => $business->id,
            'tank_id' => $tank->id,
            'device_code' => 'WS-HIST-01',
        ]);
        $outletTank = Tank::forPoint($business->id, InstallationPoint::Outlet);
        $outletDevice = Device::factory()->create([
            'business_id' => $business->id,
            'tank_id' => $outletTank->id,
            'device_code' => 'WS-HIST-OUT-01',
        ]);
        SensorData::factory()->create([
            'device_id' => $device->id,
            'ph' => 7.45,
            'recorded_at' => now()->startOfDay()->addHours(10),
        ]);
        SensorData::factory()->create([
            'device_id' => $device->id,
            'ph' => 7.85,
            'ec' => 930.5,
            'recorded_at' => now()->startOfDay()->addHours(11),
        ]);
        SensorData::factory()->create([
            'device_id' => $outletDevice->id,
            'ph' => 8.2,
            'turbidity' => 60,
            'ec' => 1100,
            'recorded_at' => now()->startOfDay()->addHours(10),
        ]);
        SensorData::factory()->create([
            'device_id' => $device->id,
            'ph' => 6.55,
            'recorded_at' => now()->subDays(3),
        ]);
        $filteredBusiness = Business::factory()->create([
            'area_id' => $area->id,
            'name' => 'Usaha Lain di Kawasan',
        ]);
        $filteredTank = Tank::forPoint($filteredBusiness->id, InstallationPoint::Inlet);
        $filteredDevice = Device::factory()->create([
            'business_id' => $filteredBusiness->id,
            'tank_id' => $filteredTank->id,
            'device_code' => 'WS-FILTER-01',
        ]);
        SensorData::factory()->create([
            'device_id' => $filteredDevice->id,
            'ph' => 4.56,
            'recorded_at' => now()->startOfDay()->addHours(12),
        ]);
        $otherArea = Area::create(['name' => 'Kawasan Lain']);
        $otherBusiness = Business::factory()->create(['area_id' => $otherArea->id]);
        $otherTank = Tank::forPoint($otherBusiness->id, InstallationPoint::Inlet);
        $otherDevice = Device::factory()->create([
            'business_id' => $otherBusiness->id,
            'tank_id' => $otherTank->id,
            'device_code' => 'WS-OTHER-01',
        ]);
        SensorData::factory()->create([
            'device_id' => $otherDevice->id,
            'ph' => 9.99,
            'recorded_at' => now()->startOfDay()->addHours(12),
        ]);

        $this->actingAs($pengawas)
            ->get(route('pengawas.histori-data', [
                'from' => now()->toDateString(),
                'to' => now()->toDateString(),
                'business_id' => $business->id,
            ]))
            ->assertOk()
            ->assertSee('WS-HIST-01')
            ->assertSee('WS-HIST-OUT-01')
            ->assertSee('Inlet')
            ->assertSee('Outlet')
            ->assertSee('7,85')
            ->assertSee('8,20')
            ->assertSee('930,50')
            ->assertSee('1.100,00')
            ->assertSee('11:00 WIB')
            ->assertSee('10:00 WIB')
            ->assertSee('Kritis')
            ->assertSee('Usaha Lain di Kawasan')
            ->assertDontSee('7,45')
            ->assertDontSee('6,55')
            ->assertDontSee('WS-FILTER-01')
            ->assertDontSee('4,56')
            ->assertDontSee('WS-OTHER-01')
            ->assertDontSee('9,99');

        $this->actingAs($pengawas)
            ->post(route('pengawas.histori-data'))
            ->assertStatus(405);
    }

    public function test_histori_memaginasi_tanggal_dan_menampilkan_empty_state(): void
    {
        $pengawas = User::factory()->create(['role' => Role::PengawasKawasan]);
        $area = Area::create(['name' => 'Kawasan Paginasi']);
        $pengawas->areas()->attach($area);
        $business = Business::factory()->create(['area_id' => $area->id]);
        $tank = Tank::forPoint($business->id, InstallationPoint::Inlet);
        $device = Device::factory()->create([
            'business_id' => $business->id,
            'tank_id' => $tank->id,
        ]);

        foreach (range(0, 25) as $daysAgo) {
            SensorData::factory()->create([
                'device_id' => $device->id,
                'recorded_at' => now()->startOfDay()->subDays($daysAgo)->addHours(12),
            ]);
        }

        $this->actingAs($pengawas)
            ->get(route('pengawas.histori-data'))
            ->assertOk()
            ->assertSee('page=2');

        $this->actingAs($pengawas)
            ->get(route('pengawas.histori-data', [
                'from' => now()->addDays(2)->toDateString(),
                'to' => now()->addDays(3)->toDateString(),
                'business_id' => $business->id,
            ]))
            ->assertOk()
            ->assertSee('Tidak ada data sensor untuk usaha dan periode yang dipilih.');
    }

    private function teknisiOperasional(): User
    {
        return User::factory()->create(['role' => Role::TeknisiOperasional]);
    }
}
