<?php

namespace App\Services;

use App\Models\SensorData;
use App\Support\SqlBucket;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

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

    /**
     * @return list<string>
     */
    protected function typesForStage(?string $stage): array
    {
        if ($stage === null) {
            return [];
        }

        return collect(config('bak.types', []))
            ->filter(fn (array $type) => $type['stage'] === $stage)
            ->keys()
            ->all();
    }

    protected function stageOf(?string $type): string
    {
        return $type !== null
            ? (config("bak.types.{$type}.stage") ?:
                'unassigned')
            : 'unassigned';
    }

    protected function base(
        Carbon $start,
        Carbon $end,
        ?int $businessId,
        ?int $tankId,
        ?string $stage,
    ) {
        return DB::table('sensor_data as sd')
            ->join('devices as d', 'd.id', '=', 'sd.device_id')
            ->leftJoin('tanks as t', 't.id', '=', 'd.tank_id')
            ->whereBetween('sd.recorded_at', [$start, $end])
            ->when($businessId !== null, fn ($query) => $query->where('d.business_id', $businessId))
            ->when($tankId !== null, fn ($query) => $query->where('d.tank_id', $tankId))
            ->when($stage !== null, fn ($query) => $query->whereIn('t.type', $this->typesForStage($stage)));
    }

    public function history(
        Carbon $start,
        Carbon $end,
        ?int $businessId,
        ?int $tankId,
        ?string $stage,
        int $perPage = 15,
    ) {
        return SensorData::with('device.tank')
            ->whereBetween('recorded_at', [$start, $end])
            ->when($businessId !== null, fn ($query) => $query->whereHas(
                'device',
                fn ($device) => $device->where('business_id', $businessId),
            ))
            ->when($tankId !== null, fn ($query) => $query->whereHas(
                'device',
                fn ($device) => $device->where('tank_id', $tankId),
            ))
            ->when($stage !== null, fn ($query) => $query->whereHas(
                'device.tank',
                fn ($tank) => $tank->whereIn('type', $this->typesForStage($stage)),
            ))
            ->latest('recorded_at')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function trend(
        Carbon $start,
        Carbon $end,
        string $parameter,
        ?int $businessId,
        ?int $tankId,
        ?string $stage,
    ): array {
        if (! array_key_exists($parameter, self::PARAMETERS)) {
            throw new InvalidArgumentException("Parameter histori sensor tidak dikenal: {$parameter}.");
        }

        $parameterColumn = DB::connection()->getQueryGrammar()->wrap("sd.{$parameter}");
        $filtered = $this->base($start, $end, $businessId, $tankId, $stage)
            ->whereNotNull("sd.{$parameter}");
        $activity = (clone $filtered)
            ->selectRaw('MIN(sd.recorded_at) as first_recorded_at, MAX(sd.recorded_at) as last_recorded_at')
            ->first();

        $activityDuration = $activity?->first_recorded_at && $activity?->last_recorded_at
            ? Carbon::parse($activity->first_recorded_at)->diffInMinutes(Carbon::parse($activity->last_recorded_at))
            : 0;
        $interval = $activityDuration <= 180
            ? 'minute'
            : ($start->diffInHours($end) <= 48 ? 'hour' : 'day');
        $bucket = SqlBucket::expr('sd.recorded_at', $interval);

        $rows = $filtered
            ->selectRaw("{$bucket} as bucket, t.type as bak_type, SUM({$parameterColumn}) as total, COUNT({$parameterColumn}) as n")
            ->groupBy('bucket', 't.type')
            ->orderBy('bucket')
            ->get();

        $labels = $rows->pluck('bucket')->unique()->values();
        $series = $rows->groupBy(fn ($row) => $this->stageOf($row->bak_type))
            ->map(function ($stageRows, string $stage) use ($labels) {
                $byBucket = $stageRows->groupBy('bucket');

                return [
                    'label' => config("bak.stages.{$stage}", 'Belum dipasang ke bak'),
                    'color' => match ($stage) {
                        'pre_treatment' => '#0284C7',
                        'ec' => '#0D9488',
                        'post_treatment' => '#10B981',
                        default => '#94A3B8',
                    },
                    'data' => $labels->map(function ($label) use ($byBucket) {
                        $values = $byBucket->get($label);
                        if ($values === null) {
                            return null;
                        }

                        $count = $values->sum('n');

                        return $count > 0 ? round($values->sum('total') / $count, 2) : null;
                    })->all(),
                ];
            })
            ->values()
            ->all();

        $displayLabels = $labels->map(function (string $label) use ($interval) {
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

    public function summary(Carbon $start, Carbon $end, ?int $businessId, ?int $tankId): array
    {
        $rows = $this->base($start, $end, $businessId, $tankId, null)
            ->selectRaw(
                't.type as bak_type, COUNT(*) as total, '.
                'SUM(sd.turbidity) as turbidity_sum, COUNT(sd.turbidity) as turbidity_count, '.
                'SUM(sd.tds) as tds_sum, COUNT(sd.tds) as tds_count',
            )
            ->groupBy('t.type')
            ->get()
            ->groupBy(fn ($row) => $this->stageOf($row->bak_type));

        $average = function (string $stage, string $sumColumn, string $countColumn) use ($rows): ?float {
            $stageRows = $rows->get($stage);
            if ($stageRows === null) {
                return null;
            }

            $count = $stageRows->sum($countColumn);

            return $count > 0 ? (float) $stageRows->sum($sumColumn) / $count : null;
        };
        $reduction = function (string $sumColumn, string $countColumn) use ($average): ?float {
            $before = $average('pre_treatment', $sumColumn, $countColumn);
            $after = $average('post_treatment', $sumColumn, $countColumn);

            return $before !== null && $after !== null && $before > 0
                ? round((($before - $after) / $before) * 100, 1)
                : null;
        };

        return [
            'total' => (int) $rows->flatten(1)->sum('total'),
            'turbidity_reduction' => $reduction('turbidity_sum', 'turbidity_count'),
            'tds_reduction' => $reduction('tds_sum', 'tds_count'),
        ];
    }
}
