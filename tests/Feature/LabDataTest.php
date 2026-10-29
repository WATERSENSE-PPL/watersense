<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Business;
use App\Models\Device;
use App\Models\LabData;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LabDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_teknisi_bisa_menyimpan_data_lab_valid(): void
    {
        $user = User::factory()->create(['role' => Role::Teknisi]);
        $business = Business::factory()->create(['owner_id' => $user->id]);

        $response = $this->actingAs($user)->post('/lab-data', [
            'business_id' => $business->id,
            'device_id' => Device::factory()->create(['business_id' => $business->id])->id,
            'waste_type' => 'raw',
            'process_stage' => 'pembentukan',
            'sampled_at' => now()->toDateString(),
            'ph' => 6.5,
            'bod' => 150,
            'cod' => 320,
            'tss' => 55,
            'oil_grease' => 18,
        ]);

        $response->assertRedirect('/lab-data');
        $this->assertDatabaseHas('lab_data', ['business_id' => $business->id, 'input_by' => $user->id]);
    }

    public function test_teknisi_operasional_bisa_menginput_kedua_jenis_limbah(): void
    {
        $user = User::factory()->create(['role' => Role::TeknisiOperasional]);
        $business = Business::factory()->create();

        $this->actingAs($user)
            ->get('/lab-data')
            ->assertOk()
            ->assertSee('Input Data Lab');

        $this->actingAs($user)
            ->get('/lab-data/create')
            ->assertOk()
            ->assertSee('Limbah kotor')
            ->assertSee('Limbah yang sudah diolah');

        foreach (['raw', 'treated'] as $wasteType) {
            $this->actingAs($user)->post('/lab-data', [
                'business_id' => $business->id,
                'waste_type' => $wasteType,
                'sampled_at' => now()->toDateString(),
                'ph' => 7.1,
            ])->assertRedirect('/lab-data');

            $this->assertDatabaseHas('lab_data', [
                'business_id' => $business->id,
                'input_by' => $user->id,
                'waste_type' => $wasteType,
            ]);
        }
    }

    public function test_daftar_hasil_lab_bisa_difilter_berdasarkan_usaha_tanggal_dan_jenis_limbah(): void
    {
        $user = User::factory()->create(['role' => Role::TeknisiOperasional]);
        $business = Business::factory()->create();
        $date = now()->toDateString();

        LabData::factory()->create([
            'business_id' => $business->id,
            'input_by' => $user->id,
            'sampled_at' => $date,
            'waste_type' => 'raw',
            'lab_name' => 'Lab Limbah Kotor',
        ]);
        LabData::factory()->create([
            'business_id' => $business->id,
            'input_by' => $user->id,
            'sampled_at' => $date,
            'waste_type' => 'treated',
            'lab_name' => 'Lab Limbah Olahan',
        ]);

        $this->actingAs($user)
            ->get(route('lab-data.index', [
                'business_id' => $business->id,
                'date' => $date,
                'waste_type' => 'treated',
            ]))
            ->assertOk()
            ->assertSee('Lab Limbah Olahan')
            ->assertDontSee('Lab Limbah Kotor');
    }

    public function test_pelaku_usaha_dan_pengawas_tidak_bisa_menyimpan(): void
    {
        $businessOwner = User::factory()->create(['role' => Role::PelakuUsaha]);
        $business = Business::factory()->create(['owner_id' => $businessOwner->id]);
        $device = Device::factory()->create(['business_id' => $business->id]);

        $this->actingAs($businessOwner)->post('/lab-data', [
            'business_id' => $business->id,
            'device_id' => $device->id,
            'waste_type' => 'raw',
            'sampled_at' => now()->toDateString(),
        ])->assertStatus(403);

        $pengawas = User::factory()->create(['role' => Role::PengawasKawasan]);
        $this->actingAs($pengawas)->post('/lab-data', [
            'business_id' => $business->id,
            'device_id' => $device->id,
            'waste_type' => 'raw',
            'sampled_at' => now()->toDateString(),
        ])->assertStatus(403);
    }

    public function test_validasi_gagal_untuk_input_lab_invalid(): void
    {
        $user = User::factory()->create(['role' => Role::Teknisi]);
        $business = Business::factory()->create(['owner_id' => $user->id]);

        $this->actingAs($user)->post('/lab-data', [
            'business_id' => $business->id,
            'waste_type' => 'invalid',
            'sampled_at' => now()->addDay()->toDateString(),
            'ph' => 20,
        ])->assertSessionHasErrors(['waste_type', 'sampled_at', 'ph']);
    }

    public function test_data_lab_harus_memiliki_minimal_satu_hasil_pengujian(): void
    {
        $user = User::factory()->create(['role' => Role::TeknisiOperasional]);
        $business = Business::factory()->create();

        $this->actingAs($user)->post('/lab-data', [
            'business_id' => $business->id,
            'waste_type' => 'raw',
            'sampled_at' => now()->toDateString(),
        ])->assertSessionHasErrors(['ph', 'bod', 'cod', 'tss', 'oil_grease']);

        $this->assertDatabaseCount('lab_data', 0);
    }

    public function test_perangkat_harus_termasuk_ke_usaha_yang_dipilih(): void
    {
        $user = User::factory()->create(['role' => Role::TeknisiOperasional]);
        $business = Business::factory()->create();
        $otherBusiness = Business::factory()->create();
        $device = Device::factory()->create(['business_id' => $otherBusiness->id]);

        $this->actingAs($user)->post('/lab-data', [
            'business_id' => $business->id,
            'device_id' => $device->id,
            'waste_type' => 'raw',
            'sampled_at' => now()->toDateString(),
        ])->assertSessionHasErrors('device_id');
    }
}
