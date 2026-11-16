<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MaintenanceLog extends Model
{
    use HasFactory;

    public const RESULT_COMPLETED = 'completed';

    public const RESULT_PARTIAL = 'partial';

    public const RESULT_NEEDS_FOLLOW_UP = 'needs_follow_up';

    /** Hasil pekerjaan beserta label dan penjelasan singkatnya untuk form. */
    public const RESULTS = [
        self::RESULT_COMPLETED => ['label' => 'Selesai', 'hint' => 'Masalah teratasi, perangkat berfungsi normal.'],
        self::RESULT_PARTIAL => ['label' => 'Sebagian', 'hint' => 'Sebagian pekerjaan beres, sisanya belum.'],
        self::RESULT_NEEDS_FOLLOW_UP => ['label' => 'Perlu tindak lanjut', 'hint' => 'Masalah belum tuntas dan perlu dikerjakan lagi.'],
    ];

    protected $fillable = [
        'device_id',
        'incident_id',
        'recorded_by',
        'performed_at',
        'action',
        'details',
        'result',
    ];

    protected $casts = [
        'performed_at' => 'date',
    ];

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }

    public function incident(): BelongsTo
    {
        return $this->belongsTo(Incident::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function resultLabel(): string
    {
        return self::RESULTS[$this->result]['label'] ?? ucfirst($this->result);
    }
}
