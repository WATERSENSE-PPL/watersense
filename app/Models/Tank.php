<?php

namespace App\Models;

use App\Enums\InstallationPoint;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Bak dalam alur IPAL satu usaha. */
class Tank extends Model
{
    protected $fillable = ['business_id', 'name', 'type', 'sequence'];

    protected $casts = [
        'type' => InstallationPoint::class,
    ];

    /** Bak milik usaha untuk titik pemasangan tertentu; dibuat bila belum ada. */
    public static function forPoint(int $businessId, InstallationPoint $point): self
    {
        return static::query()->firstOrCreate(
            ['business_id' => $businessId, 'type' => $point],
            ['name' => $point->label(), 'sequence' => array_search($point, InstallationPoint::cases(), true) + 1],
        );
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function devices(): HasMany
    {
        return $this->hasMany(Device::class);
    }

    public function maintenances(): HasMany
    {
        return $this->hasMany(Maintenance::class);
    }
}
