<?php

namespace App\Services;

use App\Models\Incident;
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

            $severity = $this->detectSeverity((float) $value, $config);

            if ($severity === null) {
                continue;
            }

            $existingIncident = $this->findActiveIncident($sensor->device_id, $parameter);

            if ($existingIncident && $this->severityWeight($existingIncident->severity) >= $this->severityWeight($severity)) {
                continue;
            }

            $threshold = $this->resolveThreshold($config, (float) $value);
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

    protected function detectSeverity(float $value, array $config): ?string
    {
        return $this->hasRange($config)
            ? $this->rangeSeverity($value, $config)
            : $this->limitSeverity($value, $config);
    }

    protected function resolveThreshold(array $config, float $value): ?float
    {
        return $this->hasRange($config)
            ? $this->rangeThreshold($value, $config)
            : $this->limitThreshold($value, $config);
    }

    private function hasRange(array $config): bool
    {
        return isset($config['min'], $config['max'], $config['critical_min'], $config['critical_max']);
    }

    private function rangeSeverity(float $value, array $config): ?string
    {
        if ($value <= (float) $config['critical_min'] || $value >= (float) $config['critical_max']) {
            return 'critical';
        }

        if ($value < (float) $config['min'] || $value > (float) $config['max']) {
            return 'warning';
        }

        return null;
    }

    private function limitSeverity(float $value, array $config): ?string
    {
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

    private function rangeThreshold(float $value, array $config): float
    {
        if ($value <= (float) $config['critical_min']) {
            return (float) $config['critical_min'];
        }

        if ($value >= (float) $config['critical_max']) {
            return (float) $config['critical_max'];
        }

        return $value < (float) $config['min'] ? (float) $config['min'] : (float) $config['max'];
    }

    private function limitThreshold(float $value, array $config): ?float
    {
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
