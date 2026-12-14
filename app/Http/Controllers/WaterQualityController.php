<?php

namespace App\Http\Controllers;

use App\Models\Device;
use App\Services\WaterQualityStatusService;
use App\Support\WaterQualityAssessment;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * Indikator status mutu air per reaktor (WAT-13).
 *
 * "Reaktor" adalah perangkat sensor yang terdaftar di tabel devices (WAT-4),
 * dan nilainya berasal dari pembacaan terbaru di sensor_data (WAT-17).
 */
class WaterQualityController extends Controller
{
    public function __construct(private readonly WaterQualityStatusService $statusService) {}

    public function index(): View
    {
        return view('teknisi.reaktor.index', $this->dataReaktor());
    }

    /** Dipanggil halaman setiap beberapa detik untuk memperbarui kartu tanpa reload. */
    public function latest(): JsonResponse
    {
        return response()->json([
            'html' => view('teknisi.reaktor.partials.daftar-reaktor', $this->dataReaktor())->render(),
            'server_time' => now()->toIso8601String(),
        ]);
    }

    private function dataReaktor(): array
    {
        /** @var Collection<int, array{device: Device, penilaian: WaterQualityAssessment}> $reaktor */
        $reaktor = Device::query()
            ->with('latestSensorData')
            ->orderBy('device_code')
            ->get()
            ->map(fn (Device $device) => [
                'device' => $device,
                'penilaian' => $this->statusService->assess($device->latestSensorData),
            ])
            // Reaktor yang paling perlu perhatian tampil paling atas.
            ->sort(fn (array $a, array $b) => $a['penilaian']->attentionRank() <=> $b['penilaian']->attentionRank())
            ->values();

        return [
            'reaktor' => $reaktor,
            'ringkasan' => $reaktor
                ->countBy(fn (array $item) => $item['penilaian']->status?->value ?? 'none')
                ->all(),
        ];
    }
}
