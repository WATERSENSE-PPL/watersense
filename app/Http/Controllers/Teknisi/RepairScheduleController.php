<?php

namespace App\Http\Controllers\Teknisi;

use App\Http\Controllers\Controller;
use App\Http\Requests\Teknisi\StoreRepairScheduleRequest;
use App\Models\Device;
use App\Models\Maintenance;
use App\Services\DeviceMaintenanceStatusService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class RepairScheduleController extends Controller
{
    public function index(): View
    {
        $repairs = Maintenance::query()
            ->with(['device.business.owner', 'tank', 'creator', 'approver'])
            ->where('type', Maintenance::TYPE_REPAIR)
            ->latest('id')
            ->paginate(15);

        return view('teknisi.perbaikan.index', [
            'repairs' => $repairs,
        ]);
    }

    public function create(Device $device, DeviceMaintenanceStatusService $statusService): View|RedirectResponse
    {
        $device->loadMissing(['business.owner', 'tank']);
        $maintenanceStatus = $statusService->evaluate($device);

        if ($maintenanceStatus['status'] !== DeviceMaintenanceStatusService::STATUS_REVIEW) {
            return to_route('teknisi.inventaris.index')
                ->with('error', 'Pengajuan perbaikan hanya tersedia untuk perangkat berstatus Perlu Ditinjau.');
        }

        if (! $device->business || ! $device->business->owner) {
            return to_route('teknisi.inventaris.index')
                ->with('error', 'Perangkat belum terhubung ke data usaha dan pelaku usaha.');
        }

        if (Maintenance::pendingRepairForDevice($device->id)->exists()) {
            return to_route('teknisi.inventaris.index')
                ->with('error', 'Perangkat ini sudah memiliki pengajuan perbaikan yang menunggu persetujuan.');
        }

        return view('teknisi.perbaikan.create', [
            'device' => $device,
            'maintenanceStatus' => $maintenanceStatus,
        ]);
    }

    public function store(StoreRepairScheduleRequest $request, Device $device): RedirectResponse
    {
        $validated = $request->validated();
        $timezone = config('app.timezone', 'Asia/Jakarta');

        $scheduledAt = Carbon::createFromFormat(
            'Y-m-d H:i',
            $validated['repair_date'].' '.$validated['start_time'],
            $timezone,
        );
        $endAt = Carbon::createFromFormat(
            'Y-m-d H:i',
            $validated['repair_date'].' '.$validated['end_time'],
            $timezone,
        );

        Maintenance::query()->create([
            'device_id' => $device->id,
            'tank_id' => $device->tank_id,
            'type' => Maintenance::TYPE_REPAIR,
            'title' => 'Perbaikan perangkat: '.$device->device_code,
            'notes' => $validated['notes'],
            'scheduled_at' => $scheduledAt,
            'end_at' => $endAt,
            'cycle_days' => null,
            'approval_status' => Maintenance::APPROVAL_PENDING,
            'status' => Maintenance::STATUS_SCHEDULED,
            'created_by' => $request->user()->id,
        ]);

        return to_route('teknisi.perbaikan.index')
            ->with('status', 'Pengajuan jadwal perbaikan berhasil dikirim ke pelaku usaha untuk diproses.');
    }
}
