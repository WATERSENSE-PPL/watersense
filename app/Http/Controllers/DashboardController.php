<?php

namespace App\Http\Controllers;

use App\Models\LabData;
use App\Models\SensorData;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function usahaDashboard(Request $request): View
    {
        $businesses = $request->user()->businesses()->with('devices')->get();
        $businessIds = $businesses->pluck('id')->all();
        $devices = $businesses->flatMap(fn ($business) => $business->devices)->values();
        $deviceIds = $devices->pluck('id')->all();

        $latestSensorData = collect();

        if ($deviceIds !== []) {
            $latestSensorTimestamps = SensorData::query()
                ->whereIn('device_id', $deviceIds)
                ->selectRaw('device_id, MAX(recorded_at) as recorded_at')
                ->groupBy('device_id');

            $latestSensorData = SensorData::query()
                ->joinSub($latestSensorTimestamps, 'latest_sensor', function ($join) {
                    $join->on('sensor_data.device_id', '=', 'latest_sensor.device_id')
                        ->on('sensor_data.recorded_at', '=', 'latest_sensor.recorded_at');
                })
                ->select('sensor_data.*')
                ->get()
                ->keyBy('device_id');
        }

        $latestLabData = collect();
        $labSampleCount = 0;

        if ($businessIds !== []) {
            $businessLabData = LabData::query()->whereIn('business_id', $businessIds);
            $labSampleCount = (clone $businessLabData)->count();

            $latestLabSamples = (clone $businessLabData)
                ->selectRaw('business_id, process_stage, waste_type, MAX(sampled_at) as sampled_at')
                ->groupBy('business_id', 'process_stage', 'waste_type');

            $latestLabData = LabData::query()
                ->joinSub($latestLabSamples, 'latest_lab', function ($join) {
                    $join->on('lab_data.business_id', '=', 'latest_lab.business_id')
                        ->on('lab_data.process_stage', '=', 'latest_lab.process_stage')
                        ->on('lab_data.waste_type', '=', 'latest_lab.waste_type')
                        ->on('lab_data.sampled_at', '=', 'latest_lab.sampled_at');
                })
                ->with('business')
                ->select('lab_data.*')
                ->orderByDesc('lab_data.sampled_at')
                ->orderByDesc('lab_data.id')
                ->get();
        }

        $stageDefinitions = [
            [
                'slug' => 'pembentukan',
                'nama' => 'Pembentukan koagulan',
                'deskripsi' => 'Anoda terlarut menghasilkan ion koagulan melalui proses elektrolisis.',
            ],
            [
                'slug' => 'destabilisasi',
                'nama' => 'Destabilisasi kontaminan',
                'deskripsi' => 'Muatan partikel pencemar dinetralkan agar dapat bergabung.',
            ],
            [
                'slug' => 'agregasi',
                'nama' => 'Agregasi dan pembentukan flok',
                'deskripsi' => 'Partikel yang telah netral berkumpul membentuk flok.',
            ],
            [
                'slug' => 'pemisahan',
                'nama' => 'Pemisahan',
                'deskripsi' => 'Flok dipisahkan dari air melalui pengendapan atau pengapungan.',
            ],
        ];

        $stages = collect($stageDefinitions)->map(function (array $stage) use ($latestLabData) {
            $stage['samples'] = $latestLabData
                ->where('process_stage', $stage['slug'])
                ->groupBy('business_id')
                ->map(function ($samples) {
                    $first = $samples->first();

                    return [
                        'business' => $first->business?->name,
                        'raw' => $samples->firstWhere('waste_type', 'raw'),
                        'treated' => $samples->firstWhere('waste_type', 'treated'),
                    ];
                })
                ->values();

            return $stage;
        });

        $latestSensorAt = $latestSensorData
            ->pluck('recorded_at')
            ->filter()
            ->max();
        $latestLabAt = $latestLabData->pluck('sampled_at')->filter()->max();

        return view('usaha.dashboard', [
            'businesses' => $businesses,
            'devices' => $devices,
            'latestSensorData' => $latestSensorData,
            'stages' => $stages,
            'summary' => [
                'device_count' => $devices->count(),
                'online_device_count' => $devices->where('status', 'online')->count(),
                'lab_sample_count' => $labSampleCount,
                'latest_sensor_at' => $latestSensorAt,
                'latest_lab_at' => $latestLabAt,
            ],
        ]);
    }
}
