<?php

namespace App\Http\Controllers;

use App\Models\SensorReading;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SensorReadingController extends Controller
{
    public function monitor(): View
    {
        return view('teknisi.ec-monitoring', [
            'latestReading' => SensorReading::query()
                ->latest('measured_at')
                ->first(),
        ]);
    }

    public function latest(): JsonResponse
    {
        $reading = SensorReading::query()
            ->latest('measured_at')
            ->first();

        return response()->json([
            'reading' => $reading?->only(['sensor_name', 'ec_value', 'measured_at']),
            'server_time' => now()->toIso8601String(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'sensor_name' => ['required', 'string', 'max:100'],
            'ec_value' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
        ]);

        SensorReading::query()->create([
            ...$validated,
            'measured_at' => now(),
            'recorded_by' => $request->user()->id,
        ]);

        return to_route('teknisi.ec.monitor')
            ->with('status', 'Pembacaan EC berhasil dicatat.');
    }

    public function history(Request $request): View
    {
        $filters = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $readings = SensorReading::query()
            ->when($filters['from'] ?? null, fn ($query, $from) => $query->whereDate('measured_at', '>=', $from))
            ->when($filters['to'] ?? null, fn ($query, $to) => $query->whereDate('measured_at', '<=', $to))
            ->latest('measured_at')
            ->paginate(25)
            ->withQueryString();

        return view('pengawas.histori-data', [
            'readings' => $readings,
            'filters' => $filters,
        ]);
    }
}
