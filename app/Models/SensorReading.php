<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SensorReading extends Model
{
    protected $fillable = [
        'sensor_name',
        'ec_value',
        'measured_at',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'ec_value' => 'decimal:2',
            'measured_at' => 'datetime',
        ];
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
