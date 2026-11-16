<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Device;
use App\Models\User;
use App\Notifications\AnomalyAlarmNotification;
use App\Notifications\AnomalyWarningNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_seeder_is_repeatable_and_provides_business_and_device(): void
    {
        $this->seed();
        $this->seed();

        $owner = User::where('email', 'usaha@watersense.test')->firstOrFail();
        $businessId = Business::where('owner_id', $owner->id)->value('id');

        $this->assertDatabaseHas('businesses', [
            'owner_id' => $owner->id,
            'name' => 'Usaha Demo',
        ]);
        $this->assertDatabaseHas('devices', [
            'business_id' => $businessId,
            'device_code' => 'WS-DEMO-01',
        ]);
        $this->assertSame(4, User::count());
        $this->assertSame(1, Business::where('owner_id', $owner->id)->count());
        $this->assertSame(1, Device::where('device_code', 'WS-DEMO-01')->count());
    }

    public function test_demo_seeder_menyediakan_insiden_dan_notifikasi_contoh(): void
    {
        $this->seed();

        $teknisi = User::where('email', 'teknisiops@watersense.test')->firstOrFail();
        $owner = User::where('email', 'usaha@watersense.test')->firstOrFail();

        $this->assertDatabaseHas('incidents', [
            'parameter' => 'ph',
            'severity' => 'critical',
            'status' => 'open',
        ]);

        $this->assertDatabaseHas('notifications', [
            'notifiable_type' => User::class,
            'notifiable_id' => $teknisi->id,
            'type' => AnomalyAlarmNotification::class,
        ]);
        $this->assertDatabaseHas('notifications', [
            'notifiable_type' => User::class,
            'notifiable_id' => $owner->id,
            'type' => AnomalyWarningNotification::class,
        ]);
    }

    public function test_demo_seeder_tidak_menduplikasi_notifikasi_contoh(): void
    {
        $this->seed();
        $this->seed();

        $teknisi = User::where('email', 'teknisiops@watersense.test')->firstOrFail();

        $this->assertSame(1, \DB::table('notifications')
            ->where('notifiable_id', $teknisi->id)
            ->where('type', AnomalyAlarmNotification::class)
            ->count());
        $this->assertSame(1, \DB::table('incidents')->count());
    }
}
