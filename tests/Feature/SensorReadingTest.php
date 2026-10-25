<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\SensorReading;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SensorReadingTest extends TestCase
{
    use RefreshDatabase;

    public function test_operational_technician_can_record_ec_reading_and_latest_endpoint_returns_it(): void
    {
        $technician = User::factory()->create(['role' => Role::TeknisiOperasional]);
        $recordedAt = now()->startOfSecond();
        $this->travelTo($recordedAt);

        $this->actingAs($technician)
            ->post(route('teknisi.ec.store'), [
                'sensor_name' => 'Kolam 1',
                'ec_value' => 423.75,
            ])
            ->assertRedirect(route('teknisi.ec.monitor'))
            ->assertSessionHas('status');

        $this->actingAs($technician)
            ->getJson(route('teknisi.ec.latest'))
            ->assertOk()
            ->assertJsonPath('reading.sensor_name', 'Kolam 1')
            ->assertJsonPath('reading.ec_value', '423.75');

        $this->assertDatabaseHas('sensor_readings', [
            'sensor_name' => 'Kolam 1',
            'ec_value' => 423.75,
            'recorded_by' => $technician->id,
            'measured_at' => $recordedAt->toDateTimeString(),
        ]);
    }

    public function test_supervisor_can_filter_reading_history_by_date(): void
    {
        $supervisor = User::factory()->create(['role' => Role::PengawasKawasan]);
        $matchingReading = SensorReading::query()->create([
            'sensor_name' => 'Kolam 1',
            'ec_value' => 420,
            'measured_at' => now('Asia/Jakarta')->startOfDay(),
        ]);
        SensorReading::query()->create([
            'sensor_name' => 'Kolam 2',
            'ec_value' => 510,
            'measured_at' => now('Asia/Jakarta')->subDays(3),
        ]);

        $this->actingAs($supervisor)
            ->get(route('pengawas.histori-data', [
                'from' => now('Asia/Jakarta')->toDateString(),
                'to' => now('Asia/Jakarta')->toDateString(),
            ]))
            ->assertOk()
            ->assertSee($matchingReading->sensor_name)
            ->assertDontSee('Kolam 2');
    }

    public function test_operational_technician_cannot_record_invalid_ec_reading(): void
    {
        $technician = User::factory()->create(['role' => Role::TeknisiOperasional]);

        $this->actingAs($technician)
            ->from(route('teknisi.ec.monitor'))
            ->post(route('teknisi.ec.store'), [
                'sensor_name' => 'Kolam 1',
                'ec_value' => -1,
            ])
            ->assertSessionHasErrors('ec_value');

        $this->assertDatabaseCount('sensor_readings', 0);
    }
}
