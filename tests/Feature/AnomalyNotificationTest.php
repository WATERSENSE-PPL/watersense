<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Events\AnomalyDetected;
use App\Events\SensorDataReceived;
use App\Models\Business;
use App\Models\Device;
use App\Models\SensorData;
use App\Models\User;
use App\Notifications\AnomalyWarningNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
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
}
