<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMaintenanceLogRequest;
use App\Models\Device;
use App\Models\Incident;
use App\Models\MaintenanceLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Riwayat perawatan perangkat: Teknisi Operasional mencatat hasil pekerjaan
 * perbaikan agar jejak perawatan tetap tersimpan (WAT-23).
 */
class MaintenanceLogController extends Controller
{
    public function index(Request $request): View
    {
        $deviceId = $request->integer('device') ?: null;

        return view('teknisi.riwayat-perawatan.index', [
            'logs' => MaintenanceLog::query()
                ->with('device', 'incident', 'recorder')
                ->when($deviceId, fn ($query) => $query->where('device_id', $deviceId))
                ->latest('performed_at')
                ->latest('id')
                ->paginate(15)
                ->withQueryString(),
            'devices' => Device::query()->orderBy('device_code')->get(),
            'deviceId' => $deviceId,
            'totalLogs' => MaintenanceLog::query()->count(),
        ]);
    }

    public function create(Request $request): View
    {
        $incident = $request->integer('incident')
            ? Incident::query()->with('device')->find($request->integer('incident'))
            : null;

        return view('teknisi.riwayat-perawatan.create', [
            'devices' => Device::query()->orderBy('device_code')->get(),
            'incident' => $incident,
            'results' => MaintenanceLog::RESULTS,
        ]);
    }

    public function store(StoreMaintenanceLogRequest $request): RedirectResponse
    {
        $log = MaintenanceLog::create([
            ...$request->validated(),
            'recorded_by' => $request->user()->id,
        ]);

        return to_route('teknisi.riwayat.index', ['device' => $log->device_id])
            ->with('status', 'Riwayat perawatan berhasil dicatat.');
    }
}
