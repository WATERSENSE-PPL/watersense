<?php

namespace App\Http\Controllers;

use App\Models\Device;
use App\Models\SensorData;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MonitoringController extends Controller
{
    public function monitor(): View
    {
        return view('teknisi.ec-monitoring', [
            'devices' => $this->perangkatDenganDataTerbaru(),
        ]);
    }

    public function latest(): JsonResponse
    {
        return response()->json([
            'html' => view('teknisi.partials.monitoring-perangkat', [
                'devices' => $this->perangkatDenganDataTerbaru(),
            ])->render(),
            'server_time' => now()->toIso8601String(),
        ]);
    }

    public function history(Request $request): View
    {
        $filters = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $readings = SensorData::query()
            ->with('device')
            ->when($filters['from'] ?? null, fn ($query, $from) => $query->whereDate('recorded_at', '>=', $from))
            ->when($filters['to'] ?? null, fn ($query, $to) => $query->whereDate('recorded_at', '<=', $to))
            ->latest('recorded_at')
            ->paginate(25)
            ->withQueryString();

        return view('pengawas.histori-data', [
            'readings' => $readings,
            'filters' => $filters,
        ]);
    }

    private function perangkatDenganDataTerbaru(): Collection
    {
        return Device::query()
            ->with('latestSensorData')
            ->orderBy('device_code')
            ->get();
    }
}
