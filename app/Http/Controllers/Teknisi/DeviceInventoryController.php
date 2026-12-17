<?php

namespace App\Http\Controllers\Teknisi;

use App\Http\Controllers\Controller;
use App\Models\Device;
use App\Services\DeviceMaintenanceStatusService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DeviceInventoryController extends Controller
{
    public function index(DeviceMaintenanceStatusService $statusService): View
    {
        $devices = Device::query()
            ->with(['business', 'tank', 'latestInspection'])
            ->latest('id')
            ->paginate(15);

        $maintenanceStatuses = $devices->getCollection()->mapWithKeys(
            fn (Device $device) => [$device->id => $statusService->evaluate($device)]
        );

        $timezone = config('app.timezone', 'Asia/Jakarta');
        $reviewCutoff = Carbon::now($timezone)->startOfDay()->subDays(DeviceMaintenanceStatusService::REVIEW_DAYS)->toDateString();
        $inspectCutoff = Carbon::now($timezone)->startOfDay()->subDays(DeviceMaintenanceStatusService::INSPECTION_DAYS)->toDateString();

        $latestInspection = DB::table('maintenance_logs')
            ->select('device_id', DB::raw('MAX(performed_at) as last_inspected_at'))
            ->groupBy('device_id');

        $referenceDate = 'COALESCE(latest_inspections.last_inspected_at, devices.installed_at)';

        $summary = Device::query()
            ->leftJoinSub($latestInspection, 'latest_inspections', function ($join) {
                $join->on('devices.id', '=', 'latest_inspections.device_id');
            })
            ->selectRaw('COUNT(*) as total')
            ->selectRaw("SUM(CASE WHEN {$referenceDate} IS NULL THEN 1 ELSE 0 END) as no_data")
            ->selectRaw("SUM(CASE WHEN {$referenceDate} IS NOT NULL AND {$referenceDate} <= ? THEN 1 ELSE 0 END) as inspect", [$inspectCutoff])
            ->selectRaw("SUM(CASE WHEN {$referenceDate} IS NOT NULL AND {$referenceDate} <= ? AND {$referenceDate} > ? THEN 1 ELSE 0 END) as review", [$reviewCutoff, $inspectCutoff])
            ->selectRaw("SUM(CASE WHEN {$referenceDate} IS NOT NULL AND {$referenceDate} > ? THEN 1 ELSE 0 END) as not_due", [$reviewCutoff])
            ->first();

        // Route pengajuan perbaikan WAT-32 belum tersedia di routes/web.php.
        $wat32EntryRoute = null;

        return view('teknisi.inventaris.index', [
            'devices' => $devices,
            'maintenanceStatuses' => $maintenanceStatuses,
            'summary' => [
                'total' => (int) ($summary->total ?? 0),
                'not_due' => (int) ($summary->not_due ?? 0),
                'review' => (int) ($summary->review ?? 0),
                'inspect' => (int) ($summary->inspect ?? 0),
                'no_data' => (int) ($summary->no_data ?? 0),
            ],
            'wat32EntryRoute' => $wat32EntryRoute,
        ]);
    }
}
