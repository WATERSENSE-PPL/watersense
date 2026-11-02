<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Business;
use App\Models\Device;
use App\Models\LabData;
use App\Models\User;
use App\Notifications\AnomalyWarningNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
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

    public function test_teknisi_operasional_bisa_menyimpan_data_lab_valid(): void
    {
        $user = User::factory()->create(['role' => Role::TeknisiOperasional]);
        $business = Business::factory()->create(['owner_id' => $user->id]);

        $response = $this->actingAs($user)->post('/lab-data', [
            'business_id' => $business->id,
            'waste_type' => 'raw',
            'sampled_at' => now()->toDateString(),
        ]);

        $response->assertRedirect('/lab-data');
        $this->assertDatabaseHas('lab_data', ['business_id' => $business->id, 'input_by' => $user->id]);
    }

    public function test_ph_anomali_sampel_treated_membuat_insiden_dan_notifikasi(): void
    {
        Notification::fake();

        $owner = User::factory()->create(['role' => Role::PelakuUsaha]);
        $technician = User::factory()->create(['role' => Role::Teknisi]);
        $business = Business::factory()->create(['owner_id' => $owner->id]);

        $this->actingAs($technician)
            ->post('/lab-data', [
                'business_id' => $business->id,
                'waste_type' => 'treated',
                'sampled_at' => now()->toDateString(),
                'ph' => 10.6,
            ])
            ->assertRedirect('/lab-data');

        $labData = LabData::query()->latest('id')->firstOrFail();

        $this->assertDatabaseHas('incidents', [
            'business_id' => $business->id,
            'device_id' => null,
            'sensor_data_id' => null,
            'lab_data_id' => $labData->id,
            'parameter' => 'ph',
            'value' => 10.6,
            'severity' => 'critical',
        ]);
        Notification::assertSentTo($owner, AnomalyWarningNotification::class);
    }

    public function test_setiap_sampel_raw_anomali_mendapat_insiden_meski_insiden_sebelumnya_aktif(): void
    {
        Notification::fake();

        $owner = User::factory()->create(['role' => Role::PelakuUsaha]);
        $technician = User::factory()->create(['role' => Role::Teknisi]);
        $business = Business::factory()->create(['owner_id' => $owner->id]);
        $device = Device::factory()->create(['business_id' => $business->id]);

        $this->actingAs($technician)->post('/lab-data', [
            'business_id' => $business->id,
            'device_id' => $device->id,
            'waste_type' => 'raw',
            'sampled_at' => now()->toDateString(),
            'ph' => 14,
        ])->assertRedirect('/lab-data');

        $this->actingAs($technician)->post('/lab-data', [
            'business_id' => $business->id,
            'device_id' => $device->id,
            'waste_type' => 'raw',
            'sampled_at' => now()->toDateString(),
            'ph' => 13.5,
        ])->assertRedirect('/lab-data');

        $rawSample = LabData::query()->where('waste_type', 'raw')->latest('id')->firstOrFail();

        $this->assertDatabaseHas('incidents', [
            'business_id' => $business->id,
            'lab_data_id' => $rawSample->id,
            'parameter' => 'ph',
            'value' => 13.5,
            'severity' => 'critical',
        ]);
        $this->assertDatabaseCount('incidents', 2);
        Notification::assertSentToTimes($owner, AnomalyWarningNotification::class, 2);
    }

    public function test_pemrosesan_ulang_sampel_lab_tidak_menggandakan_insiden_atau_notifikasi(): void
    {
        Notification::fake();

        $owner = User::factory()->create(['role' => Role::PelakuUsaha]);
        $technician = User::factory()->create(['role' => Role::Teknisi]);
        $business = Business::factory()->create(['owner_id' => $owner->id]);

        $this->actingAs($technician)->post('/lab-data', [
            'business_id' => $business->id,
            'waste_type' => 'raw',
            'sampled_at' => now()->toDateString(),
            'ph' => 12.5,
        ])->assertRedirect('/lab-data');

        $labData = LabData::query()->latest('id')->firstOrFail();
        event(new \App\Events\LabDataRecorded($labData));

        $this->assertDatabaseCount('incidents', 1);
        Notification::assertSentToTimes($owner, AnomalyWarningNotification::class, 1);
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
}
