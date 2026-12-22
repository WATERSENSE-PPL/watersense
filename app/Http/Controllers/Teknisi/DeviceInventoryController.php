<?php

namespace App\Http\Controllers\Teknisi;

use App\Http\Controllers\Controller;
use App\Models\Device;
use App\Models\Maintenance;
use App\Services\DeviceMaintenanceStatusService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DeviceInventoryController extends Controller
{
    public function index(DeviceMaintenanceStatusService $statusService): View
    {
        $devices = Device::query()
            ->with(['business.owner', 'tank', 'latestInspection', 'latestRepairRequest'])
            ->latest('id')
            ->paginate(15);

        $deviceIds = $devices->getCollection()->pluck('id');
        $pendingRepairDeviceIds = $deviceIds->isEmpty()
            ? collect()
            : Maintenance::query()
                ->whereIn('device_id', $deviceIds)
                ->where('type', Maintenance::TYPE_REPAIR)
                ->whereIn('approval_status', [Maintenance::APPROVAL_PENDING, Maintenance::APPROVAL_RESCHEDULE_PROPOSED])
                ->where('status', Maintenance::STATUS_SCHEDULED)
                ->pluck('device_id')
                ->flip();

        $maintenanceStatuses = $devices->getCollection()->mapWithKeys(function (Device $device) use ($statusService, $pendingRepairDeviceIds) {
            $evaluation = $statusService->evaluate($device);
            $latestRepair = $device->latestRepairRequest;
            $hasActiveRepair = $latestRepair?->isActiveRepairRequest() ?? false;

            $evaluation['latest_repair'] = $latestRepair;
            $evaluation['has_active_repair'] = $hasActiveRepair;
            $evaluation['has_pending_repair'] = $pendingRepairDeviceIds->has($device->id);
            $evaluation['can_request_repair'] = $statusService->canRequestRepair($evaluation)
                && ! $hasActiveRepair;
            $evaluation['has_business_owner'] = (bool) ($device->business && $device->business->owner);

            return [$device->id => $evaluation];
        });

        $timezone = config('app.timezone', 'Asia/Jakarta');
        $reviewCutoff = Carbon::now($timezone)->startOfDay()->subDays(DeviceMaintenanceStatusService::REVIEW_DAYS)->toDateString();
        $inspectCutoff = Carbon::now($timezone)->startOfDay()->subDays(DeviceMaintenanceStatusService::INSPECTION_DAYS)->toDateString();

        $latestInspection = DB::table('maintenance_logs as ml')
            ->join('devices as d', 'd.id', '=', 'ml.device_id')
            ->where(function ($query) {
                $query->whereRaw('DATE(ml.performed_at) >= DATE(d.installed_at)')
                    ->orWhereNull('d.installed_at');
            })
            ->select('ml.device_id', DB::raw('MAX(DATE(ml.performed_at)) as last_inspected_at'))
            ->groupBy('ml.device_id');

        $referenceDate = 'COALESCE(latest_inspections.last_inspected_at, DATE(devices.installed_at))';

        $summary = Device::query()
            ->leftJoinSub($latestInspection, 'latest_inspections', function ($join) {
                $join->on('devices.id', '=', 'latest_inspections.device_id');
            })
            ->selectRaw(
                'COUNT(*) as total,'
                ."SUM(CASE WHEN {$referenceDate} IS NULL THEN 1 ELSE 0 END) as no_data,"
                ."SUM(CASE WHEN {$referenceDate} <= ? THEN 1 ELSE 0 END) as inspect,"
                ."SUM(CASE WHEN {$referenceDate} > ? AND {$referenceDate} <= ? THEN 1 ELSE 0 END) as review,"
                ."SUM(CASE WHEN {$referenceDate} > ? THEN 1 ELSE 0 END) as not_due",
                [$inspectCutoff, $inspectCutoff, $reviewCutoff, $reviewCutoff]
            )
            ->first();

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
        ]);
    }
}
