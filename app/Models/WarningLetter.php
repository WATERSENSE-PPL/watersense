<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Surat peringatan / rekomendasi dari pengawas kawasan (PBI #25). */
class WarningLetter extends Model
{
    use HasFactory;

    public const TYPE_WARNING = 'warning';

    public const TYPE_RECOMMENDATION = 'recommendation';

    /** Jenis surat beserta label dan kode nomornya. */
    public const TYPES = [
        self::TYPE_WARNING => ['label' => 'Surat peringatan', 'code' => 'SP'],
        self::TYPE_RECOMMENDATION => ['label' => 'Surat rekomendasi', 'code' => 'RK'],
    ];

    protected $fillable = [
        'incident_id',
        'business_id',
        'issued_by',
        'letter_number',
        'type',
        'subject',
        'body',
        'follow_up_deadline',
        'read_at',
    ];

    protected $casts = [
        'follow_up_deadline' => 'date',
        'read_at' => 'datetime',
    ];

    public function incident(): BelongsTo
    {
        return $this->belongsTo(Incident::class);
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type]['label'] ?? ucfirst($this->type);
    }

    /** Contoh: DLH/SP/2026/0012. Nomor memakai id agar unik tanpa perlu penghitung terpisah. */
    public function buildLetterNumber(): string
    {
        return sprintf(
            'DLH/%s/%s/%04d',
            self::TYPES[$this->type]['code'],
            ($this->created_at ?? now())->format('Y'),
            $this->id,
        );
    }
}
