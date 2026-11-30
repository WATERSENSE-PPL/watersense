<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Business;
use App\Models\Device;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LabDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_teknisi_operasional_bisa_menyimpan_data_lab_valid(): void
    {
        $user = User::factory()->create(['role' => Role::TeknisiOperasional]);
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
        $user = User::factory()->create(['role' => Role::TeknisiOperasional]);
        $business = Business::factory()->create(['owner_id' => $user->id]);

        $this->actingAs($user)->post('/lab-data', [
            'business_id' => $business->id,
            'waste_type' => 'invalid',
            'sampled_at' => now()->addDay()->toDateString(),
            'ph' => 20,
        ])->assertSessionHasErrors(['waste_type', 'sampled_at', 'ph']);
    }

    public function test_perangkat_lab_harus_milik_usaha_yang_dipilih(): void
    {
        $teknisi = User::factory()->create(['role' => Role::TeknisiOperasional]);
        $usahaInput = Business::factory()->create();
        $usahaPerangkat = Business::factory()->create();
        $device = Device::factory()->create(['business_id' => $usahaPerangkat->id]);

        $this->actingAs($teknisi)
            ->from('/lab-data/create')
            ->post('/lab-data', [
                'business_id' => $usahaInput->id,
                'device_id' => $device->id,
                'waste_type' => 'raw',
                'sampled_at' => now()->toDateString(),
            ])
            ->assertRedirect('/lab-data/create')
            ->assertSessionHasErrors('device_id');

        $this->assertDatabaseCount('lab_data', 0);
    }
}
