<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Business;
use App\Models\Device;
use App\Models\LabData;
use App\Models\SensorData;
use App\Models\User;
use App\Notifications\AnomalyWarningNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Tests\TestCase;

class SensorDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_sensor_reading_anomaly_notifies_the_related_business_owner(): void
    {
        Notification::fake();

        $owner = User::factory()->create(['role' => Role::PelakuUsaha]);
        $unrelatedOwner = User::factory()->create(['role' => Role::PelakuUsaha]);
        $business = Business::factory()->create(['owner_id' => $owner->id]);
        $device = Device::factory()->create(['business_id' => $business->id]);
        $operator = User::factory()->create(['role' => Role::TeknisiOperasional]);

        $this->actingAs($operator)
            ->post(route('teknisi.sensor-data.store'), [
                'device_id' => $device->id,
                'ph' => 10.5,
            ])
            ->assertRedirect(route('teknisi.sensor-data.create'));

        $this->assertDatabaseHas('sensor_data', [
            'device_id' => $device->id,
            'ph' => 10.5,
        ]);
        $this->assertDatabaseHas('incidents', [
            'business_id' => $business->id,
            'parameter' => 'ph',
            'severity' => 'critical',
        ]);
        Notification::assertSentTo($owner, AnomalyWarningNotification::class);
        Notification::assertNotSentTo($unrelatedOwner, AnomalyWarningNotification::class);
    }

    public function test_normal_sensor_reading_does_not_create_incident_or_notify_owner(): void
    {
        Notification::fake();

        $owner = User::factory()->create(['role' => Role::PelakuUsaha]);
        $business = Business::factory()->create(['owner_id' => $owner->id]);
        $device = Device::factory()->create(['business_id' => $business->id]);
        $operator = User::factory()->create(['role' => Role::TeknisiOperasional]);

        $this->actingAs($operator)
            ->post(route('teknisi.sensor-data.store'), [
                'device_id' => $device->id,
                'ph' => 7,
            ])
            ->assertRedirect(route('teknisi.sensor-data.create'));

        $this->assertDatabaseHas('sensor_data', [
            'device_id' => $device->id,
            'ph' => 7,
        ]);
        $this->assertDatabaseCount('incidents', 0);
        Notification::assertNothingSent();
    }

    public function test_business_owner_can_view_and_mark_anomaly_notification_read(): void
    {
        $owner = User::factory()->create(['role' => Role::PelakuUsaha]);
        $notification = $owner->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => AnomalyWarningNotification::class,
            'data' => [
                'severity' => 'critical',
                'parameter' => 'ph',
                'value' => 10.5,
                'message' => 'Lakukan tindakan pencegahan.',
            ],
        ]);

        $this->actingAs($owner)
            ->get(route('usaha.dashboard'))
            ->assertOk()
            ->assertSee('Pemberitahuan terbaru')
            ->assertSee('Anomali kritis')
            ->assertSee('10.5');

        $this->actingAs($owner)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Peringatan anomali kualitas air dan surat dari pengawas kawasan')
            ->assertSee('Tandai dibaca');

        $this->actingAs($owner)
            ->post(route('notifications.read', $notification->id))
            ->assertRedirect();

        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_business_owner_can_compare_lab_results_and_sensor_ph_for_all_treatment_stages(): void
    {
        $owner = User::factory()->create(['role' => Role::PelakuUsaha]);
        $business = Business::factory()->create(['owner_id' => $owner->id]);
        $inputDevice = Device::factory()->create([
            'business_id' => $business->id,
            'device_code' => 'EC-IN-01',
        ]);
        $outputDevice = Device::factory()->create([
            'business_id' => $business->id,
            'device_code' => 'EC-OUT-01',
        ]);
        $inputSampledAt = now()->subDay()->toDateString();
        $outputSampledAt = now()->toDateString();

        foreach (['pembentukan', 'destabilisasi', 'agregasi', 'pemisahan'] as $stage) {
            foreach ([
                'raw' => ['ph' => 6, 'bod' => 100, 'cod' => 200, 'tss' => 50, 'oil_grease' => 10],
                'treated' => ['ph' => 7, 'bod' => 80, 'cod' => 150, 'tss' => 35, 'oil_grease' => 5],
            ] as $wasteType => $measurements) {
                LabData::factory()->create([
                    'business_id' => $business->id,
                    'device_id' => $wasteType === 'raw' ? $inputDevice->id : $outputDevice->id,
                    'input_by' => $owner->id,
                    'process_stage' => $stage,
                    'waste_type' => $wasteType,
                    'sampled_at' => $wasteType === 'raw' ? $inputSampledAt : $outputSampledAt,
                    ...$measurements,
                ]);
            }
        }

        SensorData::factory()->create([
            'device_id' => $inputDevice->id,
            'ph' => 7.5,
            'recorded_at' => $inputSampledAt.' 10:00:00',
        ]);
        SensorData::factory()->create([
            'device_id' => $outputDevice->id,
            'ph' => 8,
            'recorded_at' => now(),
        ]);
        SensorData::factory()->create([
            'device_id' => $inputDevice->id,
            'ph' => 9,
            'recorded_at' => now(),
        ]);

        $response = $this->actingAs($owner)->get(route('usaha.dashboard'));

        $response->assertOk()
            ->assertSee('Pembentukan koagulan')
            ->assertSee('Destabilisasi kontaminan')
            ->assertSee('Agregasi dan pembentukan flok')
            ->assertSee('Pemisahan')
            ->assertSee('EC-IN-01')
            ->assertSee('EC-OUT-01')
            ->assertSee('Lab 6 — sensor 7.5')
            ->assertSee('Lab 7 — sensor 8')
            ->assertSee('selisih sensor − lab:')
            ->assertSee('+1,50')
            ->assertDontSee('Lab 6 — sensor 9')
            ->assertDontSee('Sampel awal adalah limbah kotor')
            ->assertDontSee('Perbandingan belum tersedia.')
            ->assertDontSee('Belum ada catatan sampel air olahan')
            ->assertSee('-20,00 mg/L');

        $this->assertSame(
            4,
            substr_count($response->getContent(), 'Perbandingan pengukuran awal dan akhir')
        );
    }

    public function test_dashboard_compares_samples_from_different_devices_but_requires_matching_device_and_date_for_sensor(): void
    {
        $owner = User::factory()->create(['role' => Role::PelakuUsaha]);
        $business = Business::factory()->create(['owner_id' => $owner->id]);
        $rawDevice = Device::factory()->create(['business_id' => $business->id]);
        $treatedDevice = Device::factory()->create(['business_id' => $business->id]);
        $sampledAt = now()->subDay()->toDateString();

        LabData::factory()->create([
            'business_id' => $business->id,
            'device_id' => $rawDevice->id,
            'input_by' => $owner->id,
            'process_stage' => 'agregasi',
            'waste_type' => 'raw',
            'sampled_at' => $sampledAt,
            'ph' => 6,
        ]);
        LabData::factory()->create([
            'business_id' => $business->id,
            'device_id' => $treatedDevice->id,
            'input_by' => $owner->id,
            'process_stage' => 'agregasi',
            'waste_type' => 'treated',
            'sampled_at' => $sampledAt,
            'ph' => 7,
        ]);
        SensorData::factory()->create([
            'device_id' => $rawDevice->id,
            'ph' => 8,
            'recorded_at' => now(),
        ]);

        $this->actingAs($owner)
            ->get(route('usaha.dashboard'))
            ->assertOk()
            ->assertSee('Perbandingan pengukuran awal dan akhir')
            ->assertSee('Perangkat:')
            ->assertSee('Perbandingan belum tersedia untuk sampel dan sensor pada tanggal yang sama.')
            ->assertDontSee('Perbandingan belum tersedia.')
            ->assertDontSee('Lab 6 — sensor 8');
    }

    public function test_dashboard_compares_lab_samples_when_a_sample_is_not_linked_to_a_device(): void
    {
        $owner = User::factory()->create(['role' => Role::PelakuUsaha]);
        $business = Business::factory()->create(['owner_id' => $owner->id]);
        $rawDevice = Device::factory()->create(['business_id' => $business->id]);

        LabData::factory()->create([
            'business_id' => $business->id,
            'device_id' => $rawDevice->id,
            'input_by' => $owner->id,
            'process_stage' => 'pembentukan',
            'waste_type' => 'raw',
            'sampled_at' => now()->subDay()->toDateString(),
            'ph' => 6,
        ]);
        LabData::factory()->create([
            'business_id' => $business->id,
            'device_id' => null,
            'input_by' => $owner->id,
            'process_stage' => 'pembentukan',
            'waste_type' => 'treated',
            'sampled_at' => now()->toDateString(),
            'ph' => 8,
        ]);

        $this->actingAs($owner)
            ->get(route('usaha.dashboard'))
            ->assertOk()
            ->assertSee('Tidak dikaitkan ke perangkat')
            ->assertSee('+2,00');
    }

    public function test_dashboard_does_not_pair_lab_samples_from_different_businesses(): void
    {
        $owner = User::factory()->create(['role' => Role::PelakuUsaha]);
        $inputBusiness = Business::factory()->create(['owner_id' => $owner->id]);
        $outputBusiness = Business::factory()->create(['owner_id' => $owner->id]);
        $inputDevice = Device::factory()->create(['business_id' => $inputBusiness->id]);
        $outputDevice = Device::factory()->create(['business_id' => $outputBusiness->id]);
        $sampledAt = now()->toDateString();

        LabData::factory()->create([
            'business_id' => $inputBusiness->id,
            'device_id' => $inputDevice->id,
            'input_by' => $owner->id,
            'process_stage' => 'agregasi',
            'waste_type' => 'raw',
            'sampled_at' => $sampledAt,
        ]);
        LabData::factory()->create([
            'business_id' => $outputBusiness->id,
            'device_id' => $outputDevice->id,
            'input_by' => $owner->id,
            'process_stage' => 'agregasi',
            'waste_type' => 'treated',
            'sampled_at' => $sampledAt,
        ]);

        $response = $this->actingAs($owner)->get(route('usaha.dashboard'));

        $response->assertOk()
            ->assertSee('Sampel air limbah sudah dicatat. Belum ada catatan sampel air olahan untuk tahap ini.')
            ->assertDontSee('Sampel awal adalah limbah kotor')
            ->assertDontSee('Perbandingan belum tersedia.');
        $this->assertSame(
            1,
            substr_count($response->getContent(), 'Sampel air limbah sudah dicatat.')
        );
    }

    public function test_sensor_reading_form_is_limited_to_operational_technicians(): void
    {
        $owner = User::factory()->create(['role' => Role::PelakuUsaha]);

        $this->actingAs($owner)
            ->get(route('teknisi.sensor-data.create'))
            ->assertForbidden();
    }

    public function test_business_dashboard_uses_the_same_connection_status_as_device_monitoring(): void
    {
        $owner = User::factory()->create(['role' => Role::PelakuUsaha]);
        $business = Business::factory()->create(['owner_id' => $owner->id]);
        Device::factory()->create([
            'business_id' => $business->id,
            'device_code' => 'WS-OFFLINE-01',
            'status' => 'online',
            'last_seen_at' => now()->subMinutes(Device::offlineAfterMinutes() + 1),
        ]);
        Device::factory()->create([
            'business_id' => $business->id,
            'device_code' => 'WS-ONLINE-01',
            'status' => 'offline',
            'last_seen_at' => now(),
        ]);

        $this->actingAs($owner)
            ->get(route('usaha.dashboard'))
            ->assertOk()
            ->assertSeeText('1 / 2')
            ->assertSeeInOrder(['WS-OFFLINE-01', 'Offline', 'WS-ONLINE-01', 'Online']);
    }

    public function test_business_dashboard_renders_warning_letter_notifications_with_a_link(): void
    {
        $owner = User::factory()->create(['role' => Role::PelakuUsaha]);
        $owner->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'App\\Notifications\\WarningLetterNotification',
            'data' => [
                'letter_id' => 123,
                'subject' => 'Perbaiki pengolahan limbah cair',
                'message' => 'Tindak lanjut diperlukan.',
            ],
        ]);

        $this->actingAs($owner)
            ->get(route('usaha.dashboard'))
            ->assertOk()
            ->assertSee('Surat dari pengawas')
            ->assertSee('Perbaiki pengolahan limbah cair')
            ->assertSee('Buka surat')
            ->assertSee(route('usaha.surat.show', 123), false)
            ->assertDontSee('Peringatan anomali — PARAMETER: —');
    }
}
