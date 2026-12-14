<?php

namespace Tests\Unit;

use App\Models\LabData;
use App\Services\LabDataAnomalyDetectionService;
use Tests\TestCase;

class LabDataAnomalyDetectionServiceTest extends TestCase
{
    private LabDataAnomalyDetectionService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new LabDataAnomalyDetectionService;
    }

    public function test_nilai_laboratorium_dalam_baku_mutu_tidak_menghasilkan_anomali(): void
    {
        $labData = new LabData([
            'waste_type' => 'treated',
            'ph' => 7,
            'bod' => 30,
            'cod' => 100,
            'tss' => 30,
            'oil_grease' => 5,
        ]);

        $this->assertCount(0, $this->service->detect($labData));
    }

    public function test_hasil_lab_limbah_kotor_dan_limbah_diolah_yang_melebihi_batas_terdeteksi(): void
    {
        $raw = new LabData([
            'waste_type' => 'raw',
            'bod' => 31,
        ]);

        $treated = new LabData([
            'waste_type' => 'treated',
            'cod' => 101,
        ]);

        $this->assertSame([
            ['parameter' => 'bod', 'value' => 31.0, 'threshold' => 30.0],
        ], $this->service->detect($raw)->all());

        $this->assertSame([
            ['parameter' => 'cod', 'value' => 101.0, 'threshold' => 100.0],
        ], $this->service->detect($treated)->all());
    }

    public function test_parameter_kosong_diabaikan_dan_semua_parameter_di_luar_batas_dikembalikan(): void
    {
        $labData = new LabData([
            'ph' => 5.5,
            'bod' => null,
            'cod' => 101,
            'tss' => 31,
            'oil_grease' => 6,
        ]);

        $anomalies = $this->service->detect($labData);

        $this->assertSame(['ph', 'cod', 'tss', 'oil_grease'], $anomalies->pluck('parameter')->all());
        $this->assertFalse($anomalies->contains(fn (array $anomaly) => $anomaly['parameter'] === 'bod'));
    }
}
