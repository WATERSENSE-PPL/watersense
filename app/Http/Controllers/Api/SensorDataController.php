<?php

namespace App\Http\Controllers\Api;

use App\Events\SensorDataReceived;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDeviceSensorDataRequest;
use App\Models\SensorData;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class SensorDataController extends Controller
{
    public function store(StoreDeviceSensorDataRequest $request): JsonResponse
    {
        $device = $request->attributes->get('device');

        $sensorData = DB::transaction(function () use ($request, $device) {
            $sensorData = SensorData::query()->create([
                ...$request->safe()->only(['ph', 'turbidity', 'tds', 'temperature', 'ec']),
                'device_id' => $device->id,
                'recorded_at' => $this->waktuBaca($request->validated('recorded_at')),
            ]);

            $device->update(['status' => 'online', 'last_seen_at' => now()]);

            return $sensorData;
        });

        event(new SensorDataReceived($sensorData));

        return response()->json([
            'id' => $sensorData->id,
            'recorded_at' => $sensorData->recorded_at->toIso8601String(),
        ], 201);
    }

    /** Model menyimpan jam apa adanya, jadi offset dari perangkat harus dikonversi lebih dulu. */
    private function waktuBaca(?string $recordedAt): Carbon
    {
        return $recordedAt
            ? Carbon::parse($recordedAt)->setTimezone(config('app.timezone'))
            : now();
    }
}
