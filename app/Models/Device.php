<?php

namespace App\Models;

use App\Enums\InstallationPoint;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Device extends Model
{
    use HasFactory;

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

    /**
     * Perangkat selalu terhubung ke bak sesuai titik pemasangannya, jadi
     * form registrasi tetap cukup memilih titik pemasangan.
     */
    protected static function booted(): void
    {
        static::saving(function (Device $device) {
            if ($device->business_id && $device->installation_point && $device->isDirty(['business_id', 'installation_point'])) {
                $device->tank_id = Tank::forPoint($device->business_id, $device->installation_point)->id;
            }
        });
    }

    /**
     * Membuat token baru dan menyimpan hash-nya. Teks asli hanya tersedia
     * dari nilai kembalian ini, jadi token lama langsung tidak berlaku.
     */
    public function issueApiToken(): string
    {
        $token = 'wsd_'.Str::random(60);

        $this->forceFill([
            'api_token_hash' => hash('sha256', $token),
            'api_token_generated_at' => now(),
        ])->save();

        return $token;
    }

    public static function findByApiToken(?string $token): ?self
    {
        if (blank($token)) {
            return null;
        }

        return static::query()->where('api_token_hash', hash('sha256', $token))->first();
    }

    /**
     * Status koneksi (WAT-5), dihitung dari last_seen_at. Batas waktunya ada di
     * config/devices.php. Status 'error' dari kolom status tetap dipertahankan.
     */
    public static function offlineAfterMinutes(): int
    {
        return max(1, (int) config('devices.offline_after_minutes', 10));
    }

    public function isConnected(): bool
    {
        return $this->last_seen_at !== null
            && $this->last_seen_at->gte(now()->subMinutes(static::offlineAfterMinutes()));
    }

    /** @return 'online'|'offline'|'error' */
    public function getConnectionStatusAttribute(): string
    {
        if ($this->status === 'error') {
            return 'error';
        }

        return $this->isConnected() ? 'online' : 'offline';
    }

    public function getLastSeenHumanAttribute(): string
    {
        return $this->last_seen_at
            ? $this->last_seen_at->copy()->locale('id')->diffForHumans()
            : 'Belum pernah terhubung';
    }

    /** Perangkat yang tidak mengirim data dalam batas waktu (atau belum pernah). */
    public function scopeSilent(Builder $query): Builder
    {
        return $query->where(function (Builder $query) {
            $query->whereNull('last_seen_at')
                ->orWhere('last_seen_at', '<', now()->subMinutes(static::offlineAfterMinutes()));
        });
    }

    public function scopeOnline(Builder $query): Builder
    {
        return $query->where('status', '!=', 'error')
            ->where('last_seen_at', '>=', now()->subMinutes(static::offlineAfterMinutes()));
    }

    public function scopeOffline(Builder $query): Builder
    {
        return $query->where('status', '!=', 'error')->silent();
    }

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

    public function labData(): HasMany
    {
        return $this->hasMany(LabData::class);
    }
}
