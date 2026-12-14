<?php

namespace App\Services;

use App\Models\LabData;
use Illuminate\Support\Collection;

class LabDataAnomalyDetectionService
{
    /**
     * @return Collection<int, array{parameter: string, value: float, threshold: float}>
     */
    public function detect(LabData $labData): Collection
    {
        return collect(config('water_quality.quality_standards', []))
            ->reject(fn (array $limits, string $parameter) => in_array($labData->getAttribute($parameter), [null, ''], true))
            ->map(function (array $limits, string $parameter) use ($labData) {
                $value = (float) $labData->getAttribute($parameter);

                return ['parameter' => $parameter, 'value' => $value, 'threshold' => $this->breachedLimit($value, $limits)];
            })
            ->filter(fn (array $anomaly) => $anomaly['threshold'] !== null)
            ->values();
    }

    /** The min or max limit the value falls outside of, or null when it is within the standard. */
    private function breachedLimit(float $value, array $limits): ?float
    {
        if (isset($limits['min']) && $value < (float) $limits['min']) {
            return (float) $limits['min'];
        }

        if (isset($limits['max']) && $value > (float) $limits['max']) {
            return (float) $limits['max'];
        }

        return null;
    }
}
