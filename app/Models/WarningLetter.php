<?php

namespace App\Models;

use App\Support\ReportPeriod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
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

    /**
     * Periode laporan surat bulanan, dibaca dari nomor surat. Surat per kejadian
     * memakai format nomor lama tanpa bulan, jadi tidak punya periode.
     */
    public function reportPeriod(): ?ReportPeriod
    {
        if (! preg_match('#^DLH/(?:SP|RK)/(\d{4})/(\d{2})/\d+$#D', (string) $this->letter_number, $bagian)) {
            return null;
        }

        return ReportPeriod::parse($bagian[1].'-'.$bagian[2]);
    }

    /** Surat bulanan untuk satu periode, dicocokkan lewat pola nomor surat. */
    public function scopeMonthlyFor(Builder $query, ReportPeriod $period): void
    {
        $query->where($query->qualifyColumn('letter_number'), 'like', 'DLH/__/'.$period->start->format('Y/m').'/%');
    }

    /**
     * Pelanggaran yang dimuat surat ini: seluruh pelanggaran usaha yang berlaku pada periodenya,
     * atau insiden tunggal untuk surat per kejadian.
     *
     * @return Collection<int, Incident>
     */
    public function violations(): Collection
    {
        $period = $this->reportPeriod();

        if ($period === null) {
            return new Collection($this->incident ? [$this->incident->loadMissing('device')] : []);
        }

        return self::violationsFor($this->business_id, $period);
    }

    /**
     * Pelanggaran satu usaha yang berlaku pada satu periode, urut dari yang paling lama.
     *
     * @return Collection<int, Incident>
     */
    public static function violationsFor(int $businessId, ReportPeriod $period): Collection
    {
        return Incident::query()
            ->with('device')
            ->where('business_id', $businessId)
            ->activeInPeriod($period)
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type]['label'] ?? ucfirst($this->type);
    }

    /**
     * Nomor memakai id agar unik tanpa perlu penghitung terpisah.
     * Surat bulanan: DLH/SP/2026/10/0012 (tahun dan bulan periode).
     * Surat per kejadian: DLH/SP/2026/0012 (tahun terbit).
     */
    public function buildLetterNumber(?ReportPeriod $period = null): string
    {
        return sprintf(
            'DLH/%s/%s/%04d',
            self::TYPES[$this->type]['code'],
            $period ? $period->start->format('Y/m') : ($this->created_at ?? now())->format('Y'),
            $this->id,
        );
    }
}
