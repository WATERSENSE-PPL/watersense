<?php

namespace Tests\Feature;

use App\Models\Device;
use App\Models\SensorData;
use App\Services\SensorHistoryService;
use App\Support\SensorHistoryFilter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SensorHistoryTrendTest extends TestCase
{
    use RefreshDatabase;

    public function test_readings_without_a_tank_are_included_in_the_trend(): void
    {
        $device = Device::factory()->create([
            'installation_point' => null,
            'tank_id' => null,
        ]);
        SensorData::factory()->create([
            'device_id' => $device->id,
            'recorded_at' => now()->startOfHour()->addMinutes(10),
            'turbidity' => 12.5,
        ]);
        SensorData::factory()->create([
            'device_id' => $device->id,
            'recorded_at' => now()->startOfHour()->addMinutes(10)->addSeconds(20),
            'turbidity' => 7.5,
        ]);
        SensorData::factory()->create([
            'device_id' => $device->id,
            'recorded_at' => now()->startOfHour()->addMinutes(11),
            'turbidity' => 8.5,
        ]);

        $rangeStart = now()->startOfDay();
        $rangeEnd = now()->endOfDay();
        $trend = app(SensorHistoryService::class)->trend(new SensorHistoryFilter($rangeStart, $rangeEnd), 'turbidity');

        $this->assertCount(2, $trend['labels']);
        $this->assertSame('Belum dipasang ke bak', $trend['series'][0]['label']);
        $this->assertSame('per menit', $trend['interval_label']);
        $this->assertEquals([10.0, 8.5], $trend['series'][0]['data']);
    }
}
