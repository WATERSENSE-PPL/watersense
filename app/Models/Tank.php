<?php

namespace App\Models;

use App\Enums\InstallationPoint;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Bak dalam alur IPAL satu usaha. */
class Tank extends Model
{
    protected $fillable = [
        'business_id',
        'name',
        'type',
        'sequence',
        'code',
        'capacity_liters',
        'location',
        'status',
        'notes',
    ];

    protected $casts = [
        'type' => InstallationPoint::class,
    ];

    /** Bak milik usaha untuk titik pemasangan tertentu; dibuat bila belum ada. */
    public static function forPoint(int $businessId, InstallationPoint $point): self
    {
        return static::query()->firstOrCreate(
            ['business_id' => $businessId, 'type' => $point],
            [
                'name' => $point->label(),
                'sequence' => array_search($point, InstallationPoint::cases(), true) + 1,
                'code' => sprintf('BAK-%d-%s', $businessId, strtoupper($point->value)),
                'status' => 'active',
            ],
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

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active');
    }

    public function getStageAttribute(): ?string
    {
        return $this->type instanceof InstallationPoint
            ? config("bak.types.{$this->type->value}.stage")
            : null;
    }

    public function getTypeLabelAttribute(): string
    {
        $type = $this->type instanceof InstallationPoint ? $this->type->value : (string) $this->type;

        return config("bak.types.{$type}.label", ucfirst($type));
    }

    public function inUse(): bool
    {
        return $this->devices()->exists() || $this->maintenances()->exists();
    }
}
