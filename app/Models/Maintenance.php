<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/** Jadwal perawatan bak & pengajuan perbaikan perangkat (PBI #17-#19, #21, WAT-22, WAT-32). */
class Maintenance extends Model
{
    public const TYPE_CLEANING = 'cleaning';

    public const TYPE_REPAIR = 'repair';

    public const APPROVAL_NOT_REQUIRED = 'not_required';

    public const APPROVAL_PENDING = 'pending';

    public const APPROVAL_RESCHEDULE_PROPOSED = 'reschedule_proposed';

    public const APPROVAL_APPROVED = 'approved';

    public const APPROVAL_REJECTED = 'rejected';

    public const STATUS_SCHEDULED = 'scheduled';

    public const STATUS_DONE = 'done';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_CANCELLED = 'cancelled';

    public const APPROVAL_LABELS = [
        self::APPROVAL_NOT_REQUIRED => 'Tidak perlu persetujuan',
        self::APPROVAL_PENDING => 'Menunggu Persetujuan',
        self::APPROVAL_RESCHEDULE_PROPOSED => 'Usulan Jadwal Baru',
        self::APPROVAL_APPROVED => 'Jadwal Disetujui',
        self::APPROVAL_REJECTED => 'Pengajuan Ditolak',
    ];

    public const APPROVAL_BADGE_CLASSES = [
        self::APPROVAL_PENDING => 'bg-amber-100 text-amber-900 ring-amber-300',
        self::APPROVAL_RESCHEDULE_PROPOSED => 'bg-sky-100 text-sky-900 ring-sky-300',
        self::APPROVAL_APPROVED => 'bg-emerald-100 text-emerald-800 ring-emerald-300',
        self::APPROVAL_REJECTED => 'bg-red-100 text-red-700 ring-red-300',
    ];

    protected $fillable = [
        'tank_id', 'device_id', 'type', 'title', 'notes', 'scheduled_at', 'end_at',
        'proposed_scheduled_at', 'proposed_end_at', 'proposal_notes',
        'cycle_days', 'reminded_at', 'approval_status', 'approved_by', 'approved_at',
        'rejection_reason', 'status', 'status_history', 'created_by',
    ];

    protected $casts = [
        'scheduled_at' => 'datetime',
        'end_at' => 'datetime',
        'proposed_scheduled_at' => 'datetime',
        'proposed_end_at' => 'datetime',
        'reminded_at' => 'datetime',
        'approved_at' => 'datetime',
        'status_history' => 'array',
    ];

    /**
     * Jadwal siklus hanya menyimpan tanggal pertama, jadi kejadian berikutnya
     * dihitung dari scheduled_at + kelipatan cycle_days. Jadwal tanpa siklus
     * yang sudah lewat tidak punya kejadian berikutnya.
     */
    public function nextDueAt(?Carbon $now = null): ?Carbon
    {
        $now ??= now();
        $first = $this->scheduled_at->copy();

        if ($first->gte($now)) {
            return $first;
        }

        if (! $this->cycle_days) {
            return null;
        }

        $cycleSeconds = $this->cycle_days * 86400;
        $cyclesPassed = (int) ceil(($now->getTimestamp() - $first->getTimestamp()) / $cycleSeconds);

        return $first->addDays($cyclesPassed * $this->cycle_days);
    }

    /** Pengingat jatuh tempo bila kejadian berikutnya masuk jendela H-n jam dan belum diingatkan. */
    public function reminderDueAt(?Carbon $now = null): ?Carbon
    {
        $now ??= now();
        $dueAt = $this->nextDueAt($now);

        if (! $dueAt) {
            return null;
        }

        $windowStart = $dueAt->copy()->subHours(config('maintenance.reminder_lead_hours'));

        if ($now->lt($windowStart)) {
            return null;
        }

        if ($this->reminded_at && $this->reminded_at->gte($windowStart)) {
            return null;
        }

        return $dueAt;
    }

    public function tank(): BelongsTo
    {
        return $this->belongsTo(Tank::class);
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }

    public function scopePendingRepairForDevice(Builder $query, int $deviceId): Builder
    {
        return $query
            ->where('device_id', $deviceId)
            ->where('type', self::TYPE_REPAIR)
            ->whereIn('approval_status', [
                self::APPROVAL_PENDING,
                self::APPROVAL_RESCHEDULE_PROPOSED,
                self::APPROVAL_APPROVED,
            ])
            ->where('status', self::STATUS_SCHEDULED);
    }

    public function isActiveRepairRequest(): bool
    {
        return $this->type === self::TYPE_REPAIR
            && $this->status === self::STATUS_SCHEDULED
            && in_array($this->approval_status, [
                self::APPROVAL_PENDING,
                self::APPROVAL_RESCHEDULE_PROPOSED,
                self::APPROVAL_APPROVED,
            ], true);
    }

    public function repairStageKey(): string
    {
        if ($this->status === self::STATUS_DONE || $this->status === self::STATUS_COMPLETED) {
            return self::STATUS_DONE;
        }

        if ($this->status === self::STATUS_CANCELLED && $this->approval_status !== self::APPROVAL_REJECTED) {
            return self::STATUS_CANCELLED;
        }

        return (string) $this->approval_status;
    }

    public function repairStageLabel(): string
    {
        return match ($this->repairStageKey()) {
            self::STATUS_DONE => 'Perbaikan Selesai',
            self::STATUS_CANCELLED => 'Dibatalkan',
            default => $this->approvalLabel(),
        };
    }

    public function repairStageBadgeClass(): string
    {
        return match ($this->repairStageKey()) {
            self::APPROVAL_PENDING => 'bg-amber-100 text-amber-900 ring-amber-300',
            self::APPROVAL_RESCHEDULE_PROPOSED => 'bg-sky-100 text-sky-900 ring-sky-300',
            self::APPROVAL_APPROVED => 'bg-emerald-100 text-emerald-800 ring-emerald-300',
            self::APPROVAL_REJECTED => 'bg-red-100 text-red-700 ring-red-300',
            self::STATUS_DONE => 'bg-teal-100 text-teal-800 ring-teal-300',
            default => 'bg-neutral-100 text-neutral-700 ring-neutral-300',
        };
    }

    public function scopeBlockingRepairForDevice(Builder $query, int $deviceId): Builder
    {
        $now = now(config('app.timezone', 'Asia/Jakarta'))->startOfMinute();

        return $query
            ->where('device_id', $deviceId)
            ->where('type', self::TYPE_REPAIR)
            ->where('status', self::STATUS_SCHEDULED)
            ->where(function (Builder $q) use ($now) {
                $q->where('approval_status', self::APPROVAL_APPROVED)
                    ->orWhere(function (Builder $pending) use ($now) {
                        $pending->whereIn('approval_status', [self::APPROVAL_PENDING, self::APPROVAL_RESCHEDULE_PROPOSED])
                            ->where(function (Builder $notExpired) use ($now) {
                                $notExpired->where('scheduled_at', '>=', $now)
                                    ->orWhere('proposed_scheduled_at', '>=', $now);
                            });
                    });
            });
    }

    public function scopeOverlappingApprovedForDevice(Builder $query, int $deviceId, Carbon $start, ?Carbon $end, ?int $ignoreId = null): Builder
    {
        $end ??= $start->copy();

        return $query
            ->where('device_id', $deviceId)
            ->where('type', self::TYPE_REPAIR)
            ->where('approval_status', self::APPROVAL_APPROVED)
            ->where('status', self::STATUS_SCHEDULED)
            ->when($ignoreId, fn (Builder $q) => $q->whereKeyNot($ignoreId))
            ->where('scheduled_at', '<=', $end)
            ->whereRaw('COALESCE(end_at, scheduled_at) >= ?', [$start->toDateTimeString()]);
    }

    public function scopeForBusinessOwner(Builder $query, int $ownerId): Builder
    {
        return $query
            ->where('type', self::TYPE_REPAIR)
            ->whereHas('device.business', fn (Builder $q) => $q->where('owner_id', $ownerId));
    }

    public function isOwnedByBusinessOwner(User $user): bool
    {
        return $this->type === self::TYPE_REPAIR
            && $this->device !== null
            && $this->device->business !== null
            && $this->device->business->owner_id === $user->id;
    }

    public function approvalLabel(): string
    {
        return self::APPROVAL_LABELS[$this->approval_status] ?? ucfirst((string) $this->approval_status);
    }

    public function approvalBadgeClass(): string
    {
        return self::APPROVAL_BADGE_CLASSES[$this->approval_status] ?? 'bg-neutral-100 text-neutral-700 ring-neutral-300';
    }

    public static function combineDateAndTime(string $date, string $time, ?string $timezone = null): Carbon
    {
        $timezone ??= config('app.timezone', 'Asia/Jakarta');

        return Carbon::createFromFormat('Y-m-d H:i', $date.' '.$time, $timezone);
    }

    public function isExpiredForApproval(?Carbon $now = null): bool
    {
        if (! $this->scheduled_at) {
            return false;
        }

        $timezone = config('app.timezone', 'Asia/Jakarta');
        $now ??= now($timezone)->startOfMinute();

        return $this->scheduled_at->copy()->timezone($timezone)->lt($now);
    }

    public function isProposalExpired(?Carbon $now = null): bool
    {
        if (! $this->proposed_scheduled_at) {
            return false;
        }

        $timezone = config('app.timezone', 'Asia/Jakarta');
        $now ??= now($timezone)->startOfMinute();

        return $this->proposed_scheduled_at->copy()->timezone($timezone)->lt($now);
    }

    public function isScheduledInFuture(?Carbon $now = null): bool
    {
        if (! $this->scheduled_at) {
            return false;
        }

        $timezone = config('app.timezone', 'Asia/Jakarta');
        $now ??= now($timezone)->startOfMinute();

        return $this->scheduled_at->copy()->timezone($timezone)->gt($now);
    }

    public static function historyEntry(
        string $action,
        string $label,
        User $actor,
        ?Carbon $scheduledAt = null,
        ?Carbon $endAt = null,
        ?string $notes = null,
        ?Carbon $occurredAt = null,
    ): array {
        $timezone = config('app.timezone', 'Asia/Jakarta');

        return [
            'action' => $action,
            'label' => $label,
            'actor_id' => $actor->id,
            'actor_name' => $actor->name,
            'actor_role' => $actor->role->value,
            'scheduled_at' => $scheduledAt?->copy()->timezone($timezone)->toIso8601String(),
            'end_at' => $endAt?->copy()->timezone($timezone)->toIso8601String(),
            'notes' => $notes,
            'occurred_at' => ($occurredAt ?? Carbon::now($timezone))->copy()->timezone($timezone)->toIso8601String(),
        ];
    }

    public function withHistoryEntry(
        string $action,
        string $label,
        User $actor,
        ?Carbon $scheduledAt = null,
        ?Carbon $endAt = null,
        ?string $notes = null,
    ): array {
        $history = $this->changeHistory();
        $history[] = self::historyEntry($action, $label, $actor, $scheduledAt, $endAt, $notes);

        return $history;
    }

    /**
     * Mengembalikan riwayat perubahan pengajuan. Bila data lama belum memiliki
     * status_history, entri awal disusun dari atribut pengajuan yang ada.
     *
     * @return array<int, array<string, mixed>>
     */
    public function changeHistory(): array
    {
        if (is_array($this->status_history) && $this->status_history !== []) {
            return $this->status_history;
        }

        if (! $this->creator) {
            return [];
        }

        return [
            self::historyEntry(
                'submitted',
                'Pengajuan jadwal perbaikan dibuat oleh teknisi',
                $this->creator,
                $this->scheduled_at,
                $this->end_at,
                $this->notes,
                $this->created_at,
            ),
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
