<?php

namespace App\Models;

use App\Support\ReportPeriod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Incident extends Model
{
    use HasFactory;

    protected $fillable = [
        'device_id',
        'business_id',
        'sensor_data_id',
        'parameter',
        'value',
        'threshold',
        'severity',
        'status',
        'handled_by',
        'acknowledged_at',
        'resolved_at',
        'resolution_notes',
    ];

    protected $casts = [
        'acknowledged_at' => 'datetime',
        'resolved_at' => 'datetime',
    ];

    /**
     * Pelanggaran yang berlaku pada satu bulan laporan: tercatat pada bulan itu, atau
     * tercatat sebelumnya dan belum selesai saat bulan itu dimulai.
     */
    public function scopeActiveInPeriod(Builder $query, ReportPeriod $period): void
    {
        $query->where($query->qualifyColumn('created_at'), '<=', $period->end())
            ->where(fn (Builder $berlaku) => $berlaku
                ->where($berlaku->qualifyColumn('created_at'), '>=', $period->start)
                ->orWhere($berlaku->qualifyColumn('status'), '!=', 'resolved')
                ->orWhere($berlaku->qualifyColumn('resolved_at'), '>=', $period->start));
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function sensorData(): BelongsTo
    {
        return $this->belongsTo(SensorData::class);
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    public function photos(): HasMany
    {
        return $this->hasMany(IncidentPhoto::class);
    }

    public function warningLetters(): HasMany
    {
        return $this->hasMany(WarningLetter::class);
    }
}
