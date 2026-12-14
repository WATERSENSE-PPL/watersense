<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\Concerns\BelongsToDevice;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SensorData extends Model
{
    use BelongsToDevice, HasFactory;

    protected $table = 'sensor_data';

    protected $fillable = [
        'device_id',
        'ph',
        'turbidity',
        'tds',
        'temperature',
        'ec',
        'quality_status',
        'recorded_at',
    ];

    protected $casts = [
        'recorded_at' => 'datetime',
    ];

    public function incidents(): HasMany
    {
        return $this->hasMany(Incident::class);
    }
}
