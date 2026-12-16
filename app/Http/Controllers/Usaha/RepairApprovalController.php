<?php

namespace App\Http\Controllers\Usaha;

use App\Http\Controllers\Controller;
use App\Http\Requests\Usaha\ProposeRepairScheduleRequest;
use App\Http\Requests\Usaha\RejectRepairScheduleRequest;
use App\Models\Maintenance;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RepairApprovalController extends Controller
{
    public function index(Request $request): View
    {
        $repairs = Maintenance::query()
            ->forBusinessOwner($request->user()->id)
            ->with(['device.business', 'tank', 'creator', 'approver'])
            ->latest('id')
            ->paginate(15);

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

        if (! $this->isAwaitingBusinessOwner($maintenance)) {
            return to_route('usaha.perbaikan.show', $maintenance)
                ->with('error', 'Pengajuan ini sudah diproses atau sedang menunggu konfirmasi teknisi.');
        }

        $actor = $request->user();
        $maintenance->update([
            'approval_status' => Maintenance::APPROVAL_APPROVED,
            'approved_by' => $actor->id,
            'approved_at' => now(),
            'status_history' => $maintenance->withHistoryEntry(
                'approved',
                'Jadwal perbaikan disetujui oleh pelaku usaha',
                $actor,
                $maintenance->scheduled_at,
                $maintenance->end_at,
            ),
        ]);

        return to_route('usaha.perbaikan.show', $maintenance)
            ->with('status', 'Jadwal perbaikan berhasil disetujui.');
    }

    public function proposeReschedule(ProposeRepairScheduleRequest $request, Maintenance $maintenance): RedirectResponse
    {
        $this->authorizeRepair($request, $maintenance);

        if (! $this->isAwaitingBusinessOwner($maintenance)) {
            return to_route('usaha.perbaikan.show', $maintenance)
                ->with('error', 'Pengajuan ini sudah diproses atau sedang menunggu konfirmasi teknisi.');
        }

        $validated = $request->validated();
        $proposedStart = Maintenance::combineDateAndTime($validated['repair_date'], $validated['start_time']);
        $proposedEnd = Maintenance::combineDateAndTime($validated['repair_date'], $validated['end_time']);
        $actor = $request->user();

        $maintenance->update([
            'approval_status' => Maintenance::APPROVAL_RESCHEDULE_PROPOSED,
            'proposed_scheduled_at' => $proposedStart,
            'proposed_end_at' => $proposedEnd,
            'proposal_notes' => $validated['proposal_notes'] ?? null,
            'status_history' => $maintenance->withHistoryEntry(
                'reschedule_proposed',
                'Pelaku usaha mengusulkan perubahan jadwal perbaikan',
                $actor,
                $proposedStart,
                $proposedEnd,
                $validated['proposal_notes'] ?? null,
            ),
        ]);

        return to_route('usaha.perbaikan.show', $maintenance)
            ->with('status', 'Usulan perubahan jadwal berhasil dikirim kembali ke teknisi untuk disetujui.');
    }

    public function reject(RejectRepairScheduleRequest $request, Maintenance $maintenance): RedirectResponse
    {
        $this->authorizeRepair($request, $maintenance);

        if (! $this->isAwaitingBusinessOwner($maintenance)) {
            return to_route('usaha.perbaikan.show', $maintenance)
                ->with('error', 'Pengajuan ini sudah diproses atau sedang menunggu konfirmasi teknisi.');
        }

        $validated = $request->validated();
        $actor = $request->user();

        $maintenance->update([
            'approval_status' => Maintenance::APPROVAL_REJECTED,
            'status' => Maintenance::STATUS_CANCELLED,
            'approved_by' => $actor->id,
            'approved_at' => now(),
            'rejection_reason' => $validated['rejection_reason'],
            'status_history' => $maintenance->withHistoryEntry(
                'rejected',
                'Pengajuan jadwal perbaikan ditolak oleh pelaku usaha',
                $actor,
                $maintenance->scheduled_at,
                $maintenance->end_at,
                $validated['rejection_reason'],
            ),
        ]);

        return to_route('usaha.perbaikan.show', $maintenance)
            ->with('status', 'Pengajuan jadwal perbaikan telah ditolak.');
    }

    private function authorizeRepair(Request $request, Maintenance $maintenance): void
    {
        abort_if($maintenance->type !== Maintenance::TYPE_REPAIR, 404);

        $maintenance->loadMissing('device.business');

        abort_unless(
            $maintenance->isOwnedByBusinessOwner($request->user()),
            403,
            'Anda tidak memiliki akses ke pengajuan perbaikan ini.',
        );
    }

    private function isAwaitingBusinessOwner(Maintenance $maintenance): bool
    {
        return $maintenance->approval_status === Maintenance::APPROVAL_PENDING
            && $maintenance->status === Maintenance::STATUS_SCHEDULED;
    }
}
