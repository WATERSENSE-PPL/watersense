<?php

namespace Tests\Feature;

use App\Enums\InstallationPoint;
use App\Models\Area;
use App\Models\Business;
use App\Models\Device;
use App\Models\Tank;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseRedesignTest extends TestCase
{
    use RefreshDatabase;

    public function test_perangkat_otomatis_terhubung_ke_bak_sesuai_titik_pemasangan(): void
    {
        $business = Business::factory()->create();

        $device = Device::factory()->create([
            'business_id' => $business->id,
            'installation_point' => InstallationPoint::Treatment,
        ]);

        $this->assertNotNull($device->tank_id);
        $this->assertSame($business->id, $device->tank->business_id);
        $this->assertSame(InstallationPoint::Treatment, $device->tank->type);
    }

    public function test_perangkat_di_titik_yang_sama_memakai_bak_yang_sama(): void
    {
        $business = Business::factory()->create();

        $pertama = Device::factory()->create(['business_id' => $business->id, 'installation_point' => InstallationPoint::Outlet]);
        $kedua = Device::factory()->create(['business_id' => $business->id, 'installation_point' => InstallationPoint::Outlet]);

        $this->assertSame($pertama->tank_id, $kedua->tank_id);
        $this->assertSame(1, Tank::count());
    }

    public function test_pindah_titik_pemasangan_memindahkan_bak(): void
    {
        $device = Device::factory()->create(['installation_point' => InstallationPoint::Inlet]);
        $bakLama = $device->tank_id;

        $device->update(['installation_point' => InstallationPoint::Outlet]);

        $this->assertNotSame($bakLama, $device->tank_id);
        $this->assertSame(InstallationPoint::Outlet, $device->fresh()->tank->type);
    }

    public function test_api_menerima_nilai_ec(): void
    {
        $device = Device::factory()->create();

        $this->withToken($device->issueApiToken())
            ->postJson('/api/sensor-data', ['ph' => 7.1, 'ec' => 820.5])
            ->assertCreated();

        $this->assertDatabaseHas('sensor_data', ['device_id' => $device->id, 'ec' => 820.5]);
    }

    public function test_pengawas_bisa_memegang_beberapa_kawasan(): void
    {
        $pengawas = User::factory()->create();
        $kawasan = collect(['Kawasan A', 'Kawasan B'])->map(fn ($nama) => Area::create(['name' => $nama]));

        $pengawas->areas()->attach($kawasan->pluck('id'));

        $this->assertSame(2, $pengawas->areas()->count());
    }

    public function test_seeder_mengisi_kawasan_dan_bak(): void
    {
        $this->seed();

        $pengawas = User::where('email', 'pengawas@watersense.test')->firstOrFail();
        $usaha = Business::where('name', 'Usaha Demo')->firstOrFail();

        $this->assertTrue($pengawas->areas->contains($usaha->area_id));
        $this->assertNotNull(Device::where('device_code', 'WS-DEMO-01')->value('tank_id'));
    }
}
