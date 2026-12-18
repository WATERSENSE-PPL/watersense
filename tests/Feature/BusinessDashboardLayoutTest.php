<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Business;
use App\Models\Device;
use App\Models\LabData;
use App\Models\SensorData;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BusinessDashboardLayoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_menampilkan_sensor_dan_tahapan_dengan_rincian_lab_di_tahapan(): void
    {
        $owner = User::factory()->create(['role' => Role::PelakuUsaha]);
        $business = Business::factory()->create(['owner_id' => $owner->id]);
        LabData::factory()->create([
            'business_id' => $business->id,
            'device_id' => null,
            'input_by' => $owner->id,
            'waste_type' => 'raw',
            'process_stage' => 'pembentukan',
        ]);

        $this->actingAs($owner)
            ->get(route('usaha.dashboard'))
            ->assertOk()
            ->assertSeeInOrder([
                'Ringkasan keseluruhan',
                'Pembacaan sensor',
                'Tahapan pengolahan',
                'Rincian keseluruhan',
                'Sampel limbah',
                'Sampel olahan',
                'Lab vs sensor',
                'Awal vs olahan',
                'Sampel air limbah',
            ])
            ->assertDontSee('Rincian hasil laboratorium')
            ->assertDontSee('usaha dengan catatan sampel')
            ->assertDontSee('dashboard-search', false);
    }

    public function test_pembacaan_sensor_disajikan_dalam_dropdown_per_perangkat(): void
    {
        $owner = User::factory()->create(['role' => Role::PelakuUsaha]);
        $business = Business::factory()->create(['owner_id' => $owner->id]);
        $device = Device::factory()->create([
            'business_id' => $business->id,
            'device_code' => 'WS-DASHBOARD-01',
        ]);
        SensorData::factory()->create([
            'device_id' => $device->id,
            'ph' => 7.2,
            'turbidity' => 12.5,
            'tds' => 850,
            'temperature' => 28.5,
        ]);

        $this->actingAs($owner)
            ->get(route('usaha.dashboard'))
            ->assertOk()
            ->assertSee('WS-DASHBOARD-01')
            ->assertSee('aria-controls="sensor-detail-'.$device->id.'"', false)
            ->assertSee('id="sensor-detail-'.$device->id.'"', false)
            ->assertSee('x-show="openSensor === '.$device->id.'"', false)
            ->assertSee('12.5');
    }

    public function test_pemberitahuan_tertutup_secara_default_dan_link_semua_tersedia(): void
    {
        $owner = User::factory()->create(['role' => Role::PelakuUsaha]);

        $this->actingAs($owner)
            ->get(route('usaha.dashboard'))
            ->assertOk()
            ->assertSee('notificationsOpen: false', false)
            ->assertSee('@click="notificationsOpen = !notificationsOpen"', false)
            ->assertSee(':aria-expanded="notificationsOpen"', false)
            ->assertSee('grid-rows-[0fr]', false)
            ->assertSee('Notifikasi belum dibaca: 0')
            ->assertSee('Lihat semua')
            ->assertSee('Belum ada pemberitahuan.');
    }

    public function test_rincian_tahap_memilih_sampel_yang_tersedia_dan_tidak_muncul_tanpa_sampel(): void
    {
        $owner = User::factory()->create(['role' => Role::PelakuUsaha]);
        $business = Business::factory()->create(['owner_id' => $owner->id]);
        LabData::factory()->create([
            'business_id' => $business->id,
            'device_id' => null,
            'input_by' => $owner->id,
            'waste_type' => 'treated',
            'process_stage' => 'pembentukan',
        ]);

        $response = $this->actingAs($owner)
            ->get(route('usaha.dashboard'))
            ->assertOk()
            ->assertSee("selectedDetail: 'treated'", false);

        $this->assertSame(
            1,
            substr_count($response->getContent(), 'role="group" aria-label="Pilih rincian"')
        );
    }
}
