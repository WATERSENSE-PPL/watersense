<?php

namespace App\Models;

use App\Enums\InstallationPoint;
use App\Models\Concerns\HasDeviceApiToken;
use App\Models\Concerns\TracksConnectionStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Device extends Model
{
    use HasDeviceApiToken, HasFactory, TracksConnectionStatus;

    protected $fillable = [
        'business_id', 'tank_id', 'device_code', 'status', 'last_seen_at',
        'name', 'installation_point', 'installed_at',
    ];

    protected $hidden = ['api_token_hash'];

    protected $casts = [
        'last_seen_at' => 'datetime',
        'installed_at' => 'date',
        'installation_point' => InstallationPoint::class,
        'api_token_generated_at' => 'datetime',
    ];

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function tank(): BelongsTo
    {
        return $this->belongsTo(Tank::class);
    }

    public function sensorData(): HasMany
    {
        return $this->hasMany(SensorData::class);
    }

    public function latestSensorData(): HasOne
    {
        return $this->hasOne(SensorData::class)->latestOfMany('recorded_at');
    }

    public function incidents(): HasMany
    {
        return $this->hasMany(Incident::class);
    }

    public function maintenanceLogs(): HasMany
    {
        return $this->hasMany(MaintenanceLog::class);
    }

    public function latestMaintenanceLog(): HasOne
    {
        return $this->hasOne(MaintenanceLog::class)->latestOfMany('performed_at');
    }

    public function maintenances(): HasMany
    {
        return $this->hasMany(Maintenance::class);
    }

    /** Pengajuan jadwal perbaikan terbaru pada tabel maintenances (WAT-32 & WAT-22). */
    public function latestRepairRequest(): HasOne
    {
        return $this->hasOne(Maintenance::class)
            ->ofMany(
                ['id' => 'max'],
                fn (Builder $query) => $query->where('type', Maintenance::TYPE_REPAIR),
            );
    }

    public function labData(): HasMany
    {
        return $this->hasMany(LabData::class);
    }
}
