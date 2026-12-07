<?php

namespace App\Http\Controllers;

use App\Models\Device;
use App\Models\LabData;
use App\Models\SensorData;
use App\Services\WaterQualityStatusService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function usahaDashboard(Request $request, WaterQualityStatusService $statusService): View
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
        $sensorReadingsBySample = collect();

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
                ->with(['business', 'device'])
                ->select('lab_data.*')
                ->orderByDesc('lab_data.sampled_at')
                ->orderByDesc('lab_data.id')
                ->get();

            $deviceBusinessIds = $devices->mapWithKeys(
                fn ($device) => [$device->id => $device->business_id]
            );
            $samplePairs = $latestLabData
                ->filter(fn (LabData $sample) => $sample->device_id !== null
                    && $deviceBusinessIds->get($sample->device_id) === $sample->business_id)
                ->map(fn (LabData $sample) => [
                    'device_id' => $sample->device_id,
                    'sampled_at' => $sample->sampled_at->toDateString(),
                ])
                ->unique(fn (array $sample) => $sample['device_id'].'|'.$sample['sampled_at'])
                ->values();

            if ($samplePairs->isNotEmpty()) {
                $sensorReadingsBySample = SensorData::query()
                    ->where(function ($query) use ($samplePairs) {
                        foreach ($samplePairs as $sample) {
                            $query->orWhere(function ($query) use ($sample) {
                                $query->where('device_id', $sample['device_id'])
                                    ->whereDate('recorded_at', $sample['sampled_at']);
                            });
                        }
                    })
                    ->orderByDesc('recorded_at')
                    ->orderByDesc('id')
                    ->get()
                    ->unique(fn (SensorData $reading) => $reading->device_id.'|'.$reading->recorded_at->toDateString())
                    ->keyBy(fn (SensorData $reading) => $reading->device_id.'|'.$reading->recorded_at->toDateString());
            }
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

        $deviceBusinessIds = $devices->mapWithKeys(
            fn ($device) => [$device->id => $device->business_id]
        );
        $stages = collect($stageDefinitions)->map(function (array $stage) use ($latestLabData, $sensorReadingsBySample, $deviceBusinessIds) {
            $stage['samples'] = $latestLabData
                ->where('process_stage', $stage['slug'])
                ->groupBy('business_id')
                ->map(function ($samples) use ($sensorReadingsBySample, $deviceBusinessIds) {
                    $first = $samples->first();
                    $raw = $samples->firstWhere('waste_type', 'raw');
                    $treated = $samples->firstWhere('waste_type', 'treated');
                    $hasPairedSamples = $raw !== null && $treated !== null;

                    $sensorReadingFor = function (?LabData $sample) use ($sensorReadingsBySample, $deviceBusinessIds, $first): ?SensorData {
                        if (! $sample
                            || $sample->device_id === null
                            || $deviceBusinessIds->get($sample->device_id) !== $first->business_id) {
                            return null;
                        }

                        return $sensorReadingsBySample->get(
                            $sample->device_id.'|'.$sample->sampled_at->toDateString()
                        );
                    };

                    return [
                        'business' => $first->business?->name,
                        'raw' => $raw,
                        'treated' => $treated,
                        'comparison' => $hasPairedSamples
                            ? collect(['ph', 'bod', 'cod', 'tss', 'oil_grease'])
                                ->mapWithKeys(fn (string $parameter) => [
                                    $parameter => $raw->{$parameter} !== null && $treated->{$parameter} !== null
                                        ? (float) $treated->{$parameter} - (float) $raw->{$parameter}
                                        : null,
                                ])
                                ->all()
                            : null,
                        'comparison_context' => $hasPairedSamples
                            ? 'Sampel berasal dari usaha dan tahap yang sama; perangkat input dan output dapat berbeda.'
                            : null,
                        'raw_sensor' => $sensorReadingFor($raw),
                        'treated_sensor' => $sensorReadingFor($treated),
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
        $qualityAssessments = $latestSensorData->map(
            fn (SensorData $reading) => $statusService->assess($reading)
        );

        return view('usaha.dashboard', [
            'businesses' => $businesses,
            'devices' => $devices,
            'latestSensorData' => $latestSensorData,
            'qualityAssessments' => $qualityAssessments,
            'stages' => $stages,
            'summary' => [
                'device_count' => $devices->count(),
                'online_device_count' => $devices
                    ->filter(fn (Device $device) => $device->connection_status === 'online')
                    ->count(),
                'lab_sample_count' => $labSampleCount,
                'latest_sensor_at' => $latestSensorAt,
                'latest_lab_at' => $latestLabAt,
            ],
        ]);
    }
}
