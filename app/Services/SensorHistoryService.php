<?php

namespace App\Services;

use App\Models\SensorData;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class SensorHistoryService
{
    public const PARAMETERS = [
        'ph' => 'pH',
        'turbidity' => 'Turbidity (NTU)',
        'tds' => 'TDS (mg/L)',
        'temperature' => 'Suhu (°C)',
        'ec' => 'EC',
    ];

    /** @return array{0: Carbon, 1: Carbon} */
    public function resolveRange(string $period, ?string $start, ?string $end): array
    {
        return match ($period) {
            'today' => [now()->startOfDay(), now()->endOfDay()],
            'month' => [now()->subDays(29)->startOfDay(), now()->endOfDay()],
            'custom' => [Carbon::parse($start)->startOfDay(), Carbon::parse($end)->endOfDay()],
            default => [now()->subDays(6)->startOfDay(), now()->endOfDay()],
        };
    }

    protected function base(Carbon $start, Carbon $end, ?int $businessId, ?string $stage)
    {
        return DB::table('sensor_data as sd')
            ->join('devices as d', 'd.id', '=', 'sd.device_id')
            ->leftJoin('tanks as t', 't.id', '=', 'd.tank_id')
            ->whereBetween('sd.recorded_at', [$start, $end])
            ->when($businessId, fn ($query) => $query->where('d.business_id', $businessId))
            ->when($stage, fn ($query) => $query->whereRaw('COALESCE(t.type, d.installation_point) = ?', [$stage]));
    }

    public function history(Carbon $start, Carbon $end, ?int $businessId, ?string $stage, int $perPage = 15)
    {
        return SensorData::with(['device.business', 'device.tank'])
            ->whereBetween('recorded_at', [$start, $end])
            ->when($businessId, fn ($query) => $query->whereHas('device', fn ($device) => $device->where('business_id', $businessId)))
            ->when($stage, fn ($query) => $query->whereHas('device', fn ($device) => $device
                ->where('installation_point', $stage)
                ->orWhereHas('tank', fn ($tank) => $tank->where('type', $stage))))
            ->latest('recorded_at')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function trend(Carbon $start, Carbon $end, string $parameter, ?int $businessId): array
    {
        $activity = $this->base($start, $end, $businessId, null)
            ->whereNotNull("sd.{$parameter}")
            ->selectRaw('MIN(sd.recorded_at) as first_recorded_at, MAX(sd.recorded_at) as last_recorded_at')
            ->first();
        $activityDuration = $activity?->first_recorded_at && $activity?->last_recorded_at
            ? Carbon::parse($activity->first_recorded_at)->diffInMinutes(Carbon::parse($activity->last_recorded_at))
            : 0;
        $interval = $activityDuration <= 180
            ? 'minute'
            : ($start->diffInHours($end) <= 48 ? 'hour' : 'day');
        $driver = DB::connection()->getDriverName();

        if ($driver === 'sqlite') {
            $bucketFormat = match ($interval) {
                'minute' => '%Y-%m-%d %H:%M',
                'hour' => '%Y-%m-%d %H:00',
                default => '%Y-%m-%d',
            };
            $bucketExpression = "strftime('{$bucketFormat}', sd.recorded_at)";
        } else {
            $bucketFormat = match ($interval) {
                'minute' => '%Y-%m-%d %H:%i',
                'hour' => '%Y-%m-%d %H:00',
                default => '%Y-%m-%d',
            };
            $bucketExpression = "DATE_FORMAT(sd.recorded_at, '{$bucketFormat}')";
        }

        $stageExpression = "COALESCE(t.type, d.installation_point, 'unclassified')";
        $rows = $this->base($start, $end, $businessId, null)
            ->whereNotNull("sd.{$parameter}")
            ->selectRaw("{$bucketExpression} as bucket, {$stageExpression} as stage, ROUND(AVG(sd.`{$parameter}`), 2) as avg_value")
            ->groupByRaw("{$bucketExpression}, {$stageExpression}")
            ->orderByRaw($bucketExpression)
            ->orderBy('stage')
            ->get();

        $labels = $rows->pluck('bucket')->unique()->values();
        $stageLabels = [
            'inlet' => 'Inlet',
            'equalization' => 'Bak Ekualisasi',
            'treatment' => 'Bak Pengolahan',
            'outlet' => 'Outlet',
            'unclassified' => 'Titik belum ditentukan',
        ];
        $stageColors = [
            'inlet' => '#0284C7',
            'equalization' => '#7C3AED',
            'treatment' => '#D97706',
            'outlet' => '#059669',
            'unclassified' => '#475569',
        ];
        $series = $rows->groupBy('stage')->map(function ($stageRows, string $stage) use ($labels, $stageLabels, $stageColors) {
            $values = $stageRows->keyBy('bucket');

            return [
                'label' => $stageLabels[$stage] ?? $stage,
                'color' => $stageColors[$stage] ?? '#475569',
                'data' => $labels->map(function ($label) use ($values) {
                    $value = $values->get($label)?->avg_value;

                    return $value === null ? null : (float) $value;
                })->all(),
            ];
        })->values()->all();
        $displayLabels = $labels->map(function ($label) use ($interval) {
            $date = Carbon::parse($label);

            return match ($interval) {
                'minute' => $date->format('d/m H:i'),
                'hour' => $date->format('d/m H:00'),
                default => $date->format('d/m/Y'),
            };
        })->all();

        return [
            'labels' => $displayLabels,
            'series' => $series,
            'interval_label' => match ($interval) {
                'minute' => 'per menit',
                'hour' => 'per jam',
                default => 'per hari',
            },
        ];
    }

    public function summary(Carbon $start, Carbon $end, ?int $businessId): array
    {
        $stageExpression = "COALESCE(t.type, d.installation_point, 'unclassified')";
        $avg = $this->base($start, $end, $businessId, null)
            ->selectRaw("{$stageExpression} as stage, COUNT(*) as total, AVG(sd.turbidity) as turbidity, AVG(sd.tds) as tds")
            ->groupByRaw($stageExpression)
            ->get()
            ->keyBy('stage');

        $pre = $avg->get('inlet');
        $post = $avg->get('outlet');
        $reduction = fn (string $field) => ($pre && $post && $pre->$field > 0)
            ? round((($pre->$field - $post->$field) / $pre->$field) * 100, 1)
            : null;

        return [
            'total' => (int) $avg->sum('total'),
            'turbidity_reduction' => $reduction('turbidity'),
            'tds_reduction' => $reduction('tds'),
        ];
    }
}
