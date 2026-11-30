<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class LabDataSchedule extends Model
{
    public const FREQUENCY_ONCE = 'once';

    public const FREQUENCY_MONTHLY = 'monthly';

    protected $fillable = [
        'series_id',
        'business_id',
        'device_id',
        'waste_type',
        'process_stage',
        'scheduled_at',
        'frequency',
        'status',
        'created_by',
        'completed_at',
    ];

    protected $casts = [
        'scheduled_at' => 'date',
        'completed_at' => 'datetime',
    ];

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function labData(): HasOne
    {
        return $this->hasOne(LabData::class);
    }
}
