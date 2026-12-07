<?php

namespace App\Http\Controllers\Teknisi;

use App\Http\Controllers\Controller;
use App\Http\Requests\Teknisi\SensorHistoryRequest;
use App\Models\Business;
use App\Models\Tank;
use App\Services\SensorHistoryService;

class SensorHistoryController extends Controller
{
    public function __construct(private SensorHistoryService $service) {}

    public function index(SensorHistoryRequest $request)
    {
        $data = $request->validated();
        $period = $data['period'] ?? 'week';
        $parameter = $data['parameter'] ?? 'turbidity';
        $businessId = isset($data['business_id']) ? (int) $data['business_id'] : null;
        $tankId = isset($data['tank_id']) ? (int) $data['tank_id'] : null;
        $stage = $data['stage'] ?? null;

        [$start, $end] = $this->service->resolveRange(
            $period,
            $data['start_at'] ?? null,
            $data['end_at'] ?? null
        );

        return view('teknisi.histori.index', [
            'readings' => $this->service->history($start, $end, $businessId, $tankId, $stage),
            'trend' => $this->service->trend($start, $end, $parameter, $businessId, $tankId, $stage),
            'summary' => $this->service->summary($start, $end, $businessId, $tankId),
            'businesses' => Business::query()->orderBy('name')->get(['id', 'name']),
            'baks' => Tank::query()
                ->with('business:id,name')
                ->orderBy('business_id')
                ->orderBy('sequence')
                ->get(['id', 'business_id', 'code', 'name', 'type']),
            'stages' => config('bak.stages'),
            'parameters' => SensorHistoryService::PARAMETERS,
            'filters' => compact('period', 'parameter', 'businessId', 'tankId', 'stage') + [
                'start_at' => $data['start_at'] ?? null,
                'end_at' => $data['end_at'] ?? null,
            ],
            'range' => [$start, $end],
        ]);
    }
}
