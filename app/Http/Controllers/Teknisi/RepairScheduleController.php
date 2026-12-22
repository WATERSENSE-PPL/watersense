<?php

namespace App\Http\Controllers\Teknisi;

use App\Http\Controllers\Controller;
use App\Http\Requests\Teknisi\StoreRepairScheduleRequest;
use App\Models\Device;
use App\Models\Maintenance;
use App\Services\DeviceMaintenanceStatusService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class RepairScheduleController extends Controller
{
    public function index(): View
    {
        $repairs = Maintenance::query()
            ->with(['device.business.owner', 'tank', 'creator', 'approver'])
            ->where('type', Maintenance::TYPE_REPAIR)
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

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

        if (! $statusService->canRequestRepair($maintenanceStatus)) {
            return to_route('teknisi.inventaris.index')
                ->with('error', 'Pengajuan perbaikan hanya tersedia untuk perangkat yang perlu ditinjau atau perlu perbaikan.');
        }

        if (! $device->business || ! $device->business->owner) {
            return to_route('teknisi.inventaris.index')
                ->with('error', 'Perangkat belum terhubung ke data usaha dan pelaku usaha.');
        }

        if (Maintenance::blockingRepairForDevice($device->id)->exists()) {
            return to_route('teknisi.inventaris.index')
                ->with('error', 'Perangkat ini sudah memiliki pengajuan/perbaikan aktif yang belum selesai.');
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

        return DB::transaction(function () use ($device, $actor, $scheduledAt, $endAt, $validated): RedirectResponse {
            $lockedDevice = Device::query()->whereKey($device->id)->lockForUpdate()->firstOrFail();
            $lockedDevice->loadMissing(['business.owner', 'tank']);

            if (Maintenance::blockingRepairForDevice($lockedDevice->id)->lockForUpdate()->exists()) {
                return to_route('teknisi.inventaris.index')
                    ->with('error', 'Perangkat ini sudah memiliki pengajuan/perbaikan aktif yang belum selesai.');
            }

            if (Maintenance::query()
                ->overlappingApprovedForDevice($lockedDevice->id, $scheduledAt, $endAt)
                ->lockForUpdate()
                ->exists()) {
                return to_route('teknisi.inventaris.index')
                    ->with('error', 'Perangkat ini sudah memiliki jadwal perbaikan yang disetujui pada waktu tersebut.');
            }

            Maintenance::query()->create([
                'device_id' => $lockedDevice->id,
                'tank_id' => $lockedDevice->tank_id,
                'type' => Maintenance::TYPE_REPAIR,
                'title' => 'Perbaikan perangkat: '.$lockedDevice->device_code,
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
        });
    }

    public function approveReschedule(Request $request, Maintenance $maintenance): RedirectResponse
    {
        abort_if($maintenance->type !== Maintenance::TYPE_REPAIR, 404);
        $now = now(config('app.timezone', 'Asia/Jakarta'));

        return DB::transaction(function () use ($maintenance, $request, $now): RedirectResponse {
            $locked = Maintenance::query()->whereKey($maintenance->id)->lockForUpdate()->firstOrFail();

            if ($locked->approval_status !== Maintenance::APPROVAL_RESCHEDULE_PROPOSED || ! $locked->proposed_scheduled_at) {
                return to_route('teknisi.perbaikan.show', $locked)
                    ->with('error', 'Pengajuan ini tidak memiliki usulan jadwal yang menunggu persetujuan teknisi.');
            }

            if ($locked->isProposalExpired($now)) {
                return to_route('teknisi.perbaikan.show', $locked)
                    ->with('error', 'Usulan jadwal yang sudah lewat tidak dapat disetujui. Minta pelaku usaha mengusulkan jadwal baru.');
            }

            $proposedStart = $locked->proposed_scheduled_at->copy()->timezone(config('app.timezone', 'Asia/Jakarta'));
            $proposedEnd = $locked->proposed_end_at?->copy()->timezone(config('app.timezone', 'Asia/Jakarta'));

            if ($locked->device_id && Maintenance::query()
                ->overlappingApprovedForDevice($locked->device_id, $proposedStart, $proposedEnd, $locked->id)
                ->lockForUpdate()
                ->exists()) {
                return to_route('teknisi.perbaikan.show', $locked)
                    ->with('error', 'Perangkat ini sudah memiliki jadwal perbaikan lain yang disetujui pada waktu tersebut.');
            }

            $actor = $request->user();
            $locked->update([
                'scheduled_at' => $locked->proposed_scheduled_at,
                'end_at' => $locked->proposed_end_at,
                'approval_status' => Maintenance::APPROVAL_APPROVED,
                'approved_by' => $actor->id,
                'approved_at' => $now,
                'status' => Maintenance::STATUS_SCHEDULED,
                'status_history' => $locked->withHistoryEntry(
                    'reschedule_approved',
                    'Usulan perubahan jadwal disetujui oleh teknisi',
                    $actor,
                    $locked->proposed_scheduled_at,
                    $locked->proposed_end_at,
                    $locked->proposal_notes,
                ),
            ]);

            return to_route('teknisi.perbaikan.show', $locked)
                ->with('status', 'Usulan jadwal perbaikan dari pelaku usaha telah disetujui.');
        });
    }

    public function rejectReschedule(Request $request, Maintenance $maintenance): RedirectResponse
    {
        abort_if($maintenance->type !== Maintenance::TYPE_REPAIR, 404);

        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'rejection_reason.required' => 'Alasan penolakan usulan jadwal wajib diisi.',
            'rejection_reason.min' => 'Alasan penolakan minimal 5 karakter.',
            'rejection_reason.max' => 'Alasan penolakan maksimal 1000 karakter.',
        ]);

        $now = now(config('app.timezone', 'Asia/Jakarta'))->startOfMinute();

        return DB::transaction(function () use ($maintenance, $request, $validated, $now): RedirectResponse {
            $locked = Maintenance::query()->whereKey($maintenance->id)->lockForUpdate()->firstOrFail();

            if ($locked->approval_status !== Maintenance::APPROVAL_RESCHEDULE_PROPOSED) {
                return to_route('teknisi.perbaikan.show', $locked)
                    ->with('error', 'Pengajuan ini tidak memiliki usulan jadwal yang menunggu persetujuan teknisi.');
            }

            if ($locked->isProposalExpired($now)) {
                return to_route('teknisi.perbaikan.show', $locked)
                    ->with('error', 'Usulan jadwal yang sudah lewat tidak dapat ditolak. Minta pelaku usaha mengusulkan jadwal baru.');
            }

            $actor = $request->user();
            $locked->update([
                'approval_status' => Maintenance::APPROVAL_REJECTED,
                'status' => Maintenance::STATUS_CANCELLED,
                'approved_by' => $actor->id,
                'approved_at' => now(),
                'rejection_reason' => $validated['rejection_reason'],
                'status_history' => $locked->withHistoryEntry(
                    'reschedule_rejected',
                    'Usulan perubahan jadwal ditolak oleh teknisi',
                    $actor,
                    $locked->proposed_scheduled_at,
                    $locked->proposed_end_at,
                    $validated['rejection_reason'],
                ),
            ]);

            return to_route('teknisi.perbaikan.show', $locked)
                ->with('status', 'Usulan jadwal perbaikan telah ditolak.');
        });
    }

    public function complete(Request $request, Maintenance $maintenance): RedirectResponse
    {
        abort_if($maintenance->type !== Maintenance::TYPE_REPAIR, 404);

        $now = now(config('app.timezone', 'Asia/Jakarta'))->startOfMinute();

        return DB::transaction(function () use ($maintenance, $request, $now): RedirectResponse {
            $locked = Maintenance::query()->whereKey($maintenance->id)->lockForUpdate()->firstOrFail();

            if ($locked->approval_status !== Maintenance::APPROVAL_APPROVED || $locked->status !== Maintenance::STATUS_SCHEDULED) {
                return to_route('teknisi.perbaikan.show', $locked)
                    ->with('error', 'Hanya perbaikan yang sudah disetujui dan masih terjadwal yang dapat ditandai selesai.');
            }

            if ($locked->isScheduledInFuture($now)) {
                return to_route('teknisi.perbaikan.show', $locked)
                    ->with('error', 'Perbaikan belum mencapai jadwalnya dan tidak dapat ditandai selesai lebih awal.');
            }

            $actor = $request->user();
            $locked->update([
                'status' => Maintenance::STATUS_DONE,
                'status_history' => $locked->withHistoryEntry(
                    'completed',
                    'Perbaikan ditandai selesai oleh teknisi',
                    $actor,
                    $locked->scheduled_at,
                    $locked->end_at,
                ),
            ]);

            return to_route('teknisi.perbaikan.show', $locked)
                ->with('status', 'Perbaikan berhasil ditandai selesai.');
        });
    }
}
