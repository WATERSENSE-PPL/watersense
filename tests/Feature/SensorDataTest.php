<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Business;
use App\Models\Device;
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

    public function test_sensor_reading_form_is_limited_to_operational_technicians(): void
    {
        $owner = User::factory()->create(['role' => Role::PelakuUsaha]);

        $this->actingAs($owner)
            ->get(route('teknisi.sensor-data.create'))
            ->assertForbidden();
    }
}
