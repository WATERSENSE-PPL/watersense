<?php

namespace App\Http\Controllers\Usaha;

use App\Http\Controllers\Controller;
use App\Http\Requests\Usaha\ProposeRepairScheduleRequest;
use App\Http\Requests\Usaha\RejectRepairScheduleRequest;
use App\Models\Maintenance;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class RepairApprovalController extends Controller
{
    public function index(Request $request): View
    {
        $repairs = Maintenance::query()
            ->forBusinessOwner($request->user()->id)
            ->with(['device.business', 'tank', 'creator', 'approver'])
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('usaha.perbaikan.index', [
            'repairs' => $repairs,
        ]);
    }

    public function show(Request $request, Maintenance $maintenance): View
    {
        $this->authorizeRepair($request, $maintenance);

        $maintenance->loadMissing(['device.business.owner', 'tank', 'creator', 'approver']);

        return view('usaha.perbaikan.show', [
            'repair' => $maintenance,
        ]);
    }

    public function approve(Request $request, Maintenance $maintenance): RedirectResponse
    {
        $this->authorizeRepair($request, $maintenance);
        $now = now(config('app.timezone', 'Asia/Jakarta'));

        return DB::transaction(function () use ($maintenance, $request, $now): RedirectResponse {
            $locked = Maintenance::query()->whereKey($maintenance->id)->lockForUpdate()->firstOrFail();
            $this->authorizeRepair($request, $locked);

            if (! $this->isAwaitingBusinessOwner($locked)) {
                return to_route('usaha.perbaikan.show', $locked)
                    ->with('error', 'Pengajuan ini sudah diproses atau sedang menunggu konfirmasi teknisi.');
            }

            $scheduledAt = $locked->scheduled_at?->copy()->timezone(config('app.timezone', 'Asia/Jakarta'));
            if (! $scheduledAt) {
                return to_route('usaha.perbaikan.show', $locked)
                    ->with('error', 'Pengajuan ini tidak memiliki jadwal yang dapat disetujui.');
            }

            if ($locked->isExpiredForApproval($now)) {
                return to_route('usaha.perbaikan.show', $locked)
                    ->with('error', 'Jadwal perbaikan yang sudah lewat tidak dapat disetujui. Minta teknisi mengajukan jadwal baru.');
            }

            if ($locked->device_id && Maintenance::query()
                ->overlappingApprovedForDevice($locked->device_id, $scheduledAt, $locked->end_at?->copy()->timezone(config('app.timezone', 'Asia/Jakarta')), $locked->id)
                ->lockForUpdate()
                ->exists()) {
                return to_route('usaha.perbaikan.show', $locked)
                    ->with('error', 'Perangkat ini sudah memiliki jadwal perbaikan lain yang disetujui pada waktu yang tumpang tindih.');
            }

            $actor = $request->user();
            $locked->update([
                'approval_status' => Maintenance::APPROVAL_APPROVED,
                'approved_by' => $actor->id,
                'approved_at' => $now,
                'status_history' => $locked->withHistoryEntry(
                    'approved',
                    'Jadwal perbaikan disetujui oleh pelaku usaha',
                    $actor,
                    $locked->scheduled_at,
                    $locked->end_at,
                ),
            ]);

            return to_route('usaha.perbaikan.show', $locked)
                ->with('status', 'Jadwal perbaikan berhasil disetujui.');
        });
    }

    public function proposeReschedule(ProposeRepairScheduleRequest $request, Maintenance $maintenance): RedirectResponse
    {
        $this->authorizeRepair($request, $maintenance);
        $now = now(config('app.timezone', 'Asia/Jakarta'));

        return DB::transaction(function () use ($maintenance, $request, $now): RedirectResponse {
            $locked = Maintenance::query()->whereKey($maintenance->id)->lockForUpdate()->firstOrFail();
            $this->authorizeRepair($request, $locked);

            if (! $this->isAwaitingBusinessOwner($locked)) {
                return to_route('usaha.perbaikan.show', $locked)
                    ->with('error', 'Pengajuan ini sudah diproses atau sedang menunggu konfirmasi teknisi.');
            }

            $scheduledAt = $locked->scheduled_at?->copy()->timezone(config('app.timezone', 'Asia/Jakarta'));
            if (! $scheduledAt || $locked->isExpiredForApproval($now)) {
                return to_route('usaha.perbaikan.show', $locked)
                    ->with('error', 'Jadwal perbaikan yang sudah lewat tidak dapat diusulkan ulang. Minta teknisi mengajukan jadwal baru.');
            }

            $validated = $request->validated();
            $proposedStart = Maintenance::combineDateAndTime($validated['repair_date'], $validated['start_time']);
            $proposedEnd = Maintenance::combineDateAndTime($validated['repair_date'], $validated['end_time']);
            $actor = $request->user();

            $locked->update([
                'approval_status' => Maintenance::APPROVAL_RESCHEDULE_PROPOSED,
                'proposed_scheduled_at' => $proposedStart,
                'proposed_end_at' => $proposedEnd,
                'proposal_notes' => $validated['proposal_notes'] ?? null,
                'status_history' => $locked->withHistoryEntry(
                    'reschedule_proposed',
                    'Pelaku usaha mengusulkan perubahan jadwal perbaikan',
                    $actor,
                    $proposedStart,
                    $proposedEnd,
                    $validated['proposal_notes'] ?? null,
                ),
            ]);

            return to_route('usaha.perbaikan.show', $locked)
                ->with('status', 'Usulan perubahan jadwal berhasil dikirim kembali ke teknisi untuk disetujui.');
        });
    }

    public function reject(RejectRepairScheduleRequest $request, Maintenance $maintenance): RedirectResponse
    {
        $this->authorizeRepair($request, $maintenance);
        $now = now(config('app.timezone', 'Asia/Jakarta'))->startOfMinute();

        return DB::transaction(function () use ($maintenance, $request, $now): RedirectResponse {
            $locked = Maintenance::query()->whereKey($maintenance->id)->lockForUpdate()->firstOrFail();
            $this->authorizeRepair($request, $locked);

            if (! $this->isAwaitingBusinessOwner($locked)) {
                return to_route('usaha.perbaikan.show', $locked)
                    ->with('error', 'Pengajuan ini sudah diproses atau sedang menunggu konfirmasi teknisi.');
            }

            if ($locked->isExpiredForApproval($now)) {
                return to_route('usaha.perbaikan.show', $locked)
                    ->with('error', 'Jadwal perbaikan yang sudah lewat tidak dapat ditolak. Minta teknisi mengajukan jadwal baru.');
            }

            $validated = $request->validated();
            $actor = $request->user();

            $locked->update([
                'approval_status' => Maintenance::APPROVAL_REJECTED,
                'status' => Maintenance::STATUS_CANCELLED,
                'approved_by' => $actor->id,
                'approved_at' => now(),
                'rejection_reason' => $validated['rejection_reason'],
                'status_history' => $locked->withHistoryEntry(
                    'rejected',
                    'Pengajuan jadwal perbaikan ditolak oleh pelaku usaha',
                    $actor,
                    $locked->scheduled_at,
                    $locked->end_at,
                    $validated['rejection_reason'],
                ),
            ]);

            return to_route('usaha.perbaikan.show', $locked)
                ->with('status', 'Pengajuan jadwal perbaikan telah ditolak.');
        });
    }

    private function authorizeRepair(Request $request, Maintenance $maintenance): void
    {
        abort_if($maintenance->type !== Maintenance::TYPE_REPAIR, 404);

        $maintenance->loadMissing('device.business');

        abort_unless(
            $maintenance->isOwnedByBusinessOwner($request->user()),
            404,
        );
    }

    private function isAwaitingBusinessOwner(Maintenance $maintenance): bool
    {
        return $maintenance->approval_status === Maintenance::APPROVAL_PENDING
            && $maintenance->status === Maintenance::STATUS_SCHEDULED;
    }
}
