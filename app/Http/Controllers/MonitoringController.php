<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Models\Device;
use App\Models\SensorData;
use App\Models\Tank;
use App\Services\WaterQualityStatusService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class MonitoringController extends Controller
{
    public function dashboard(Request $request, WaterQualityStatusService $statusService): View
    {
        $tankId = $this->validatedTankId($request);
        $devices = $this->perangkatDenganDataTerbaru($tankId);

        return view('teknisi.dashboard', [
            'devices' => $devices,
            'qualityAssessments' => $this->qualityAssessments($devices, $statusService),
            'baks' => Tank::active()->orderBy('code')->get(['id', 'code', 'name', 'type', 'status']),
            'selectedTankId' => $tankId,
        ]);
    }

    public function monitor(Request $request, WaterQualityStatusService $statusService): View
    {
        $tankId = $this->validatedTankId($request);
        $devices = $this->perangkatDenganDataTerbaru($tankId);

        return view('teknisi.ec-monitoring', [
            'devices' => $devices,
            'qualityAssessments' => $this->qualityAssessments($devices, $statusService),
            'baks' => Tank::active()->orderBy('code')->get(['id', 'code', 'name', 'type', 'status']),
            'selectedTankId' => $tankId,
        ]);
    }

    public function latest(Request $request, WaterQualityStatusService $statusService): JsonResponse
    {
        $tankId = $this->validatedTankId($request);
        $devices = $this->perangkatDenganDataTerbaru($tankId);

        return response()->json([
            'html' => view('teknisi.partials.monitoring-perangkat', [
                'devices' => $devices,
                'qualityAssessments' => $this->qualityAssessments($devices, $statusService),
            ])->render(),
            'server_time' => now()->toIso8601String(),
        ]);
    }

    public function history(Request $request, WaterQualityStatusService $statusService): View
    {
        $filters = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'business_id' => ['nullable', 'integer', 'exists:businesses,id'],
        ]);
        $supervisorId = $request->user()->id;

        $readingDates = $this->supervisedReadings($supervisorId)
            ->when($filters['business_id'] ?? null, function ($query, $businessId) {
                $query->whereHas('device.tank.business', fn ($query) => $query->whereKey($businessId));
            })
            ->when($filters['from'] ?? null, fn ($query, $from) => $query->whereDate('recorded_at', '>=', $from))
            ->when($filters['to'] ?? null, fn ($query, $to) => $query->whereDate('recorded_at', '<=', $to))
            ->selectRaw('DATE(sensor_data.recorded_at) as reading_date')
            ->distinct()
            ->orderByDesc('reading_date')
            ->paginate(25)
            ->withQueryString();
        $latestReadings = $this->latestReadingPerTankPerDay(
            $supervisorId,
            $filters['business_id'] ?? null,
            $readingDates->getCollection()->pluck('reading_date')->all(),
        );

        return view('pengawas.histori-data', [
            'businesses' => Business::query()
                ->whereHas('area.supervisors', fn ($query) => $query->where('users.id', $supervisorId))
                ->orderBy('name')
                ->get(['id', 'name']),
            'readingDates' => $readingDates,
            'readingsByDate' => $latestReadings->groupBy('reading_date'),
            'qualityAssessments' => $latestReadings->mapWithKeys(
                fn (SensorData $reading) => [$reading->id => $statusService->assess($reading)]
            ),
            'filters' => $filters,
        ]);
    }

    /** Sensor readings from devices in areas the given supervisor is assigned to. */
    private function supervisedReadings(int $supervisorId): Builder
    {
        return SensorData::query()->whereHas(
            'device.tank.business.area.supervisors',
            fn ($query) => $query->where('users.id', $supervisorId),
        );
    }

    /** For each listed date, the last reading of every tank (latest recorded_at, then highest id). */
    private function latestReadingPerTankPerDay(int $supervisorId, ?int $businessId, array $dates): Collection
    {
        if ($dates === []) {
            return new Collection;
        }

        return $this->supervisedReadings($supervisorId)
            ->join('devices as history_devices', 'sensor_data.device_id', '=', 'history_devices.id')
            ->select('sensor_data.*')
            ->selectRaw('DATE(sensor_data.recorded_at) as reading_date')
            ->with(['device.tank.business'])
            ->when($businessId, fn ($query, $businessId) => $query->where('history_devices.business_id', $businessId))
            ->whereNotNull('history_devices.tank_id')
            ->whereIn(DB::raw('DATE(sensor_data.recorded_at)'), $dates)
            ->whereNotExists(function ($query) {
                $query->selectRaw('1')
                    ->from('sensor_data as newer_readings')
                    ->join('devices as newer_devices', 'newer_readings.device_id', '=', 'newer_devices.id')
                    ->whereColumn('newer_devices.tank_id', 'history_devices.tank_id')
                    ->whereRaw('DATE(newer_readings.recorded_at) = DATE(sensor_data.recorded_at)')
                    ->where(fn ($query) => $query->whereColumn('newer_readings.recorded_at', '>', 'sensor_data.recorded_at')
                        ->orWhere(fn ($query) => $query->whereColumn('newer_readings.recorded_at', '=', 'sensor_data.recorded_at')
                            ->whereColumn('newer_readings.id', '>', 'sensor_data.id')));
            })
            ->orderBy('history_devices.tank_id')
            ->orderByDesc('sensor_data.recorded_at')
            ->orderByDesc('sensor_data.id')
            ->get();
    }

    private function validatedTankId(Request $request): ?int
    {
        $filters = $request->validate([
            'tank_id' => ['nullable', 'integer', 'exists:tanks,id'],
        ]);

        return isset($filters['tank_id']) ? (int) $filters['tank_id'] : null;
    }

    private function perangkatDenganDataTerbaru(?int $tankId = null): Collection
    {
        return Device::query()
            ->with(['latestSensorData', 'tank'])
            ->when($tankId !== null, fn ($query) => $query->where('tank_id', $tankId))
            ->orderBy('device_code')
            ->get();
    }

    private function qualityAssessments(Collection $devices, WaterQualityStatusService $statusService): SupportCollection
    {
        return $devices->mapWithKeys(
            fn (Device $device) => [$device->id => $statusService->assess($device->latestSensorData)]
        );
    }
}
