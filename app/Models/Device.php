<?php

namespace App\Models;

use App\Enums\InstallationPoint;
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
        'business_id', 'device_code', 'status', 'last_seen_at',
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

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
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

    public function labData(): HasMany
    {
        return $this->hasMany(LabData::class);
    }
}
