<?php

namespace App\Http\Controllers;

use App\Events\SensorDataReceived;
use App\Http\Requests\StoreSensorDataRequest;
use App\Models\Device;
use App\Models\SensorData;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SensorDataController extends Controller
{
    public function create(): View
    {
        return view('teknisi.sensor-data.create', [
            'devices' => Device::query()->with('business')->orderBy('device_code')->get(),
            'thresholds' => config('water_quality.thresholds', []),
        ]);
    }

    public function store(StoreSensorDataRequest $request): RedirectResponse
    {
        $sensorData = SensorData::query()->create([
            ...$request->safe()->only(['device_id', 'ph', 'turbidity', 'tds', 'temperature', 'ec']),
            'recorded_at' => now(),
        ]);

        event(new SensorDataReceived($sensorData));

        return to_route('teknisi.sensor-data.create')
            ->with('status', 'Pembacaan tersimpan. Deteksi anomali dan notifikasi telah dimasukkan ke antrean.');
    }
}
