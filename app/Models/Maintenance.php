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

    public const APPROVAL_APPROVED = 'approved';

    public const APPROVAL_REJECTED = 'rejected';

    public const STATUS_SCHEDULED = 'scheduled';

    public const STATUS_DONE = 'done';

    public const STATUS_CANCELLED = 'cancelled';

    public const APPROVAL_LABELS = [
        self::APPROVAL_NOT_REQUIRED => 'Tidak perlu persetujuan',
        self::APPROVAL_PENDING => 'Menunggu persetujuan pelaku usaha',
        self::APPROVAL_APPROVED => 'Disetujui',
        self::APPROVAL_REJECTED => 'Ditolak',
    ];

    protected $fillable = [
        'tank_id', 'device_id', 'type', 'title', 'notes', 'scheduled_at', 'end_at',
        'cycle_days', 'reminded_at', 'approval_status', 'approved_by', 'approved_at',
        'status', 'created_by',
    ];

    protected $casts = [
        'scheduled_at' => 'datetime',
        'end_at' => 'datetime',
        'reminded_at' => 'datetime',
        'approved_at' => 'datetime',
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
            ->where('approval_status', self::APPROVAL_PENDING)
            ->where('status', self::STATUS_SCHEDULED);
    }

    public function approvalLabel(): string
    {
        return self::APPROVAL_LABELS[$this->approval_status] ?? ucfirst((string) $this->approval_status);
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
