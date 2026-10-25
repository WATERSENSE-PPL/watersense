<?php

namespace Tests\Unit;

use App\Models\Business;
use App\Models\Device;
use App\Models\Incident;
use App\Models\SensorData;
use App\Services\AnomalyDetectionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnomalyDetectionServiceTest extends TestCase
{
    use RefreshDatabase;

    protected AnomalyDetectionService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new AnomalyDetectionService();
    }

    public function test_nilai_normal_tidak_menghasilkan_incident(): void
    {
        $device = Device::factory()->create();
        $sensor = SensorData::factory()->create([
            'device_id' => $device->id,
            'ph' => 7.0,
            'turbidity' => 15,
            'tds' => 500,
        ]);

        $incidents = $this->service->evaluate($sensor);

        $this->assertCount(0, $incidents);
    }

    public function test_nilai_di_atas_batas_warning_dan_critical(): void
    {
        $device = Device::factory()->create();

        $sensorWarning = SensorData::factory()->create([
            'device_id' => $device->id,
            'ph' => 9.5,
            'turbidity' => 30,
            'tds' => 1200,
        ]);

        $warningIncidents = $this->service->evaluate($sensorWarning);
        $this->assertNotEmpty($warningIncidents);
        $this->assertTrue($warningIncidents->contains(fn ($incident) => $incident->severity === 'warning'));

        $sensorCritical = SensorData::factory()->create([
            'device_id' => $device->id,
            'ph' => 11.0,
            'turbidity' => 60,
            'tds' => 2500,
        ]);

        $criticalIncidents = $this->service->evaluate($sensorCritical);
        $this->assertTrue($criticalIncidents->contains(fn ($incident) => $incident->severity === 'critical'));
    }

    public function test_ph_di_bawah_dan_di_atas_batas_terdeteksi(): void
    {
        $deviceLow = Device::factory()->create();
        $deviceHigh = Device::factory()->create();

        $sensorLow = SensorData::factory()->create(['device_id' => $deviceLow->id, 'ph' => 5.5]);
        $sensorHigh = SensorData::factory()->create(['device_id' => $deviceHigh->id, 'ph' => 10.5]);

        $lowIncidents = $this->service->evaluate($sensorLow);
        $highIncidents = $this->service->evaluate($sensorHigh);

        $this->assertTrue($lowIncidents->contains(fn ($incident) => $incident->parameter === 'ph' && $incident->severity === 'critical'));
        $this->assertTrue($highIncidents->contains(fn ($incident) => $incident->parameter === 'ph' && $incident->severity === 'critical'));
    }

    public function test_incident_bertingkat_lebih_tinggi_boleh_menggantikan_incident_aktif(): void
    {
        $device = Device::factory()->create();
        $business = Business::factory()->create(['owner_id' => $device->business->owner_id]);

        Incident::factory()->create([
            'device_id' => $device->id,
            'business_id' => $business->id,
            'parameter' => 'ph',
            'severity' => 'warning',
            'status' => 'open',
        ]);

        $sensor = SensorData::factory()->create(['device_id' => $device->id, 'ph' => 11.0]);
        $incidents = $this->service->evaluate($sensor);

        $this->assertTrue($incidents->contains(fn ($incident) => $incident->parameter === 'ph' && $incident->severity === 'critical'));
    }

    public function test_tidak_membuat_incident_duplikat_jika_ada_incident_aktif_dengan_severity_yang_sama(): void
    {
        $device = Device::factory()->create();
        $business = Business::factory()->create(['owner_id' => $device->business->owner_id]);
        $sensor = SensorData::factory()->create(['device_id' => $device->id, 'ph' => 9.8]);

        Incident::factory()->create([
            'device_id' => $device->id,
            'business_id' => $business->id,
            'parameter' => 'ph',
            'severity' => 'warning',
            'status' => 'open',
        ]);

        $incidents = $this->service->evaluate($sensor);

        $this->assertCount(0, $incidents->filter(fn ($incident) => $incident->parameter === 'ph'));
    }
}
