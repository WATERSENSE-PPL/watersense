<?php

namespace App\Http\Controllers;

use App\Models\Device;
use App\Models\LabData;
use App\Models\SensorData;
use App\Services\WaterQualityStatusService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class DashboardController extends Controller
{
    private const COMPARISON_PARAMETERS = ['ph', 'bod', 'cod', 'tss', 'oil_grease'];

    private const STAGE_DEFINITIONS = [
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

    public function usahaDashboard(Request $request, WaterQualityStatusService $statusService): View
    {
        $businesses = $request->user()->businesses()->with('devices')->get();
        $businessIds = $businesses->pluck('id')->all();
        $devices = $businesses->flatMap(fn ($business) => $business->devices)->values();
        $deviceBusinessIds = $devices->mapWithKeys(fn ($device) => [$device->id => $device->business_id]);

        $latestSensorData = $this->latestSensorData($devices->pluck('id')->all());
        $latestLabData = $this->latestLabData($businessIds);
        $sensorReadingsBySample = $this->sensorReadingsForSamples($latestLabData, $deviceBusinessIds);

        return view('usaha.dashboard', [
            'businesses' => $businesses,
            'devices' => $devices,
            'latestSensorData' => $latestSensorData,
            'qualityAssessments' => $latestSensorData->map(
                fn (SensorData $reading) => $statusService->assess($reading)
            ),
            'stages' => $this->buildStages($latestLabData, $sensorReadingsBySample, $deviceBusinessIds),
            'summary' => [
                'device_count' => $devices->count(),
                'online_device_count' => $devices
                    ->filter(fn (Device $device) => $device->connection_status === 'online')
                    ->count(),
                'lab_sample_count' => $this->labSampleCount($businessIds),
                'latest_sensor_at' => $latestSensorData->pluck('recorded_at')->filter()->max(),
                'latest_lab_at' => $latestLabData->pluck('sampled_at')->filter()->max(),
            ],
        ]);
    }

    /** Latest sensor reading per device, keyed by device_id. */
    private function latestSensorData(array $deviceIds): Collection
    {
        if ($deviceIds === []) {
            return collect();
        }

        $latestTimestamps = SensorData::query()
            ->whereIn('device_id', $deviceIds)
            ->selectRaw('device_id, MAX(recorded_at) as recorded_at')
            ->groupBy('device_id');

        return SensorData::query()
            ->joinSub($latestTimestamps, 'latest_sensor', function ($join) {
                $join->on('sensor_data.device_id', '=', 'latest_sensor.device_id')
                    ->on('sensor_data.recorded_at', '=', 'latest_sensor.recorded_at');
            })
            ->select('sensor_data.*')
            ->get()
            ->keyBy('device_id');
    }

    private function labSampleCount(array $businessIds): int
    {
        return $businessIds === []
            ? 0
            : LabData::query()->whereIn('business_id', $businessIds)->count();
    }

    /** Latest lab sample per business, process stage and waste type. */
    private function latestLabData(array $businessIds): Collection
    {
        if ($businessIds === []) {
            return collect();
        }

        $latestSamples = LabData::query()
            ->whereIn('business_id', $businessIds)
            ->selectRaw('business_id, process_stage, waste_type, MAX(sampled_at) as sampled_at')
            ->groupBy('business_id', 'process_stage', 'waste_type');

        return LabData::query()
            ->joinSub($latestSamples, 'latest_lab', function ($join) {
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
    }

    /** Latest sensor reading on each lab sample's device and day, keyed by "device_id|Y-m-d". */
    private function sensorReadingsForSamples(Collection $latestLabData, Collection $deviceBusinessIds): Collection
    {
        $samplePairs = $this->samplePairs($latestLabData, $deviceBusinessIds);

        if ($samplePairs->isEmpty()) {
            return collect();
        }

        $readingKey = fn (SensorData $reading) => $reading->device_id.'|'.$reading->recorded_at->toDateString();

        return SensorData::query()
            ->where(function ($query) use ($samplePairs) {
                foreach ($samplePairs as $sample) {
                    $query->orWhere(fn ($query) => $query->where('device_id', $sample['device_id'])
                        ->whereDate('recorded_at', $sample['sampled_at']));
                }
            })
            ->orderByDesc('recorded_at')
            ->orderByDesc('id')
            ->get()
            ->unique($readingKey)
            ->keyBy($readingKey);
    }

    /** Distinct (device, day) pairs of lab samples taken on a device of the sample's own business. */
    private function samplePairs(Collection $latestLabData, Collection $deviceBusinessIds): Collection
    {
        return $latestLabData
            ->filter(fn (LabData $sample) => $this->sampleOnOwnDevice($sample, $sample->business_id, $deviceBusinessIds))
            ->map(fn (LabData $sample) => [
                'device_id' => $sample->device_id,
                'sampled_at' => $sample->sampled_at->toDateString(),
            ])
            ->unique(fn (array $sample) => $sample['device_id'].'|'.$sample['sampled_at'])
            ->values();
    }

    private function sampleOnOwnDevice(?LabData $sample, $businessId, Collection $deviceBusinessIds): bool
    {
        return $sample !== null
            && $sample->device_id !== null
            && $deviceBusinessIds->get($sample->device_id) === $businessId;
    }

    private function buildStages(Collection $latestLabData, Collection $sensorReadingsBySample, Collection $deviceBusinessIds): Collection
    {
        return collect(self::STAGE_DEFINITIONS)->map(function (array $stage) use ($latestLabData, $sensorReadingsBySample, $deviceBusinessIds) {
            $stage['samples'] = $latestLabData
                ->where('process_stage', $stage['slug'])
                ->groupBy('business_id')
                ->map(fn (Collection $samples) => $this->businessStageSummary($samples, $sensorReadingsBySample, $deviceBusinessIds))
                ->values();

            return $stage;
        });
    }

    /** Raw vs treated samples of one business in one stage, with their matching sensor readings. */
    private function businessStageSummary(Collection $samples, Collection $sensorReadingsBySample, Collection $deviceBusinessIds): array
    {
        $first = $samples->first();
        $raw = $samples->firstWhere('waste_type', 'raw');
        $treated = $samples->firstWhere('waste_type', 'treated');
        $hasPairedSamples = $raw !== null && $treated !== null;

        $sensorReadingFor = fn (?LabData $sample): ?SensorData => $this->sampleOnOwnDevice($sample, $first->business_id, $deviceBusinessIds)
            ? $sensorReadingsBySample->get($sample->device_id.'|'.$sample->sampled_at->toDateString())
            : null;

        return [
            'business' => $first->business?->name,
            'raw' => $raw,
            'treated' => $treated,
            'comparison' => $hasPairedSamples ? $this->compareSamples($raw, $treated) : null,
            'comparison_context' => $hasPairedSamples
                ? 'Sampel berasal dari usaha dan tahap yang sama; perangkat input dan output dapat berbeda.'
                : null,
            'raw_sensor' => $sensorReadingFor($raw),
            'treated_sensor' => $sensorReadingFor($treated),
        ];
    }

    /** Treated minus raw for each parameter, or null when either value is missing. */
    private function compareSamples(LabData $raw, LabData $treated): array
    {
        return collect(self::COMPARISON_PARAMETERS)
            ->mapWithKeys(fn (string $parameter) => [
                $parameter => $raw->{$parameter} !== null && $treated->{$parameter} !== null
                    ? (float) $treated->{$parameter} - (float) $raw->{$parameter}
                    : null,
            ])
            ->all();
    }
}
