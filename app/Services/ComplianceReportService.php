<?php

namespace App\Services;

use App\Models\Business;
use App\Models\LabData;
use Illuminate\Support\Collection;

/**
 * Laporan kepatuhan baku mutu air limbah olahan untuk pelaku usaha (WAT-26).
 *
 * Baku mutu dibaca dari config/water_quality.php (quality_standards) dan
 * aturan lewat-batasnya memakai LabDataAnomalyDetectionService, jadi satu
 * sumber yang sama dengan peringatan anomali data lab:
 *  - nilai tepat di batas masih memenuhi;
 *  - pH di luar min/max, parameter lain di atas max = melebihi.
 *
 * Yang dinilai hanya sampel lab berjenis "treated" (air hasil olahan).
 */
class ComplianceReportService
{
    public const PARAMETERS = [
        'ph' => ['label' => 'pH', 'unit' => ''],
        'bod' => ['label' => 'BOD', 'unit' => 'mg/L'],
        'cod' => ['label' => 'COD', 'unit' => 'mg/L'],
        'tss' => ['label' => 'TSS', 'unit' => 'mg/L'],
        'oil_grease' => ['label' => 'Minyak & Lemak', 'unit' => 'mg/L'],
    ];

    /** Parameter yang bisa dihitung persentase penurunannya (pH tidak). */
    private const EFFICIENCY_PARAMETERS = ['bod', 'cod', 'tss', 'oil_grease'];

    public function __construct(private LabDataAnomalyDetectionService $detector) {}

    /**
     * @return array{compliant: ?bool, parameters: list<array<string, mixed>>, violations: list<array<string, mixed>>}
     */
    public function evaluateSample(LabData $sample): array
    {
        $violations = $this->detector->detect($sample)->keyBy('parameter');
        $standards = config('water_quality.quality_standards', []);

        $parameters = [];
        $measured = 0;

        foreach ($standards as $key => $limits) {
            $meta = self::PARAMETERS[$key] ?? ['label' => strtoupper($key), 'unit' => ''];
            $raw = $sample->getAttribute($key);
            $hasValue = $raw !== null && $raw !== '';
            $violation = $violations->get($key);

            if ($hasValue) {
                $measured++;
            }

            $status = null;
            if ($hasValue) {
                $status = $violation ? 'melebihi' : 'memenuhi';
            }

            $parameters[] = $meta + [
                'key' => $key,
                'value' => $hasValue ? (float) $raw : null,
                'limit_text' => $this->limitText($limits, $meta['unit']),
                'status' => $status,
                'excess' => $violation ? round(abs($violation['value'] - $violation['threshold']), 2) : null,
            ];
        }

        return [
            'compliant' => $measured === 0 ? null : $violations->isEmpty(),
            'parameters' => $parameters,
            'violations' => array_values(array_filter($parameters, fn (array $p) => $p['status'] === 'melebihi')),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function build(Business $business, int $days): array
    {
        $samples = LabData::query()
            ->where('business_id', $business->id)
            ->where('waste_type', 'treated')
            ->whereDate('sampled_at', '>=', now()->subDays($days)->toDateString())
            ->orderByDesc('sampled_at')
            ->orderByDesc('id')
            ->get();

        /** @var Collection<int, array{sample: LabData, evaluation: array}> $evaluated */
        $evaluated = $samples
            ->map(fn (LabData $sample) => ['sample' => $sample, 'evaluation' => $this->evaluateSample($sample)])
            ->filter(fn (array $row) => $row['evaluation']['compliant'] !== null)
            ->values();

        $total = $evaluated->count();
        $compliant = $evaluated->filter(fn (array $row) => $row['evaluation']['compliant'])->count();
        $latest = $evaluated->first();
        $latestStatus = null;
        if ($latest !== null) {
            $latestStatus = $latest['evaluation']['compliant'] ? 'patuh' : 'tidak_patuh';
        }

        return [
            'business' => $business,
            'days' => $days,
            'total' => $total,
            'compliant' => $compliant,
            'percentage' => $total > 0 ? (int) round($compliant / $total * 100) : null,
            'status' => $latestStatus,
            'latest' => $latest,
            'rows' => $evaluated,
            'efficiency' => $latest ? $this->efficiency($business, $latest['sample']) : null,
        ];
    }

    /**
     * Penurunan beban pencemar: sampel mentah dan olahan harus dari usaha,
     * tahap proses, dan tanggal yang sama supaya perbandingannya adil.
     *
     * @return array<string, array{raw: float, treated: float, percent: float}>|null
     */
    protected function efficiency(Business $business, LabData $treated): ?array
    {
        $raw = LabData::query()
            ->where('business_id', $business->id)
            ->where('waste_type', 'raw')
            ->where('process_stage', $treated->process_stage)
            ->whereDate('sampled_at', $treated->sampled_at->toDateString())
            ->latest('id')
            ->first();

        if ($raw === null) {
            return null;
        }

        $result = [];

        foreach (self::EFFICIENCY_PARAMETERS as $key) {
            if ($raw->{$key} === null || $treated->{$key} === null || (float) $raw->{$key} <= 0) {
                continue;
            }

            $before = (float) $raw->{$key};
            $after = (float) $treated->{$key};

            $result[$key] = [
                'label' => self::PARAMETERS[$key]['label'],
                'raw' => $before,
                'treated' => $after,
                'percent' => round(($before - $after) / $before * 100, 1),
            ];
        }

        return $result === [] ? null : $result;
    }

    private function limitText(array $limits, string $unit): string
    {
        $fmt = fn ($n) => rtrim(rtrim(number_format((float) $n, 2, ',', '.'), '0'), ',');

        $text = isset($limits['min'], $limits['max'])
            ? $fmt($limits['min']).' – '.$fmt($limits['max'])
            : 'maks. '.$fmt($limits['max'] ?? 0);

        return trim($text.' '.$unit);
    }
}
