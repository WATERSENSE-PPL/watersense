<?php

namespace App\Models;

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
        'lab_data_id',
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

    public function labData(): BelongsTo
    {
        return $this->belongsTo(LabData::class);
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    public function photos(): HasMany
    {
        return $this->hasMany(IncidentPhoto::class);
    }
}
