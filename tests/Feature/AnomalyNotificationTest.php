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

        $teknisi = User::factory()->create(['role' => Role::Teknisi]);
        $pengawas = User::factory()->create(['role' => Role::PengawasKawasan]);
        $owner = User::factory()->create(['role' => Role::PelakuUsaha]);
        $business = Business::factory()->create(['owner_id' => $owner->id]);
        $device = Device::factory()->create(['business_id' => $business->id]);
        $sensor = SensorData::factory()->create(['device_id' => $device->id, 'ph' => 10.5]);

        event(new SensorDataReceived($sensor));

        Notification::assertNotSentTo($teknisi, AnomalyAlarmNotification::class);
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

    public function test_teknisi_melihat_pintu_masuk_notifikasi_di_navigasi(): void
    {
        $teknisi = User::factory()->create(['role' => Role::TeknisiOperasional]);

        $response = $this->actingAs($teknisi)->get(route('notifications.index'));

        $response->assertOk()
            ->assertSee('aria-label="Notifikasi"', false);
    }
}
