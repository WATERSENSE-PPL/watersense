<?php

namespace App\Http\Controllers\Teknisi;

use App\Http\Controllers\Controller;
use App\Models\Device;
use App\Services\DeviceMaintenanceStatusService;
use Illuminate\View\View;

class DeviceInventoryController extends Controller
{
    public function index(DeviceMaintenanceStatusService $statusService): View
    {
        $devices = Device::query()
            ->with(['business', 'tank'])
            ->latest('id')
            ->paginate(15);

        $maintenanceStatuses = $devices->getCollection()->mapWithKeys(
            fn (Device $device) => [$device->id => $statusService->evaluate($device)]
        );

        $summary = [
            'total' => 0,
            'not_due' => 0,
            'review' => 0,
            'inspect' => 0,
            'no_data' => 0,
        ];

        Device::query()
            ->select(['id', 'installed_at'])
            ->each(function (Device $device) use ($statusService, &$summary) {
                $evaluation = $statusService->evaluate($device);
                $summary['total']++;

                match ($evaluation['status']) {
                    DeviceMaintenanceStatusService::STATUS_NOT_DUE => $summary['not_due']++,
                    DeviceMaintenanceStatusService::STATUS_REVIEW => $summary['review']++,
                    DeviceMaintenanceStatusService::STATUS_INSPECT => $summary['inspect']++,
                    default => $summary['no_data']++,
                };
            });

        // Route pengajuan perbaikan WAT-32 belum tersedia di routes/web.php.
        $wat32EntryRoute = null;

        return view('teknisi.inventaris.index', [
            'devices' => $devices,
            'maintenanceStatuses' => $maintenanceStatuses,
            'summary' => $summary,
            'wat32EntryRoute' => $wat32EntryRoute,
        ]);
    }
}
