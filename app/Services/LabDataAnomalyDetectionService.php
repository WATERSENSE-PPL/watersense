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
        $standards = config('water_quality.quality_standards', []);
        $anomalies = collect();

        foreach ($standards as $parameter => $limits) {
            $rawValue = $labData->getAttribute($parameter);

            if ($rawValue === null || $rawValue === '') {
                continue;
            }

            $value = (float) $rawValue;
            $threshold = null;

            if (isset($limits['min']) && $value < (float) $limits['min']) {
                $threshold = (float) $limits['min'];
            } elseif (isset($limits['max']) && $value > (float) $limits['max']) {
                $threshold = (float) $limits['max'];
            }

            if ($threshold !== null) {
                $anomalies->push([
                    'parameter' => $parameter,
                    'value' => $value,
                    'threshold' => $threshold,
                ]);
            }
        }

        return $anomalies;
    }
}
