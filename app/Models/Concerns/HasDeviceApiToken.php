<?php

namespace App\Models\Concerns;

use Illuminate\Support\Str;

/** API token a device uses to send sensor data; only its SHA-256 hash is stored. */
trait HasDeviceApiToken
{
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
}
