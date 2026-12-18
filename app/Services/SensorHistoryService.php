<?php

namespace App\Services;

use App\Models\SensorData;
use App\Support\SensorHistoryFilter;
use App\Support\SqlBucket;
use Carbon\Carbon;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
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

    protected function stageOf(?string $type): string
    {
        if ($type === null) {
            return 'unassigned';
        }

        return config("bak.types.{$type}.stage") ?: 'unassigned';
    }

    protected function base(SensorHistoryFilter $filter)
    {
        return $filter->applyToJoined(
            DB::table('sensor_data as sd')
                ->join('devices as d', 'd.id', '=', 'sd.device_id')
                ->leftJoin('tanks as t', 't.id', '=', 'd.tank_id')
        );
    }

    public function history(SensorHistoryFilter $filter, int $perPage = 15)
    {
        return $filter->applyToReadings(SensorData::with('device.tank'))
            ->latest('recorded_at')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function trend(SensorHistoryFilter $filter, string $parameter): array
    {
        if (! array_key_exists($parameter, self::PARAMETERS)) {
            throw new InvalidArgumentException("Parameter histori sensor tidak dikenal: {$parameter}.");
        }

        $parameterColumn = DB::connection()->getQueryGrammar()->wrap("sd.{$parameter}");
        $filtered = $this->base($filter)->whereNotNull("sd.{$parameter}");
        $interval = $this->trendInterval($filter, clone $filtered);
        $bucket = SqlBucket::expr('sd.recorded_at', $interval);

        $rows = $filtered
            ->selectRaw("{$bucket} as bucket, t.type as bak_type, SUM({$parameterColumn}) as total, COUNT({$parameterColumn}) as n")
            ->groupBy('bucket', 't.type')
            ->orderBy('bucket')
            ->get();
        $labels = $rows->pluck('bucket')->unique()->values();

        return [
            'labels' => $labels->map(fn (string $label) => $this->formatBucketLabel($label, $interval))->all(),
            'series' => $rows->groupBy(fn ($row) => $this->stageOf($row->bak_type))
                ->map(fn (Collection $stageRows, string $stage) => $this->stageSeries($stage, $stageRows, $labels))
                ->values()
                ->all(),
            'interval_label' => match ($interval) {
                'minute' => 'per menit',
                'hour' => 'per jam',
                default => 'per hari',
            },
        ];
    }

    /** Minute buckets for short bursts of activity, otherwise hourly up to 48 hours, else daily. */
    protected function trendInterval(SensorHistoryFilter $filter, Builder $filtered): string
    {
        $activity = $filtered
            ->selectRaw('MIN(sd.recorded_at) as first_recorded_at, MAX(sd.recorded_at) as last_recorded_at')
            ->first();

        $activityDuration = $activity?->first_recorded_at && $activity?->last_recorded_at
            ? Carbon::parse($activity->first_recorded_at)->diffInMinutes(Carbon::parse($activity->last_recorded_at))
            : 0;

        if ($activityDuration <= 180) {
            return 'minute';
        }

        return $filter->spansAtMostHours(48) ? 'hour' : 'day';
    }

    /** One chart line: the stage's average per bucket, null where it has no readings. */
    protected function stageSeries(string $stage, Collection $stageRows, Collection $labels): array
    {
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
                $count = $byBucket->get($label)?->sum('n');

                return $count ? round($byBucket->get($label)->sum('total') / $count, 2) : null;
            })->all(),
        ];
    }

    protected function formatBucketLabel(string $label, string $interval): string
    {
        $date = Carbon::parse($label);

        return match ($interval) {
            'minute' => $date->format('d/m H:i'),
            'hour' => $date->format('d/m H:00'),
            default => $date->format('d/m/Y'),
        };
    }

    public function summary(SensorHistoryFilter $filter): array
    {
        $rows = $this->base($filter->withoutStage())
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
