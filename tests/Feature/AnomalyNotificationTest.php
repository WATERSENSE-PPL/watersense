<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Events\SensorDataReceived;
use App\Models\Business;
use App\Models\Device;
use App\Models\SensorData;
use App\Models\User;
use App\Notifications\AnomalyAlarmNotification;
use App\Notifications\AnomalyWarningNotification;
use App\Notifications\LabDataAnomalyWarningNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AnomalyNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_menerima_notifikasi_ketika_anomali_terdeteksi(): void
    {
        Notification::fake();

        $owner = User::factory()->create(['role' => Role::PelakuUsaha]);
        $business = Business::factory()->create(['owner_id' => $owner->id]);
        $device = Device::factory()->create(['business_id' => $business->id]);
        $sensor = SensorData::factory()->create(['device_id' => $device->id, 'ph' => 10.5]);

        event(new SensorDataReceived($sensor));

        Notification::assertSentTo($owner, AnomalyWarningNotification::class);
    }

    public function test_owner_menerima_notifikasi_untuk_hasil_lab_raw_dan_treated_di_luar_baku_mutu(): void
    {
        Notification::fake();

        $owner = User::factory()->create(['role' => Role::PelakuUsaha]);
        $business = Business::factory()->create(['owner_id' => $owner->id]);
        $teknisi = User::factory()->create(['role' => Role::TeknisiOperasional]);

        $this->actingAs($teknisi)
            ->post(route('lab-data.store'), [
                'business_id' => $business->id,
                'waste_type' => 'raw',
                'sampled_at' => now()->toDateString(),
                'bod' => 31,
            ])
            ->assertRedirect(route('lab-data.index'));

        $this->actingAs($teknisi)
            ->post(route('lab-data.store'), [
                'business_id' => $business->id,
                'waste_type' => 'treated',
                'sampled_at' => now()->toDateString(),
                'cod' => 101,
            ])
            ->assertRedirect(route('lab-data.index'));

        Notification::assertSentToTimes($owner, LabDataAnomalyWarningNotification::class, 2);
        Notification::assertSentTo(
            $owner,
            LabDataAnomalyWarningNotification::class,
            fn (LabDataAnomalyWarningNotification $notification) => $notification->labData->waste_type === 'raw'
                && $notification->anomaly['parameter'] === 'bod'
                && $notification->anomaly['threshold'] === 30.0,
        );
        Notification::assertSentTo(
            $owner,
            LabDataAnomalyWarningNotification::class,
            fn (LabDataAnomalyWarningNotification $notification) => $notification->labData->waste_type === 'treated'
                && $notification->anomaly['parameter'] === 'cod'
                && $notification->anomaly['threshold'] === 100.0,
        );
    }

    public function test_owner_tidak_menerima_notifikasi_untuk_hasil_lab_dalam_baku_mutu(): void
    {
        Notification::fake();

        $owner = User::factory()->create(['role' => Role::PelakuUsaha]);
        $business = Business::factory()->create(['owner_id' => $owner->id]);
        $teknisi = User::factory()->create(['role' => Role::TeknisiOperasional]);

        $this->actingAs($teknisi)
            ->post(route('lab-data.store'), [
                'business_id' => $business->id,
                'waste_type' => 'treated',
                'sampled_at' => now()->toDateString(),
                'ph' => 7,
                'bod' => 30,
                'cod' => 100,
                'tss' => 30,
                'oil_grease' => 5,
            ])
            ->assertRedirect(route('lab-data.index'));

        Notification::assertNotSentTo($owner, LabDataAnomalyWarningNotification::class);
    }

    public function test_owner_lain_tidak_menerima_notifikasi(): void
    {
        Notification::fake();

        $owner = User::factory()->create(['role' => Role::PelakuUsaha]);
        $otherOwner = User::factory()->create(['role' => Role::PelakuUsaha]);
        $business = Business::factory()->create(['owner_id' => $owner->id]);
        $device = Device::factory()->create(['business_id' => $business->id]);
        $sensor = SensorData::factory()->create(['device_id' => $device->id, 'ph' => 10.5]);

        event(new SensorDataReceived($sensor));

        Notification::assertNotSentTo($otherOwner, AnomalyWarningNotification::class);
    }

    public function test_teknisi_operasional_menerima_notifikasi_alarm(): void
    {
        Notification::fake();

        $teknisiA = User::factory()->create(['role' => Role::TeknisiOperasional]);
        $teknisiB = User::factory()->create(['role' => Role::TeknisiOperasional]);
        $owner = User::factory()->create(['role' => Role::PelakuUsaha]);
        $business = Business::factory()->create(['owner_id' => $owner->id]);
        $device = Device::factory()->create(['business_id' => $business->id]);
        $sensor = SensorData::factory()->create(['device_id' => $device->id, 'ph' => 10.5]);

        event(new SensorDataReceived($sensor));

        Notification::assertSentTo($teknisiA, AnomalyAlarmNotification::class);
        Notification::assertSentTo($teknisiB, AnomalyAlarmNotification::class);
        Notification::assertSentTo($owner, AnomalyWarningNotification::class);
    }

    public function test_peran_lain_tidak_menerima_notifikasi_alarm(): void
    {
        Notification::fake();

        $pelakuUsaha = User::factory()->create(['role' => Role::PelakuUsaha]);
        $pengawas = User::factory()->create(['role' => Role::PengawasKawasan]);
        $owner = User::factory()->create(['role' => Role::PelakuUsaha]);
        $business = Business::factory()->create(['owner_id' => $owner->id]);
        $device = Device::factory()->create(['business_id' => $business->id]);
        $sensor = SensorData::factory()->create(['device_id' => $device->id, 'ph' => 10.5]);

        event(new SensorDataReceived($sensor));

        Notification::assertNotSentTo($pelakuUsaha, AnomalyAlarmNotification::class);
        Notification::assertNotSentTo($pengawas, AnomalyAlarmNotification::class);
    }

    public function test_alarm_dan_peringatan_terkirim_persis_sekali(): void
    {
        Notification::fake();

        $teknisi = User::factory()->create(['role' => Role::TeknisiOperasional]);
        $owner = User::factory()->create(['role' => Role::PelakuUsaha]);
        $business = Business::factory()->create(['owner_id' => $owner->id]);
        $device = Device::factory()->create(['business_id' => $business->id]);
        $sensor = SensorData::factory()->create(['device_id' => $device->id, 'ph' => 10.5]);

        event(new SensorDataReceived($sensor));

        Notification::assertSentToTimes($teknisi, AnomalyAlarmNotification::class, 1);
        Notification::assertSentToTimes($owner, AnomalyWarningNotification::class, 1);
    }
}
