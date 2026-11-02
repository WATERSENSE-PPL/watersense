<?php

namespace App\Services;

use App\Models\Incident;
use App\Models\LabData;
use App\Models\SensorData;
use Illuminate\Support\Collection;

class AnomalyDetectionService
{
    public function evaluate(SensorData $sensor): Collection
    {
        $thresholds = config('water_quality.thresholds', []);
        $incidents = collect();

        foreach ($thresholds as $parameter => $config) {
            $value = $sensor->getAttribute($parameter);

            if ($value === null || $value === '') {
                continue;
            }

            $severity = $this->detectSeverity($parameter, (float) $value, $config);

            if ($severity === null) {
                continue;
            }

            $existingIncident = $this->findActiveIncident($sensor->device_id, $parameter);

            if ($existingIncident && $this->severityWeight($existingIncident->severity) >= $this->severityWeight($severity)) {
                continue;
            }

            $threshold = $this->resolveThreshold($parameter, $config, (float) $value);
            $businessId = $sensor->device?->business_id;

            $incident = Incident::create([
                'device_id' => $sensor->device_id,
                'business_id' => $businessId,
                'sensor_data_id' => $sensor->id,
                'parameter' => $parameter,
                'value' => $value,
                'threshold' => $threshold,
                'severity' => $severity,
                'status' => 'open',
            ]);

            $incidents->push($incident);
        }

        return $incidents;
    }

    public function evaluateLab(LabData $labData): Collection
    {
        if (Incident::query()->where('lab_data_id', $labData->id)->exists()) {
            return collect();
        }

        if ($labData->ph === null) {
            return collect();
        }

        $parameter = 'ph';
        $value = (float) $labData->ph;
        $config = config("water_quality.thresholds.{$parameter}");
        $severity = $this->detectSeverity($parameter, $value, $config);

        if ($severity === null) {
            return collect();
        }

        $incident = Incident::query()->create([
            'device_id' => $labData->device_id,
            'business_id' => $labData->business_id,
            'lab_data_id' => $labData->id,
            'parameter' => $parameter,
            'value' => $value,
            'threshold' => $this->resolveThreshold($parameter, $config, $value),
            'severity' => $severity,
            'status' => 'open',
        ]);

        return collect([$incident]);
    }

    protected function detectSeverity(string $parameter, float $value, array $config): ?string
    {
        if (isset($config['min'], $config['max'], $config['critical_min'], $config['critical_max'])) {
            if ($value <= (float) $config['critical_min'] || $value >= (float) $config['critical_max']) {
                return 'critical';
            }

            if ($value < (float) $config['min'] || $value > (float) $config['max']) {
                return 'warning';
            }

            return null;
        }

        $warning = $config['warning'] ?? null;
        $critical = $config['critical'] ?? null;

        if ($critical !== null && $value >= (float) $critical) {
            return 'critical';
        }

        if ($warning !== null && $value >= (float) $warning) {
            return 'warning';
        }

        return null;
    }

    protected function resolveThreshold(string $parameter, array $config, float $value): ?float
    {
        if (isset($config['min'], $config['max'], $config['critical_min'], $config['critical_max'])) {
            if ($value <= (float) $config['critical_min']) {
                return (float) $config['critical_min'];
            }

            if ($value >= (float) $config['critical_max']) {
                return (float) $config['critical_max'];
            }

            return $value < (float) $config['min'] ? (float) $config['min'] : (float) $config['max'];
        }

        if (isset($config['critical']) && $value >= (float) $config['critical']) {
            return (float) $config['critical'];
        }

        if (isset($config['warning']) && $value >= (float) $config['warning']) {
            return (float) $config['warning'];
        }

        return null;
    }

    protected function findActiveIncident(int $deviceId, string $parameter): ?Incident
    {
        return Incident::query()
            ->where('device_id', $deviceId)
            ->where('parameter', $parameter)
            ->whereIn('status', ['open', 'acknowledged', 'in_progress'])
            ->latest()
            ->first();
    }

    protected function severityWeight(?string $severity): int
    {
        return match ($severity) {
            'critical' => 3,
            'warning' => 2,
            default => 0,
        };
    }
}
