<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder as QueryBuilder;

/** Time range and business / bak / stage filters for the sensor history page. */
final class SensorHistoryFilter
{
    public function __construct(
        public readonly Carbon $start,
        public readonly Carbon $end,
        public readonly ?int $businessId = null,
        public readonly ?int $tankId = null,
        public readonly ?string $stage = null,
    ) {}

    public function withoutStage(): self
    {
        return new self($this->start, $this->end, $this->businessId, $this->tankId);
    }

    public function spansAtMostHours(int $hours): bool
    {
        return $this->start->diffInHours($this->end) <= $hours;
    }

    /** Applies the filter to a query on sensor_data as sd joined with devices as d and tanks as t. */
    public function applyToJoined(QueryBuilder $query): QueryBuilder
    {
        return $query
            ->whereBetween('sd.recorded_at', [$this->start, $this->end])
            ->when($this->businessId !== null, fn ($query) => $query->where('d.business_id', $this->businessId))
            ->when($this->tankId !== null, fn ($query) => $query->where('d.tank_id', $this->tankId))
            ->when($this->stage !== null, fn ($query) => $query->whereIn('t.type', $this->tankTypesOfStage()));
    }

    /** Applies the filter to an Eloquent SensorData query through its device and tank relations. */
    public function applyToReadings(EloquentBuilder $query): EloquentBuilder
    {
        return $query
            ->whereBetween('recorded_at', [$this->start, $this->end])
            ->when($this->businessId !== null, fn ($query) => $query->whereHas(
                'device',
                fn ($device) => $device->where('business_id', $this->businessId),
            ))
            ->when($this->tankId !== null, fn ($query) => $query->whereHas(
                'device',
                fn ($device) => $device->where('tank_id', $this->tankId),
            ))
            ->when($this->stage !== null, fn ($query) => $query->whereHas(
                'device.tank',
                fn ($tank) => $tank->whereIn('type', $this->tankTypesOfStage()),
            ));
    }

    /** @return list<string> bak types (config/bak.php) that belong to the selected stage */
    private function tankTypesOfStage(): array
    {
        return collect(config('bak.types', []))
            ->filter(fn (array $type) => $type['stage'] === $this->stage)
            ->keys()
            ->all();
    }
}
