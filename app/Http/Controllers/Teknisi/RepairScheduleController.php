<?php

namespace App\Http\Controllers\Teknisi;

use App\Http\Controllers\Controller;
use App\Http\Requests\Teknisi\StoreRepairScheduleRequest;
use App\Models\Device;
use App\Models\Maintenance;
use App\Services\DeviceMaintenanceStatusService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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

    public function show(Maintenance $maintenance): View
    {
        abort_if($maintenance->type !== Maintenance::TYPE_REPAIR, 404);

        $maintenance->loadMissing(['device.business.owner', 'tank', 'creator', 'approver']);

        return view('teknisi.perbaikan.show', [
            'repair' => $maintenance,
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
        $scheduledAt = Maintenance::combineDateAndTime($validated['repair_date'], $validated['start_time']);
        $endAt = Maintenance::combineDateAndTime($validated['repair_date'], $validated['end_time']);
        $actor = $request->user();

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
            'created_by' => $actor->id,
            'status_history' => [
                Maintenance::historyEntry(
                    'submitted',
                    'Pengajuan jadwal perbaikan dibuat oleh teknisi',
                    $actor,
                    $scheduledAt,
                    $endAt,
                    $validated['notes'],
                ),
            ],
        ]);

        return to_route('teknisi.perbaikan.index')
            ->with('status', 'Pengajuan jadwal perbaikan berhasil dikirim ke pelaku usaha untuk diproses.');
    }

    public function approveReschedule(Request $request, Maintenance $maintenance): RedirectResponse
    {
        abort_if($maintenance->type !== Maintenance::TYPE_REPAIR, 404);

        if ($maintenance->approval_status !== Maintenance::APPROVAL_RESCHEDULE_PROPOSED || ! $maintenance->proposed_scheduled_at) {
            return to_route('teknisi.perbaikan.show', $maintenance)
                ->with('error', 'Pengajuan ini tidak memiliki usulan jadwal yang menunggu persetujuan teknisi.');
        }

        $actor = $request->user();
        $maintenance->update([
            'scheduled_at' => $maintenance->proposed_scheduled_at,
            'end_at' => $maintenance->proposed_end_at,
            'approval_status' => Maintenance::APPROVAL_APPROVED,
            'approved_by' => $actor->id,
            'approved_at' => now(),
            'status' => Maintenance::STATUS_SCHEDULED,
            'status_history' => $maintenance->withHistoryEntry(
                'reschedule_approved',
                'Usulan perubahan jadwal disetujui oleh teknisi',
                $actor,
                $maintenance->proposed_scheduled_at,
                $maintenance->proposed_end_at,
                $maintenance->proposal_notes,
            ),
        ]);

        return to_route('teknisi.perbaikan.show', $maintenance)
            ->with('status', 'Usulan jadwal perbaikan dari pelaku usaha telah disetujui.');
    }

    public function rejectReschedule(Request $request, Maintenance $maintenance): RedirectResponse
    {
        abort_if($maintenance->type !== Maintenance::TYPE_REPAIR, 404);

        if ($maintenance->approval_status !== Maintenance::APPROVAL_RESCHEDULE_PROPOSED) {
            return to_route('teknisi.perbaikan.show', $maintenance)
                ->with('error', 'Pengajuan ini tidak memiliki usulan jadwal yang menunggu persetujuan teknisi.');
        }

        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'rejection_reason.required' => 'Alasan penolakan usulan jadwal wajib diisi.',
            'rejection_reason.min' => 'Alasan penolakan minimal 5 karakter.',
            'rejection_reason.max' => 'Alasan penolakan maksimal 1000 karakter.',
        ]);

        $actor = $request->user();
        $maintenance->update([
            'approval_status' => Maintenance::APPROVAL_REJECTED,
            'status' => Maintenance::STATUS_CANCELLED,
            'approved_by' => $actor->id,
            'approved_at' => now(),
            'rejection_reason' => $validated['rejection_reason'],
            'status_history' => $maintenance->withHistoryEntry(
                'reschedule_rejected',
                'Usulan perubahan jadwal ditolak oleh teknisi',
                $actor,
                $maintenance->proposed_scheduled_at,
                $maintenance->proposed_end_at,
                $validated['rejection_reason'],
            ),
        ]);

        return to_route('teknisi.perbaikan.show', $maintenance)
            ->with('status', 'Usulan jadwal perbaikan telah ditolak.');
    }
}
