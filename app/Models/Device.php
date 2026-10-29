<?php

namespace App\Models;

use App\Enums\InstallationPoint;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Device extends Model
{
    use HasFactory;

    protected $fillable = [
        'business_id', 'device_code', 'status', 'last_seen_at',
        'name', 'installation_point', 'installed_at',
    ];

    protected $casts = [
        'last_seen_at' => 'datetime',
        'installed_at' => 'date',
        'installation_point' => InstallationPoint::class,
    ];

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function sensorData(): HasMany
    {
        return $this->hasMany(SensorData::class);
    }

    public function incidents(): HasMany
    {
        return $this->hasMany(Incident::class);
    }

    public function labData(): HasMany
    {
        return $this->hasMany(LabData::class);
    }
}
