<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;

/**
 * Status koneksi (WAT-5), dihitung dari last_seen_at. Batas waktunya ada di
 * config/devices.php. Status 'error' dari kolom status tetap dipertahankan.
 */
trait TracksConnectionStatus
{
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
}
