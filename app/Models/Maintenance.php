<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Jadwal sekaligus hasil perawatan bak (PBI #17-#21). */
class Maintenance extends Model
{
    protected $fillable = [
        'tank_id', 'type', 'title', 'scheduled_at', 'cycle_days', 'reminded_at',
        'approval_status', 'approved_by', 'approved_at', 'status',
        'created_by', 'done_by', 'done_at', 'result_notes', 'photo_path',
    ];

    protected $casts = [
        'scheduled_at' => 'datetime',
        'reminded_at' => 'datetime',
        'approved_at' => 'datetime',
        'done_at' => 'datetime',
    ];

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

    public function performer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'done_by');
    }
}
