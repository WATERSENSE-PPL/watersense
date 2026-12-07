<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/** Jadwal perawatan bak (PBI #17-#19, #21). Hasil pekerjaan dicatat di MaintenanceLog. */
class Maintenance extends Model
{
    protected $fillable = [
        'tank_id', 'type', 'title', 'scheduled_at', 'cycle_days', 'reminded_at',
        'approval_status', 'approved_by', 'approved_at', 'status',
        'created_by',
    ];

    protected $casts = [
        'scheduled_at' => 'datetime',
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

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
