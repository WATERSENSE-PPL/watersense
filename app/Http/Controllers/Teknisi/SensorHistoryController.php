<?php

namespace App\Http\Controllers\Teknisi;

use App\Http\Controllers\Controller;
use App\Http\Requests\Teknisi\SensorHistoryRequest;
use App\Models\Business;
use App\Services\SensorHistoryService;

class SensorHistoryController extends Controller
{
    public function __construct(private SensorHistoryService $service) {}

    public function index(SensorHistoryRequest $request)
    {
        $data = $request->validated();
        $period = $data['period'] ?? 'week';
        $parameter = $data['parameter'] ?? 'turbidity';
        $reactorId = $data['reactor_id'] ?? null;
        $stage = $data['stage'] ?? null;

        [$start, $end] = $this->service->resolveRange(
            $period,
            $data['start_at'] ?? null,
            $data['end_at'] ?? null
        );

        return view('teknisi.histori.index', [
            'readings' => $this->service->history($start, $end, $reactorId, $stage),
            'trend' => $this->service->trend($start, $end, $parameter, $reactorId),
            'summary' => $this->service->summary($start, $end, $reactorId),
            'reactors' => Business::orderBy('name')->get(['id', 'name']),
            'parameters' => SensorHistoryService::PARAMETERS,
            'filters' => compact('period', 'parameter', 'reactorId', 'stage') + [
                'start_at' => $data['start_at'] ?? null,
                'end_at' => $data['end_at'] ?? null,
            ],
            'range' => [$start, $end],
        ]);
    }
}
