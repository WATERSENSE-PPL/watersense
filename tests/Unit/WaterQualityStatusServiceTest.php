<?php

namespace Tests\Unit;

use App\Enums\QualityStatus;
use App\Models\Device;
use App\Models\SensorData;
use App\Services\AnomalyDetectionService;
use App\Services\WaterQualityStatusService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class WaterQualityStatusServiceTest extends TestCase
{
    use RefreshDatabase;

    private WaterQualityStatusService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new WaterQualityStatusService;
    }

    public static function kasusBatas(): array
    {
        return [
            'semua normal' => [7.0, 10, 500, QualityStatus::Green],
            'pH tepat di batas min tetap hijau' => [6.0, 10, 500, QualityStatus::Green],
            'pH di bawah min' => [5.9, 10, 500, QualityStatus::Yellow],
            'pH tepat di critical_min' => [5.5, 10, 500, QualityStatus::Red],
            'pH di atas max' => [9.5, 10, 500, QualityStatus::Yellow],
            'pH tepat di critical_max' => [10.5, 10, 500, QualityStatus::Red],
            'turbidity tepat di warning' => [7.0, 25, 500, QualityStatus::Yellow],
            'turbidity tepat di critical' => [7.0, 50, 500, QualityStatus::Red],
            'tds tepat di warning' => [7.0, 10, 1000, QualityStatus::Yellow],
            'tds tepat di critical' => [7.0, 10, 2000, QualityStatus::Red],
            'parameter terburuk menentukan status' => [7.0, 25, 2000, QualityStatus::Red],
        ];
    }

    #[DataProvider('kasusBatas')]
    public function test_status_mengikuti_ambang_batas(float $ph, float $turbidity, float $tds, QualityStatus $diharapkan): void
    {
        $reading = new SensorData(['ph' => $ph, 'turbidity' => $turbidity, 'tds' => $tds, 'recorded_at' => now()]);

        $this->assertSame($diharapkan, $this->service->assess($reading)->status);
    }

    public function test_tanpa_pembacaan_atau_semua_nilai_kosong_berarti_belum_ada_data(): void
    {
        $this->assertNull($this->service->assess(null)->status);
        $this->assertNull($this->service->assess(new SensorData(['recorded_at' => now()]))->status);
    }

    public function test_parameter_kosong_diabaikan_dan_sisanya_tetap_dinilai(): void
    {
        $assessment = $this->service->assess(new SensorData(['ph' => 10.8, 'recorded_at' => now()]));

        $this->assertSame(QualityStatus::Red, $assessment->status);
    }

    public function test_alasan_menyebut_parameter_yang_melewati_batas(): void
    {
        $assessment = $this->service->assess(new SensorData(['ph' => 10.8, 'turbidity' => 10, 'recorded_at' => now()]));

        $this->assertSame(['pH 10,80 di atas batas kritis 10,50'], $assessment->alasan());
    }

    public function test_data_lama_ditandai_usang(): void
    {
        $lama = new SensorData(['ph' => 7.0, 'recorded_at' => now()->subMinutes(31)]);
        $baru = new SensorData(['ph' => 7.0, 'recorded_at' => now()->subMinutes(5)]);

        $this->assertTrue($this->service->assess($lama)->stale);
        $this->assertFalse($this->service->assess($baru)->stale);
    }

    public function test_konsisten_dengan_anomaly_detection_service(): void
    {
        $deteksi = new AnomalyDetectionService;

        foreach (array_map(fn ($kasus) => array_slice($kasus, 0, 3), self::kasusBatas()) as [$ph, $turbidity, $tds]) {
            $device = Device::factory()->create();
            $reading = SensorData::factory()->create([
                'device_id' => $device->id,
                'ph' => $ph,
                'turbidity' => $turbidity,
                'tds' => $tds,
            ]);

            $diharapkan = QualityStatus::worst(
                ...$deteksi->evaluate($reading)->map(fn ($incident) => QualityStatus::fromSeverity($incident->severity))->all()
            ) ?? QualityStatus::Green;

            $this->assertSame(
                $diharapkan,
                $this->service->assess($reading)->status,
                "pH {$ph}, turbidity {$turbidity}, tds {$tds}",
            );
        }
    }
}
