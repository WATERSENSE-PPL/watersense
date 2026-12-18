<?php

namespace App\Services;

use App\Enums\QualityStatus;
use App\Models\SensorData;
use App\Support\WaterQualityAssessment;

/**
 * Mengubah nilai sensor menjadi status Hijau/Kuning/Merah (WAT-13).
 *
 * Ambang batas dibaca dari config/water_quality.php, satu sumber yang sama
 * dengan AnomalyDetectionService (WAT-14), dan aturannya dibuat identik:
 *  - parameter berbatas rentang (pH): di luar min/max = kuning,
 *    di luar/sama dengan critical_min/critical_max = merah;
 *  - parameter berbatas atas (turbidity, tds): >= warning = kuning,
 *    >= critical = merah.
 * Status satu reaktor adalah yang terburuk dari semua parameternya.
 */
class WaterQualityStatusService
{
    /** Label dan satuan untuk tampilan. Parameter lain jatuh ke nama kolomnya. */
    public const PARAMETERS = [
        'ph' => ['label' => 'pH', 'unit' => ''],
        'turbidity' => ['label' => 'Kekeruhan', 'unit' => 'NTU'],
        'tds' => ['label' => 'TDS', 'unit' => 'ppm'],
    ];

    public function assess(?SensorData $reading): WaterQualityAssessment
    {
        if ($reading === null) {
            return WaterQualityAssessment::empty();
        }

        $parameters = [];

        foreach (config('water_quality.thresholds', []) as $key => $config) {
            $meta = self::PARAMETERS[$key] ?? ['label' => strtoupper($key), 'unit' => ''];
            $raw = $reading->getAttribute($key);

            if ($raw === null || $raw === '') {
                $parameters[] = $meta + [
                    'key' => $key, 'value' => null, 'status' => null,
                    'threshold' => null, 'alasan' => null,
                ];

                continue;
            }

            $value = (float) $raw;
            [$status, $threshold] = $this->evaluateParameter($value, $config);

            $parameters[] = $meta + [
                'key' => $key,
                'value' => $value,
                'status' => $status,
                'threshold' => $threshold,
                'alasan' => $threshold === null
                    ? null
                    : $this->buildReason($meta, $value, $status, $threshold),
            ];
        }

        $status = QualityStatus::worst(...array_values(array_filter(array_column($parameters, 'status'))));

        $recordedAt = $reading->recorded_at;
        $staleMinutes = (int) config('water_quality.stale_after_minutes', 30);

        return new WaterQualityAssessment(
            status: $status,
            parameters: $parameters,
            recordedAt: $recordedAt,
            stale: $recordedAt !== null && $recordedAt->lt(now()->subMinutes($staleMinutes)),
        );
    }

    /** @return array{0: QualityStatus, 1: ?float} status dan batas yang terlewati */
    protected function evaluateParameter(float $value, array $config): array
    {
        return isset($config['min'], $config['max'], $config['critical_min'], $config['critical_max'])
            ? $this->evaluateRange($value, $config)
            : $this->evaluateLimit($value, $config);
    }

    /** @return array{0: QualityStatus, 1: ?float} */
    private function evaluateRange(float $value, array $config): array
    {
        $critical = match (true) {
            $value <= (float) $config['critical_min'] => (float) $config['critical_min'],
            $value >= (float) $config['critical_max'] => (float) $config['critical_max'],
            default => null,
        };

        if ($critical !== null) {
            return [QualityStatus::Red, $critical];
        }

        $warning = match (true) {
            $value < (float) $config['min'] => (float) $config['min'],
            $value > (float) $config['max'] => (float) $config['max'],
            default => null,
        };

        return $warning === null
            ? [QualityStatus::Green, null]
            : [QualityStatus::Yellow, $warning];
    }

    /** @return array{0: QualityStatus, 1: ?float} */
    private function evaluateLimit(float $value, array $config): array
    {
        if (isset($config['critical']) && $value >= (float) $config['critical']) {
            return [QualityStatus::Red, (float) $config['critical']];
        }

        if (isset($config['warning']) && $value >= (float) $config['warning']) {
            return [QualityStatus::Yellow, (float) $config['warning']];
        }

        return [QualityStatus::Green, null];
    }

    protected function buildReason(array $meta, float $value, QualityStatus $status, float $threshold): string
    {
        $arah = match (true) {
            $value < $threshold => 'di bawah',
            $value > $threshold => 'di atas',
            default => 'tepat pada',
        };
        $tingkat = $status === QualityStatus::Red ? 'kritis' : 'waspada';

        return sprintf(
            '%s %s %s batas %s %s',
            $meta['label'],
            $this->angka($value, $meta['unit']),
            $arah,
            $tingkat,
            $this->angka($threshold, $meta['unit']),
        );
    }

    private function angka(float $nilai, string $satuan): string
    {
        return trim(number_format($nilai, 2, ',', '.').' '.$satuan);
    }
}
